<?php

declare(strict_types=1);

use Kirby\Cms\Page;
use Kirby\Cms\Pages;
use Kirby\Toolkit\Str;

/**
 * Legge e sincronizza i progetti dell'Archivio da un Google Sheet pubblico (export CSV).
 */
class OrmaArchiveSheet
{
	private const CACHE_TTL_SECONDS = 15;
	private const FETCH_TIMEOUT_SECONDS = 10;
	private const DRIVE_META_TTL_OK = 2592000; // 30 giorni
	private const DRIVE_META_TTL_UNKNOWN = 600; // 10 minuti

	/** @var array<string, array> */
	private static array $runtimeCache = [];

	/**
	 * Estrae Spreadsheet ID e gid opzionale da un URL Google Sheets o da un ID puro.
	 *
	 * @return array{id: string, gid: ?string}|null
	 */
	public static function parseSheetInput(string $input): ?array
	{
		$input = trim($input);
		if ($input === '') {
			return null;
		}

		$gid = null;
		if (preg_match('/[#?&]gid=(\d+)/i', $input, $gidMatch)) {
			$gid = $gidMatch[1];
		}

		// URL completo: https://docs.google.com/spreadsheets/d/<ID>/...
		if (preg_match('#/spreadsheets/d/([a-zA-Z0-9_-]{10,})#', $input, $m)) {
			return ['id' => $m[1], 'gid' => $gid];
		}

		// Solo ID puro
		if (preg_match('/^[a-zA-Z0-9_-]{15,}$/', $input)) {
			return ['id' => $input, 'gid' => null];
		}

		return null;
	}

	/**
	 * Costruisce l'URL di export CSV pubblico del Google Sheet.
	 */
	public static function buildCsvUrl(string $sheetId, ?string $gid = null): string
	{
		$url = 'https://docs.google.com/spreadsheets/d/' . rawurlencode($sheetId) . '/export?format=csv';
		if ($gid !== null && $gid !== '') {
			$url .= '&gid=' . rawurlencode($gid);
		}
		return $url;
	}

	/**
	 * Restituisce il risultato completo del caricamento dello sheet:
	 * [
	 *   'ok' => bool,
	 *   'error' => ?string,
	 *   'sheetId' => ?string,
	 *   'gid' => ?string,
	 *   'headers' => string[],
	 *   'mappedColumns' => array<string, string>,
	 *   'items' => array[],
	 *   'fromCache' => bool,
	 *   'stale' => bool,
	 *   'checkedAt' => string,
	 * ]
	 */
	public static function load(string $sheetInput, bool $forceRefresh = false): array
	{
		$parsed = self::parseSheetInput($sheetInput);
		if ($parsed === null) {
			return [
				'ok'            => false,
				'error'         => 'Link o ID Google Sheet non valido.',
				'sheetId'       => null,
				'gid'           => null,
				'headers'       => [],
				'mappedColumns' => [],
				'items'         => [],
				'fromCache'     => false,
				'stale'         => false,
				'checkedAt'     => date('H:i:s'),
			];
		}

		$sheetId = $parsed['id'];
		$gid = $parsed['gid'];
		$cacheKey = $sheetId . ($gid !== null ? '_' . $gid : '');

		if (!$forceRefresh && isset(self::$runtimeCache[$cacheKey])) {
			return self::$runtimeCache[$cacheKey];
		}

		$cacheFile = self::cacheFilePath($cacheKey);
		$now = time();

		if (!$forceRefresh && is_file($cacheFile)) {
			$age = $now - (int)@filemtime($cacheFile);
			if ($age >= 0 && $age <= self::CACHE_TTL_SECONDS) {
				$cachedCsv = @file_get_contents($cacheFile);
				if (is_string($cachedCsv) && $cachedCsv !== '') {
					$result = self::parseCsv($cachedCsv, $sheetId, $gid, true, false);
					self::$runtimeCache[$cacheKey] = $result;
					return $result;
				}
			}
		}

		$csvUrl = self::buildCsvUrl($sheetId, $gid);
		$fetch = self::httpGet($csvUrl);

		if ($fetch['ok'] && is_string($fetch['body']) && trim($fetch['body']) !== '') {
			// Verifica che Google non abbia restituito una pagina HTML di login/errore
			$trimmed = ltrim($fetch['body']);
			if (
				stripos($trimmed, '<!DOCTYPE html') === 0 ||
				stripos($trimmed, '<html') === 0
			) {
				return self::fallbackOrError(
					$cacheFile,
					$sheetId,
					$gid,
					'Lo sheet non risulta pubblico (Google richiede il login). Imposta la condivisione su "Chiunque abbia il link → Visualizzatore".',
					$forceRefresh
				);
			}

			self::writeCache($cacheFile, $fetch['body']);
			$result = self::parseCsv($fetch['body'], $sheetId, $gid, false, false);
			self::$runtimeCache[$cacheKey] = $result;
			return $result;
		}

		$errorMsg = $fetch['error'] ?: 'Impossibile raggiungere il Google Sheet.';
		return self::fallbackOrError($cacheFile, $sheetId, $gid, $errorMsg, $forceRefresh);
	}

	/**
	 * Ispeziona lo sheet live (senza cache) e verifica anche la visibilità pubblica della prima immagine Drive.
	 */
	public static function inspect(string $sheetInput): array
	{
		$data = self::load($sheetInput, true);
		$data['filters'] = self::buildFilterOptions($data['items'] ?? []);
		$data['driveMediaWarning'] = null;

		if ($data['ok'] && !empty($data['items'])) {
			foreach ($data['items'] as $item) {
				if (!empty($item['media'][0]['drive_id'])) {
					$testUrl = $item['media'][0]['thumb'];
					$probe = self::probeImagePublic($testUrl);
					if (!$probe['public']) {
						$data['driveMediaWarning'] = 'Le immagini su Google Drive non risultano ancora pubbliche (richiedono login). Condividi la cartella delle foto del modulo con "Chiunque abbia il link → Visualizzatore".';
					}
					break;
				}
			}
		}

		return $data;
	}

	/**
	 * Restituisce solo l'array dei progetti letti dallo sheet.
	 */
	public static function getItems(string $sheetInput, bool $forceRefresh = false): array
	{
		$data = self::load($sheetInput, $forceRefresh);
		return $data['items'] ?? [];
	}

	/**
	 * Costruisce una Kirby Pages collection di pagine virtuali per i progetti dello sheet.
	 */
	public static function buildVirtualPages(Page $parent, string $sheetInput): Pages
	{
		$items = self::getItems($sheetInput);
		$pages = [];

		foreach ($items as $idx => $item) {
			$pages[] = Page::factory([
				'slug'     => $item['slug'],
				'template' => 'progetti',
				'model'    => 'progetti',
				'parent'   => $parent,
				'num'      => $idx + 1,
				'content'  => [
					'title'           => $item['title'],
					'students'        => $item['students'],
					'aa'              => $item['aa'],
					'anno'            => $item['anno'],
					'sezione'         => $item['sezione'],
					'corso'           => $item['corso'],
					'contact'         => $item['contact'],
					'description'     => $item['description'],
					'sheet_cover'       => $item['cover'],
					'sheet_media'       => json_encode($item['media'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
					'sheet_attachments' => json_encode($item['attachments'] ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
					'sheet_timestamp'   => $item['timestamp'],
					'sheet_virtual'     => 'true',
				],
			]);
		}

		return new Pages($pages, $parent);
	}

	/**
	 * Estrae le opzioni filtro (A.A., ANNO, SEZIONE, CORSO per anno) direttamente dalle righe dello sheet.
	 */
	public static function buildFilterOptions(array $items): array
	{
		$aaMap = [];
		$annoMap = [];
		$sezioneMap = [];
		$corsiByYear = [];

		foreach ($items as $item) {
			$aa = trim((string)($item['aa'] ?? ''));
			if ($aa !== '') {
				$aaKey = self::normalizeAaKey($aa);
				if (!isset($aaMap[$aaKey])) {
					$aaMap[$aaKey] = $aa;
				}
			}

			$anno = trim((string)($item['anno'] ?? ''));
			$annoUpper = mb_strtoupper($anno, 'UTF-8');
			if ($anno !== '') {
				$annoMap[$annoUpper] = $anno;
			}

			$sezione = trim((string)($item['sezione'] ?? ''));
			if ($sezione !== '') {
				$sezKey = mb_strtoupper($sezione, 'UTF-8');
				if (!isset($sezioneMap[$sezKey])) {
					$sezioneMap[$sezKey] = $sezKey;
				}
			}

			$corsoRaw = trim((string)($item['corso'] ?? ''));
			if ($corsoRaw !== '') {
				$parts = array_values(array_filter(array_map('trim', explode(',', $corsoRaw))));
				foreach ($parts as $corso) {
					$yearBucket = $annoUpper !== '' ? $annoUpper : 'ALTRO';
					if (!isset($corsiByYear[$yearBucket])) {
						$corsiByYear[$yearBucket] = [];
					}
					$corsiByYear[$yearBucket][$corso] = $corso;
				}
			}
		}

		// Ordina A.A. in ordine crescente
		$aaList = array_values($aaMap);
		natsort($aaList);
		$aaList = array_values($aaList);

		// Ordina ANNO in ordine canonico Primo -> Secondo -> Terzo -> altri
		$canonicalOrder = ['PRIMO' => 1, 'SECONDO' => 2, 'TERZO' => 3];
		uksort($annoMap, static function (string $a, string $b) use ($canonicalOrder): int {
			$oa = $canonicalOrder[$a] ?? 99;
			$ob = $canonicalOrder[$b] ?? 99;
			if ($oa !== $ob) {
				return $oa <=> $ob;
			}
			return strcmp($a, $b);
		});
		$annoList = array_values($annoMap);

		// Ordina SEZIONE alfabeticamente
		$sezioneList = array_values($sezioneMap);
		natsort($sezioneList);
		$sezioneList = array_values($sezioneList);

		// Ordina i corsi per anno canonico e alfabeticamente
		uksort($corsiByYear, static function (string $a, string $b) use ($canonicalOrder): int {
			$oa = $canonicalOrder[$a] ?? 99;
			$ob = $canonicalOrder[$b] ?? 99;
			if ($oa !== $ob) {
				return $oa <=> $ob;
			}
			return strcmp($a, $b);
		});
		$corsiFlat = [];
		foreach ($corsiByYear as $yearKey => $courses) {
			$list = array_values($courses);
			natsort($list);
			$corsiByYear[$yearKey] = array_values($list);
			foreach ($corsiByYear[$yearKey] as $c) {
				$corsiFlat[$c] = $c;
			}
		}

		return [
			'aa'          => $aaList,
			'anno'        => $annoList,
			'sezione'     => $sezioneList,
			'corsiByYear' => $corsiByYear,
			'corso'       => array_values($corsiFlat),
		];
	}

	/**
	 * Trova il primo blocco orma-archive-grid con sheet_url valorizzato nel layout di una pagina.
	 */
	public static function extractSheetUrlFromPage(Page $page): string
	{
		$rawLayout = (string)$page->content()->get('layout')->value();
		if ($rawLayout === '' || !str_contains($rawLayout, 'orma-archive-grid')) {
			return '';
		}

		$decoded = json_decode($rawLayout, true);
		if (!is_array($decoded)) {
			return '';
		}

		foreach ($decoded as $row) {
			if (empty($row['columns']) || !is_array($row['columns'])) {
				continue;
			}
			foreach ($row['columns'] as $col) {
				if (empty($col['blocks']) || !is_array($col['blocks'])) {
					continue;
				}
				foreach ($col['blocks'] as $block) {
					if (($block['type'] ?? '') !== 'orma-archive-grid') {
						continue;
					}
					if (!empty($block['isHidden'])) {
						continue;
					}
					$url = trim((string)($block['content']['sheet_url'] ?? ''));
					if ($url !== '') {
						return $url;
					}
				}
			}
		}

		return '';
	}

	/**
	 * Parsifica il CSV restituito da Google Sheets in oggetti progetto normalizzati.
	 */
	private static function parseCsv(string $csv, string $sheetId, ?string $gid, bool $fromCache, bool $stale): array
	{
		// Rimuove eventuale BOM UTF-8
		$csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;

		$stream = fopen('php://temp', 'r+');
		if ($stream === false) {
			return [
				'ok'            => false,
				'error'         => 'Impossibile aprire lo stream temporaneo per il parsing CSV.',
				'sheetId'       => $sheetId,
				'gid'           => $gid,
				'headers'       => [],
				'mappedColumns' => [],
				'items'         => [],
				'fromCache'     => $fromCache,
				'stale'         => $stale,
				'checkedAt'     => date('H:i:s'),
			];
		}

		fwrite($stream, $csv);
		rewind($stream);

		$rows = [];
		while (($row = fgetcsv($stream, 0, ',', '"', '\\')) !== false) {
			$rows[] = $row;
		}
		fclose($stream);

		if (empty($rows)) {
			return [
				'ok'            => true,
				'error'         => null,
				'sheetId'       => $sheetId,
				'gid'           => $gid,
				'headers'       => [],
				'mappedColumns' => [],
				'items'         => [],
				'fromCache'     => $fromCache,
				'stale'         => $stale,
				'checkedAt'     => date('H:i:s'),
			];
		}

		$rawHeaders = array_map(static fn($h) => trim((string)$h), $rows[0]);
		$colMap = self::mapColumns($rawHeaders);

		$mappedLabels = [];
		foreach ($colMap as $field => $indices) {
			if (empty($indices)) {
				continue;
			}
			if (count($indices) === 1) {
				$mappedLabels[$field] = $rawHeaders[$indices[0]] ?? '';
			} else {
				$firstLabel = $rawHeaders[$indices[0]] ?? $field;
				$mappedLabels[$field] = $firstLabel . ' (×' . count($indices) . ')';
			}
		}

		$usedSlugs = [];
		$rawEntries = [];
		$allDriveIds = [];

		// Passaggio 1: raccoglie le righe valide e tutti i Drive ID per il batch probing
		for ($i = 1, $len = count($rows); $i < $len; $i++) {
			$row = $rows[$i];

			// Salta righe completamente vuote
			$hasContent = false;
			foreach ($row as $cell) {
				if (trim((string)$cell) !== '') {
					$hasContent = true;
					break;
				}
			}
			if (!$hasContent) {
				continue;
			}

			$title = self::readFirst($row, $colMap['title']);
			if ($title === '') {
				continue;
			}

			$photosRaw      = implode(', ', self::readAllNonEmpty($row, $colMap['photos']));
			$attachmentsRaw = implode(', ', self::readAllNonEmpty($row, $colMap['attachments']));

			foreach ([$photosRaw, $attachmentsRaw] as $rawUrlList) {
				if (trim($rawUrlList) === '') {
					continue;
				}
				foreach (preg_split('/[\r\n,]+/', $rawUrlList) ?: [] as $part) {
					$did = self::extractDriveFileId(trim($part));
					if ($did !== null) {
						$allDriveIds[$did] = $did;
					}
				}
			}

			$rawEntries[] = [
				'rowNumber'      => $i + 1,
				'row'            => $row,
				'title'          => $title,
				'photosRaw'      => $photosRaw,
				'attachmentsRaw' => $attachmentsRaw,
			];
		}

		$driveMeta = !empty($allDriveIds)
			? self::resolveDriveMetaBatch(array_values($allDriveIds))
			: [];

		$items = [];

		// Passaggio 2: costruisce gli oggetti progetto (in ordine cronologico così gli slug restano stabili)
		foreach ($rawEntries as $entry) {
			$row            = $entry['row'];
			$title          = $entry['title'];
			$timestamp      = self::readFirst($row, $colMap['timestamp']);
			$students       = self::normalizeStudents(self::readFirst($row, $colMap['students']));
			$email          = self::readFirst($row, $colMap['email']);
			$aa             = self::readFirst($row, $colMap['aa']);
			$sezione        = mb_strtoupper(self::readFirst($row, $colMap['sezione']), 'UTF-8');
			$anno           = self::normalizeAnno(self::readFirst($row, $colMap['anno']));
			$corsoList      = self::readAllNonEmpty($row, $colMap['corso']);
			$corso          = implode(', ', array_unique($corsoList));
			$description    = self::readFirst($row, $colMap['description']);
			$instagram      = self::readFirst($row, $colMap['instagram']);

			$contact = self::buildContact($instagram, $email);
			$parsedFiles = self::parseMediaAndAttachments(
				$entry['photosRaw'],
				$entry['attachmentsRaw'],
				$title,
				$driveMeta
			);
			$media = $parsedFiles['media'];
			$attachments = $parsedFiles['attachments'];

			$cover = !empty($media)
				? $media[0]['thumb']
				: (!empty($attachments) && !empty($attachments[0]['thumb']) ? $attachments[0]['thumb'] : '');

			$baseSlug = Str::slug($title);
			if ($baseSlug === '') {
				$baseSlug = 'progetto';
			}
			$slug = $baseSlug;
			$suffix = 2;
			while (isset($usedSlugs[$slug])) {
				$slug = $baseSlug . '-' . $suffix;
				$suffix++;
			}
			$usedSlugs[$slug] = true;

			$items[] = [
				'rowNumber'        => $entry['rowNumber'],
				'slug'             => $slug,
				'timestamp'        => $timestamp,
				'title'            => $title,
				'students'         => $students,
				'email'            => $email,
				'instagram'        => $instagram,
				'contact'          => $contact,
				'aa'               => $aa,
				'anno'             => $anno,
				'sezione'          => $sezione,
				'corso'            => $corso,
				'description'      => $description,
				'cover'            => $cover,
				'media'            => $media,
				'mediaCount'       => count($media),
				'attachments'      => $attachments,
				'attachmentsCount' => count($attachments),
			];
		}

		// Mostra i progetti più recenti per primi in griglia
		$items = array_reverse($items);

		return [
			'ok'            => true,
			'error'         => null,
			'sheetId'       => $sheetId,
			'gid'           => $gid,
			'headers'       => $rawHeaders,
			'mappedColumns' => $mappedLabels,
			'items'         => $items,
			'fromCache'     => $fromCache,
			'stale'         => $stale,
			'checkedAt'     => date('H:i:s'),
		];
	}

	/**
	 * Mappa le intestazioni del Google Sheet ai campi logici dell'Archivio.
	 * Supporta più colonne "CORSO" (tipico dei Google Form con sezioni per anno).
	 *
	 * @return array<string, int[]>
	 */
	private static function mapColumns(array $headers): array
	{
		$map = [
			'timestamp'   => [],
			'students'    => [],
			'email'       => [],
			'title'       => [],
			'aa'          => [],
			'sezione'     => [],
			'anno'        => [],
			'corso'       => [],
			'photos'      => [],
			'attachments' => [],
			'description' => [],
			'instagram'   => [],
		];

		foreach ($headers as $idx => $rawHeader) {
			$h = mb_strtolower(trim(preg_replace('/\s+/', ' ', $rawHeader) ?? $rawHeader), 'UTF-8');
			if ($h === '') {
				continue;
			}

			if (str_contains($h, 'cronologic') || str_contains($h, 'timestamp')) {
				$map['timestamp'][] = $idx;
			} elseif (str_contains($h, 'mail')) {
				$map['email'][] = $idx;
			} elseif (str_contains($h, 'studente') || str_contains($h, 'student') || str_contains($h, 'nome e cognome') || str_contains($h, 'autore')) {
				$map['students'][] = $idx;
			} elseif (str_contains($h, 'titolo') || $h === 'title') {
				$map['title'][] = $idx;
			} elseif (str_contains($h, 'a.a.') || str_contains($h, 'anno accademico') || $h === 'aa') {
				$map['aa'][] = $idx;
			} elseif (str_contains($h, 'sezione')) {
				$map['sezione'][] = $idx;
			} elseif (str_contains($h, 'corso')) {
				$map['corso'][] = $idx;
			} elseif (
				str_contains($h, 'pdf') ||
				str_contains($h, 'allegat') ||
				str_contains($h, 'document') ||
				str_contains($h, 'booklet') ||
				str_contains($h, 'relazion') ||
				str_contains($h, 'presentazion') ||
				str_contains($h, 'elaborat') ||
				str_contains($h, 'tavol')
			) {
				$map['attachments'][] = $idx;
			} elseif (str_contains($h, 'foto') || str_contains($h, 'immagin') || str_contains($h, 'carica') || str_contains($h, 'media') || str_contains($h, 'file')) {
				$map['photos'][] = $idx;
			} elseif (str_contains($h, 'descrizione') || str_contains($h, 'description')) {
				$map['description'][] = $idx;
			} elseif (str_contains($h, '@ig') || str_contains($h, 'instagram') || preg_match('/\big\b/', $h) || str_contains($h, 'contatt')) {
				$map['instagram'][] = $idx;
			} elseif ($h === 'anno' || (str_contains($h, 'anno') && !str_contains($h, 'accademico'))) {
				$map['anno'][] = $idx;
			}
		}

		return $map;
	}

	private static function readFirst(array $row, array $indices): string
	{
		foreach ($indices as $idx) {
			if (isset($row[$idx])) {
				$val = trim((string)$row[$idx]);
				if ($val !== '') {
					return $val;
				}
			}
		}
		return '';
	}

	private static function readAllNonEmpty(array $row, array $indices): array
	{
		$out = [];
		foreach ($indices as $idx) {
			if (isset($row[$idx])) {
				$val = trim((string)$row[$idx]);
				if ($val !== '') {
					$out[] = $val;
				}
			}
		}
		return $out;
	}

	private static function normalizeAnno(string $raw): string
	{
		$upper = mb_strtoupper(trim(preg_replace('/\s+/', ' ', $raw) ?? $raw), 'UTF-8');
		$map = [
			'1'        => 'Primo',
			'1°'       => 'Primo',
			'1° ANNO'  => 'Primo',
			'1 ANNO'   => 'Primo',
			'PRIMO'    => 'Primo',
			'PRIMO ANNO' => 'Primo',
			'2'        => 'Secondo',
			'2°'       => 'Secondo',
			'2° ANNO'  => 'Secondo',
			'2 ANNO'   => 'Secondo',
			'SECONDO'  => 'Secondo',
			'SECONDO ANNO' => 'Secondo',
			'3'        => 'Terzo',
			'3°'       => 'Terzo',
			'3° ANNO'  => 'Terzo',
			'3 ANNO'   => 'Terzo',
			'TERZO'    => 'Terzo',
			'TERZO ANNO' => 'Terzo',
		];
		return $map[$upper] ?? trim($raw);
	}

	/**
	 * Normalizza l'elenco studenti separando sempre i vari "Nome Cognome" con la virgola (", ").
	 * Gestisce virgole, punti e virgola, a capo, slash, trattini, "&", congiunzioni ("e"/"ed")
	 * e anche nomi multipli separati solo da spazi (es. "Arjuna Vannucci Lucia Traversi").
	 */
	public static function normalizeStudents(string $raw): string
	{
		$raw = trim($raw);
		if ($raw === '') {
			return '';
		}

		// Normalizza separatori espliciti (a capo, ;, /, |, &, " - ", " – ", " — ", " e ", " ed ")
		$normalized = str_replace(["\r\n", "\r"], "\n", $raw);
		$normalized = preg_replace('/[;\n\/|&]+/u', ',', $normalized) ?? $normalized;
		$normalized = preg_replace('/\s+[-–—]\s+/u', ',', $normalized) ?? $normalized;
		$normalized = preg_replace('/\s+(?:e|ed)\s+/iu', ',', $normalized) ?? $normalized;

		$segments = preg_split('/\s*,\s*/u', $normalized) ?: [];
		$particles = [
			'de', 'del', 'della', 'delle', 'dello', 'dei', 'degli',
			'di', 'da', 'dal', 'dalla', 'dalle', 'dallo', 'dai', 'dagli',
			'la', 'le', 'lo', 'li', 'van', 'von', 'san', 'santa', "sant'", "d'", "de'",
		];

		$people = [];
		foreach ($segments as $segment) {
			$segment = trim(preg_replace('/\s+/u', ' ', $segment) ?? $segment);
			if ($segment === '') {
				continue;
			}

			$words = preg_split('/\s+/u', $segment) ?: [];
			$units = [];
			$count = count($words);
			for ($i = 0; $i < $count; $i++) {
				$word = $words[$i];
				$lower = mb_strtolower($word, 'UTF-8');
				if (in_array($lower, $particles, true) && $i + 1 < $count) {
					$units[] = $word . ' ' . $words[$i + 1];
					$i++;
				} else {
					$units[] = $word;
				}
			}

			$unitCount = count($units);
			if ($unitCount >= 4 && $unitCount % 2 === 0) {
				for ($i = 0; $i < $unitCount; $i += 2) {
					$people[] = $units[$i] . ' ' . $units[$i + 1];
				}
			} else {
				$people[] = $segment;
			}
		}

		return implode(', ', $people);
	}

	private static function normalizeAaKey(string $aa): string
	{
		$norm = strtolower(trim($aa));
		return preg_replace('/^(\d{4})\/20(\d{2})$/', '$1/$2', $norm) ?? $norm;
	}

	private static function buildContact(string $instagram, string $email): string
	{
		$lines = [];
		$ig = trim($instagram);
		if ($ig !== '' && $ig !== '/' && $ig !== '-') {
			if (!str_starts_with($ig, '@') && !preg_match('#^https?://#i', $ig)) {
				$ig = '@' . ltrim($ig, '@');
			}
			$lines[] = $ig;
		}
		$mail = trim($email);
		if ($mail !== '' && $mail !== '/' && $mail !== '-') {
			$lines[] = $mail;
		}
		return implode("\n", $lines);
	}

	/**
	 * Separa i link Google Drive (o URL diretti) tra immagini/media e allegati PDF.
	 *
	 * @param array<string, array{type: string, name: string, mime: string, checkedAt: int}> $driveMeta
	 * @return array{media: array<int, array>, attachments: array<int, array>}
	 */
	private static function parseMediaAndAttachments(
		string $photosRaw,
		string $attachmentsRaw,
		string $title,
		array $driveMeta
	): array {
		$media = [];
		$attachments = [];
		$seen = [];

		$sources = [
			['raw' => $photosRaw, 'isAttachmentCol' => false],
			['raw' => $attachmentsRaw, 'isAttachmentCol' => true],
		];

		foreach ($sources as $source) {
			$raw = trim($source['raw']);
			if ($raw === '') {
				continue;
			}

			$isAttachmentCol = $source['isAttachmentCol'];
			$parts = preg_split('/[\r\n,]+/', $raw) ?: [];

			foreach ($parts as $part) {
				$url = trim($part);
				if ($url === '' || isset($seen[$url])) {
					continue;
				}
				$seen[$url] = true;

				$driveId = self::extractDriveFileId($url);
				if ($driveId !== null) {
					$meta = $driveMeta[$driveId] ?? null;
					$detectedType = (string)($meta['type'] ?? 'unknown');
					$detectedName = trim((string)($meta['name'] ?? ''));

					$isPdf = $detectedType === 'pdf'
						|| ($isAttachmentCol && $detectedType !== 'image' && $detectedType !== 'video');

					if ($isPdf) {
						$fallbackName = count($attachments) === 0
							? 'Allegato PDF'
							: 'Allegato PDF ' . (count($attachments) + 1);
						$coverUrl = function_exists('url')
							? url('orma-pdf-cover/' . rawurlencode($driveId) . '.jpg')
							: '/orma-pdf-cover/' . rawurlencode($driveId) . '.jpg';
						$attachments[] = [
							'type'         => 'pdf',
							'name'         => $detectedName !== '' ? $detectedName : $fallbackName,
							'drive_id'     => $driveId,
							'preview_url'  => 'https://drive.google.com/file/d/' . rawurlencode($driveId) . '/preview',
							'view_url'     => 'https://drive.google.com/file/d/' . rawurlencode($driveId) . '/view',
							'download_url' => 'https://drive.google.com/uc?export=download&id=' . rawurlencode($driveId),
							'url'          => $coverUrl,
							'thumb'        => $coverUrl,
						];
					} else {
						if (count($media) < 10) {
							$isVideo = $detectedType === 'video';
							$videoUrl = '';
							if ($isVideo) {
								$videoUrl = function_exists('url')
									? url('orma-drive-video/' . rawurlencode($driveId) . '.mp4')
									: '/orma-drive-video/' . rawurlencode($driveId) . '.mp4';
							}
							$media[] = [
								'type'      => $isVideo ? 'video' : 'image',
								'name'      => $detectedName,
								'url'       => 'https://drive.google.com/thumbnail?id=' . rawurlencode($driveId) . '&sz=w1600',
								'thumb'     => 'https://drive.google.com/thumbnail?id=' . rawurlencode($driveId) . '&sz=w800',
								'video_url' => $videoUrl,
								'mime'      => (string)($meta['mime'] ?? ($isVideo ? 'video/mp4' : '')),
								'alt'       => $title,
								'drive_id'  => $driveId,
							];
						}
					}
				} elseif (preg_match('#^https?://#i', $url)) {
					$urlPath = (string)(parse_url($url, PHP_URL_PATH) ?? '');
					$ext = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));
					$isPdf = ($ext === 'pdf') || $isAttachmentCol;

					if ($isPdf) {
						$baseName = trim(rawurldecode(pathinfo($urlPath, PATHINFO_BASENAME)));
						if ($baseName === '' || $baseName === '/') {
							$baseName = count($attachments) === 0
								? 'Allegato PDF'
								: 'Allegato PDF ' . (count($attachments) + 1);
						}
						$attachments[] = [
							'type'         => 'pdf',
							'name'         => $baseName,
							'drive_id'     => null,
							'preview_url'  => $url,
							'view_url'     => $url,
							'download_url' => $url,
							'thumb'        => '',
						];
					} else {
						if (count($media) < 10) {
							$isVideo = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true);
							$media[] = [
								'type'      => $isVideo ? 'video' : 'image',
								'name'      => trim(rawurldecode(pathinfo($urlPath, PATHINFO_BASENAME))),
								'url'       => $url,
								'thumb'     => $url,
								'video_url' => $isVideo ? $url : '',
								'mime'      => $ext === 'webm' ? 'video/webm' : ($isVideo ? 'video/mp4' : ''),
								'alt'       => $title,
								'drive_id'  => null,
							];
						}
					}
				}
			}
		}

		return [
			'media'       => $media,
			'attachments' => $attachments,
		];
	}

	/**
	 * Risolve tipo MIME e nome file per un elenco di Google Drive ID, usando cache JSON persistente.
	 *
	 * @param string[] $driveIds
	 * @return array<string, array{type: string, name: string, mime: string, checkedAt: int}>
	 */
	private static function resolveDriveMetaBatch(array $driveIds): array
	{
		$cacheFile = self::driveMetaCachePath();
		$cache = [];
		if (is_file($cacheFile)) {
			$raw = @file_get_contents($cacheFile);
			if (is_string($raw) && $raw !== '') {
				$decoded = json_decode($raw, true);
				if (is_array($decoded)) {
					$cache = $decoded;
				}
			}
		}

		$now = time();
		$toProbe = [];
		foreach ($driveIds as $id) {
			if (!isset($cache[$id]) || !is_array($cache[$id])) {
				$toProbe[] = $id;
				continue;
			}
			$entry = $cache[$id];
			$checkedAt = (int)($entry['checkedAt'] ?? 0);
			$type = (string)($entry['type'] ?? 'unknown');
			$ttl = ($type === 'unknown') ? self::DRIVE_META_TTL_UNKNOWN : self::DRIVE_META_TTL_OK;
			if (($now - $checkedAt) > $ttl) {
				$toProbe[] = $id;
			}
		}

		if (!empty($toProbe)) {
			$probed = self::probeDriveMetaMulti($toProbe);
			$dirty = false;
			foreach ($probed as $id => $meta) {
				$isTransient = !empty($meta['_transient']);
				unset($meta['_transient']);
				if ($isTransient) {
					if (!isset($cache[$id])) {
						$cache[$id] = $meta;
					}
					continue;
				}
				$cache[$id] = $meta;
				$dirty = true;
			}
			if ($dirty) {
				@file_put_contents(
					$cacheFile,
					json_encode($cache, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
					LOCK_EX
				);
			}
		}

		$result = [];
		foreach ($driveIds as $id) {
			if (isset($cache[$id]) && is_array($cache[$id])) {
				$result[$id] = $cache[$id];
			}
		}
		return $result;
	}

	/**
	 * Esegue richieste HEAD parallele (curl_multi) su Google Drive per identificare tipo MIME e filename.
	 *
	 * @param string[] $driveIds
	 * @return array<string, array{type: string, name: string, mime: string, checkedAt: int}>
	 */
	private static function probeDriveMetaMulti(array $driveIds): array
	{
		$now = time();
		$results = [];

		if (!function_exists('curl_multi_init')) {
			foreach ($driveIds as $id) {
				$results[$id] = ['type' => 'unknown', 'name' => '', 'mime' => '', 'checkedAt' => $now];
			}
			return $results;
		}

		foreach (array_chunk($driveIds, 10) as $chunk) {
			$mh = curl_multi_init();
			$handles = [];
			$headersById = [];

			foreach ($chunk as $id) {
				$headersById[$id] = [];
				$url = 'https://drive.google.com/uc?export=download&id=' . rawurlencode($id);
				$ch = curl_init($url);
				curl_setopt_array($ch, [
					CURLOPT_NOBODY         => true,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_MAXREDIRS      => 5,
					CURLOPT_TIMEOUT        => 15,
					CURLOPT_CONNECTTIMEOUT => 8,
					CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
					CURLOPT_HEADERFUNCTION => static function ($curl, string $headerLine) use (&$headersById, $id): int {
						$len = strlen($headerLine);
						$trimmed = trim($headerLine);
						if ($trimmed === '') {
							return $len;
						}
						// Reset su ogni nuova risposta HTTP (dopo redirect)
						if (stripos($trimmed, 'HTTP/') === 0) {
							$headersById[$id] = [];
							return $len;
						}
						$parts = explode(':', $trimmed, 2);
						if (count($parts) === 2) {
							$headersById[$id][strtolower(trim($parts[0]))] = trim($parts[1]);
						}
						return $len;
					},
				]);
				self::applyCurlSslOptions($ch);
				curl_multi_add_handle($mh, $ch);
				$handles[$id] = $ch;
			}

			$active = null;
			do {
				$mrc = curl_multi_exec($mh, $active);
				if ($active) {
					curl_multi_select($mh, 0.5);
				}
			} while ($active && $mrc === CURLM_OK);

			foreach ($handles as $id => $ch) {
				$errno = curl_errno($ch);
				$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
				$hdrs = $headersById[$id] ?? [];
				$contentType = strtolower((string)($hdrs['content-type'] ?? curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?? ''));
				if (str_contains($contentType, ';')) {
					$contentType = trim(explode(';', $contentType, 2)[0]);
				}
				$disposition = (string)($hdrs['content-disposition'] ?? '');
				$filename = self::parseContentDispositionFilename($disposition);

				$type = 'unknown';
				if ($contentType === 'application/pdf' || preg_match('/\.pdf$/i', $filename)) {
					$type = 'pdf';
				} elseif (str_starts_with($contentType, 'image/') || preg_match('/\.(jpe?g|png|webp|gif|avif|svg)$/i', $filename)) {
					$type = 'image';
				} elseif (str_starts_with($contentType, 'video/') || preg_match('/\.(mp4|mov|webm|m4v)$/i', $filename)) {
					$type = 'video';
				}

				$isTransient = $errno !== 0
					|| ($type === 'unknown' && $filename === '' && ($httpCode === 0 || $httpCode >= 300 || $contentType === 'application/binary'));

				$results[$id] = [
					'type'       => $type,
					'name'       => $filename,
					'mime'       => $contentType,
					'checkedAt'  => $now,
					'_transient' => $isTransient,
				];

				curl_multi_remove_handle($mh, $ch);
			}

			curl_multi_close($mh);
		}

		return $results;
	}

	private static function parseContentDispositionFilename(string $disposition): string
	{
		if ($disposition === '') {
			return '';
		}
		// RFC 5987: filename*=UTF-8''nome%20file.pdf
		if (preg_match("/filename\*\s*=\s*(?:UTF-8|utf-8)''([^;\r\n]+)/i", $disposition, $m)) {
			return trim(rawurldecode(trim($m[1], "\"' \t")));
		}
		// Standard: filename="nome file.pdf"
		if (preg_match('/filename\s*=\s*"([^"]+)"/i', $disposition, $m)) {
			return trim($m[1]);
		}
		if (preg_match('/filename\s*=\s*([^;\r\n]+)/i', $disposition, $m)) {
			return trim($m[1], "\"' \t");
		}
		return '';
	}

	private static function driveMetaCachePath(): string
	{
		$cacheDir = kirby()->root('cache') . '/orma-sheet';
		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0775, true);
		}
		return $cacheDir . '/drive-meta.json';
	}

	private static function extractDriveFileId(string $url): ?string
	{
		if (!str_contains($url, 'drive.google.com') && !str_contains($url, 'docs.google.com')) {
			return null;
		}
		if (preg_match('#/file/d/([a-zA-Z0-9_-]{10,})#', $url, $m)) {
			return $m[1];
		}
		if (preg_match('/[?&]id=([a-zA-Z0-9_-]{10,})/', $url, $m)) {
			return $m[1];
		}
		return null;
	}

	private static function cacheFilePath(string $cacheKey): string
	{
		$safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $cacheKey) ?? 'sheet';
		$cacheDir = kirby()->root('cache') . '/orma-sheet';
		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0775, true);
		}
		return $cacheDir . '/' . $safeKey . '.csv';
	}

	private static function writeCache(string $cacheFile, string $content): void
	{
		@file_put_contents($cacheFile, $content, LOCK_EX);
	}

	private static function fallbackOrError(
		string $cacheFile,
		string $sheetId,
		?string $gid,
		string $error,
		bool $forceRefresh
	): array {
		if (!$forceRefresh && is_file($cacheFile)) {
			$cachedCsv = @file_get_contents($cacheFile);
			if (is_string($cachedCsv) && $cachedCsv !== '') {
				$result = self::parseCsv($cachedCsv, $sheetId, $gid, true, true);
				$result['error'] = $error;
				return $result;
			}
		}

		return [
			'ok'            => false,
			'error'         => $error,
			'sheetId'       => $sheetId,
			'gid'           => $gid,
			'headers'       => [],
			'mappedColumns' => [],
			'items'         => [],
			'fromCache'     => false,
			'stale'         => false,
			'checkedAt'     => date('H:i:s'),
		];
	}

	/**
	 * Applica le opzioni SSL a un handle cURL usando il bundle CA incluso in Kirby
	 * (evita l'errore "unable to get local issuer certificate (20)" su MAMP/hosting/locale).
	 */
	private static function applyCurlSslOptions($ch): void
	{
		$options = [
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
		];

		$cacert = null;
		if (function_exists('kirby')) {
			$candidate = kirby()->root('kirby') . '/cacert.pem';
			if (is_file($candidate)) {
				$cacert = $candidate;
			}
		}
		if ($cacert === null) {
			$fallback = dirname(__DIR__, 3) . '/kirby/cacert.pem';
			if (is_file($fallback)) {
				$cacert = $fallback;
			}
		}
		if ($cacert !== null) {
			$options[CURLOPT_CAINFO] = $cacert;
		}

		curl_setopt_array($ch, $options);
	}

	/**
	 * @return array{ok: bool, body: ?string, status: int, error: ?string}
	 */
	private static function httpGet(string $url): array
	{
		if (function_exists('curl_init')) {
			$ch = curl_init($url);
			curl_setopt_array($ch, [
				CURLOPT_RETURNTRANSFER => true,
				CURLOPT_FOLLOWLOCATION => true,
				CURLOPT_MAXREDIRS      => 5,
				CURLOPT_TIMEOUT        => self::FETCH_TIMEOUT_SECONDS,
				CURLOPT_CONNECTTIMEOUT => 5,
				CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
			]);
			self::applyCurlSslOptions($ch);
			$body = curl_exec($ch);
			$errno = curl_errno($ch);
			$errMsg = curl_error($ch);
			$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);

			if ($errno !== 0) {
				return [
					'ok'     => false,
					'body'   => null,
					'status' => 0,
					'error'  => 'Errore di connessione al Google Sheet: ' . $errMsg,
				];
			}

			if ($status >= 400) {
				return [
					'ok'     => false,
					'body'   => null,
					'status' => $status,
					'error'  => 'Google Sheets ha risposto con HTTP ' . $status . '. Verifica che il link sia corretto e pubblico.',
				];
			}

			return [
				'ok'     => true,
				'body'   => is_string($body) ? $body : '',
				'status' => $status,
				'error'  => null,
			];
		}

		$ctx = stream_context_create([
			'http' => [
				'method'          => 'GET',
				'timeout'         => self::FETCH_TIMEOUT_SECONDS,
				'follow_location' => 1,
				'user_agent'      => 'Orma-Kirby-Archive/1.0',
			],
		]);
		$body = @file_get_contents($url, false, $ctx);
		if ($body === false) {
			return [
				'ok'     => false,
				'body'   => null,
				'status' => 0,
				'error'  => 'Impossibile scaricare il CSV del Google Sheet.',
			];
		}

		return [
			'ok'     => true,
			'body'   => $body,
			'status' => 200,
			'error'  => null,
		];
	}

	/**
	 * Controlla se un'immagine Google Drive risponde con content-type image/* senza login.
	 *
	 * @return array{public: bool, contentType: string}
	 */
	private static function probeImagePublic(string $url): array
	{
		if (!function_exists('curl_init')) {
			return ['public' => true, 'contentType' => 'unknown'];
		}

		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_NOBODY         => true,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 5,
			CURLOPT_TIMEOUT        => 6,
			CURLOPT_CONNECTTIMEOUT => 4,
			CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
		]);
		self::applyCurlSslOptions($ch);
		curl_exec($ch);
		$contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
		$effectiveUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);

		$isLoginRedirect = str_contains($effectiveUrl, 'accounts.google.com');
		$isImage = stripos($contentType, 'image/') === 0;

		return [
			'public'      => !$isLoginRedirect && $isImage,
			'contentType' => $contentType,
		];
	}

	/**
	 * Scarica e mette in cache un video da Google Drive per lo streaming nel player HTML5.
	 */
	public static function getDriveVideo(string $driveId): ?string
	{
		if (!preg_match('/^[a-zA-Z0-9_-]{10,100}$/', $driveId)) {
			return null;
		}

		$cacheDir = self::driveVideoCacheDir();
		$cachePath = $cacheDir . '/' . $driveId . '.mp4';

		if (is_file($cachePath) && filesize($cachePath) > 0) {
			return $cachePath;
		}

		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0775, true);
		}

		$tmpVideo = $cacheDir . '/.tmp-' . $driveId . '-' . uniqid('', true) . '.mp4';

		try {
			$downloadUrl = 'https://drive.google.com/uc?export=download&id=' . rawurlencode($driveId);
			if (!self::downloadVideoFile($downloadUrl, $tmpVideo)) {
				return null;
			}

			if (!is_file($tmpVideo) || filesize($tmpVideo) === 0) {
				return null;
			}

			if (!@rename($tmpVideo, $cachePath)) {
				@copy($tmpVideo, $cachePath);
			}

			return (is_file($cachePath) && filesize($cachePath) > 0) ? $cachePath : null;
		} finally {
			if (is_file($tmpVideo)) {
				@unlink($tmpVideo);
			}
		}
	}

	private static function driveVideoCacheDir(): string
	{
		$root = function_exists('kirby') ? kirby()->root('cache') : dirname(__DIR__, 2) . '/cache';
		return rtrim($root, '/') . '/orma-drive-videos';
	}

	private static function isHtmlFile(string $path): bool
	{
		$head = ltrim((string)@file_get_contents($path, false, null, 0, 512));
		return $head === '' || stripos($head, '<!doctype') === 0 || stripos($head, '<html') === 0;
	}

	/**
	 * Scarica un video da URL (gestendo redirect e eventuale pagina conferma Google Drive).
	 */
	private static function downloadVideoFile(string $url, string $destPath): bool
	{
		if (!function_exists('curl_init')) {
			return false;
		}

		$fp = @fopen($destPath, 'wb');
		if ($fp === false) {
			return false;
		}

		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_FILE           => $fp,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 8,
			CURLOPT_TIMEOUT        => 120,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
		]);
		self::applyCurlSslOptions($ch);
		$ok = curl_exec($ch);
		$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		fclose($fp);

		if ($ok === false || $status >= 400 || !is_file($destPath) || filesize($destPath) < 16) {
			return false;
		}

		if (!self::isHtmlFile($destPath)) {
			return true;
		}

		if (filesize($destPath) < 512 * 1024) {
			$html = (string)@file_get_contents($destPath);
			if (preg_match('/action="(https:\/\/drive\.usercontent\.google\.com\/download[^"]*)"/i', $html, $actionMatch)) {
				$confirmUrl = html_entity_decode($actionMatch[1], ENT_QUOTES, 'UTF-8');
				$params = [];
				if (preg_match_all('/<input[^>]+type="hidden"[^>]+name="([^"]+)"[^>]+value="([^"]*)"/i', $html, $inputs, PREG_SET_ORDER)) {
					foreach ($inputs as $inp) {
						$params[$inp[1]] = html_entity_decode($inp[2], ENT_QUOTES, 'UTF-8');
					}
				}
				if (!empty($params)) {
					$sep = str_contains($confirmUrl, '?') ? '&' : '?';
					$confirmUrl .= $sep . http_build_query($params);
				}

				$fp2 = @fopen($destPath, 'wb');
				if ($fp2 !== false) {
					$ch2 = curl_init($confirmUrl);
					curl_setopt_array($ch2, [
						CURLOPT_FILE           => $fp2,
						CURLOPT_FOLLOWLOCATION => true,
						CURLOPT_MAXREDIRS      => 8,
						CURLOPT_TIMEOUT        => 120,
						CURLOPT_CONNECTTIMEOUT => 10,
						CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
					]);
					self::applyCurlSslOptions($ch2);
					$ok2 = curl_exec($ch2);
					$status2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
					fclose($fp2);

					if ($ok2 !== false && $status2 < 400 && is_file($destPath) && filesize($destPath) >= 16 && !self::isHtmlFile($destPath)) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Scarica e mette in cache un PDF da Google Drive per la lettura sfogliabile nella scheda progetto.
	 */
	public static function getDrivePdf(string $driveId): ?string
	{
		if (!preg_match('/^[a-zA-Z0-9_-]{10,100}$/', $driveId)) {
			return null;
		}

		$cacheDir = self::drivePdfCacheDir();
		$cachePath = $cacheDir . '/' . $driveId . '.pdf';

		if (is_file($cachePath) && filesize($cachePath) > 0) {
			return $cachePath;
		}

		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0775, true);
		}

		$tmpPdf = $cacheDir . '/.tmp-' . $driveId . '-' . uniqid('', true) . '.pdf';

		try {
			$downloadUrl = 'https://drive.google.com/uc?export=download&id=' . rawurlencode($driveId);
			if (!self::downloadPdfFile($downloadUrl, $tmpPdf)) {
				return null;
			}

			if (!is_file($tmpPdf) || filesize($tmpPdf) < 16) {
				return null;
			}

			if (!@rename($tmpPdf, $cachePath)) {
				@copy($tmpPdf, $cachePath);
			}

			return (is_file($cachePath) && filesize($cachePath) > 0) ? $cachePath : null;
		} finally {
			if (is_file($tmpPdf)) {
				@unlink($tmpPdf);
			}
		}
	}

	private static function drivePdfCacheDir(): string
	{
		$root = function_exists('kirby')
			? kirby()->root('cache')
			: dirname(__DIR__, 2) . '/cache';

		return rtrim($root, '/') . '/orma-drive-pdfs';
	}

	/**
	 * Scarica un PDF da Google Drive e genera (con cache su disco) la copertina JPEG della prima pagina.
	 */
	public static function getDrivePdfCover(string $driveId): ?string
	{
		if (!preg_match('/^[a-zA-Z0-9_-]{10,100}$/', $driveId)) {
			return null;
		}

		$cacheDir = self::pdfCoverCacheDir();
		$cachePath = $cacheDir . '/' . $driveId . '.jpg';

		if (is_file($cachePath) && filesize($cachePath) > 0) {
			return $cachePath;
		}

		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0775, true);
		}

		$tmpPdf = $cacheDir . '/.tmp-' . $driveId . '-' . uniqid('', true) . '.pdf';
		$tmpJpg = $cacheDir . '/.tmp-' . $driveId . '-' . uniqid('', true) . '.jpg';

		try {
			$downloadUrl = 'https://drive.google.com/uc?export=download&id=' . rawurlencode($driveId);
			if (!self::downloadPdfFile($downloadUrl, $tmpPdf)) {
				return null;
			}

			if (!self::renderPdfFirstPageToJpeg($tmpPdf, $tmpJpg)) {
				return null;
			}

			if (!is_file($tmpJpg) || filesize($tmpJpg) === 0) {
				return null;
			}

			if (!@rename($tmpJpg, $cachePath)) {
				@copy($tmpJpg, $cachePath);
			}

			return (is_file($cachePath) && filesize($cachePath) > 0) ? $cachePath : null;
		} finally {
			if (is_file($tmpPdf)) {
				@unlink($tmpPdf);
			}
			if (is_file($tmpJpg)) {
				@unlink($tmpJpg);
			}
		}
	}

	/**
	 * Genera (con cache su disco) la copertina JPEG della prima pagina di un PDF locale.
	 */
	public static function getLocalPdfCover(string $pdfPath): ?string
	{
		if (!is_file($pdfPath) || !is_readable($pdfPath)) {
			return null;
		}

		$cacheDir = self::pdfCoverCacheDir();
		$hash = md5($pdfPath . '|' . (string)@filemtime($pdfPath));
		$cachePath = $cacheDir . '/local-' . $hash . '.jpg';

		if (is_file($cachePath) && filesize($cachePath) > 0) {
			return $cachePath;
		}

		if (!is_dir($cacheDir)) {
			@mkdir($cacheDir, 0775, true);
		}

		$tmpJpg = $cacheDir . '/.tmp-local-' . $hash . '-' . uniqid('', true) . '.jpg';

		try {
			if (!self::renderPdfFirstPageToJpeg($pdfPath, $tmpJpg)) {
				return null;
			}

			if (!is_file($tmpJpg) || filesize($tmpJpg) === 0) {
				return null;
			}

			if (!@rename($tmpJpg, $cachePath)) {
				@copy($tmpJpg, $cachePath);
			}

			return (is_file($cachePath) && filesize($cachePath) > 0) ? $cachePath : null;
		} finally {
			if (is_file($tmpJpg)) {
				@unlink($tmpJpg);
			}
		}
	}

	private static function pdfCoverCacheDir(): string
	{
		$root = function_exists('kirby')
			? kirby()->root('cache')
			: dirname(__DIR__, 2) . '/cache';

		return rtrim($root, '/') . '/orma-pdf-covers';
	}

	/**
	 * Scarica un PDF da URL (gestendo redirect e eventuale pagina conferma Google Drive) e verifica l'header %PDF-.
	 */
	private static function downloadPdfFile(string $url, string $destPath): bool
	{
		if (!function_exists('curl_init')) {
			return false;
		}

		$fp = @fopen($destPath, 'wb');
		if ($fp === false) {
			return false;
		}

		$ch = curl_init($url);
		curl_setopt_array($ch, [
			CURLOPT_FILE           => $fp,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS      => 8,
			CURLOPT_TIMEOUT        => 45,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
		]);
		self::applyCurlSslOptions($ch);
		$ok = curl_exec($ch);
		$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
		fclose($fp);

		if ($ok === false || $status >= 400 || !is_file($destPath) || filesize($destPath) < 16) {
			return false;
		}

		$head = (string)@file_get_contents($destPath, false, null, 0, 16);
		if (str_starts_with(ltrim($head), '%PDF-')) {
			return true;
		}

		// Se Google Drive ha restituito la pagina HTML di conferma per file grandi, estrae il link diretto
		if (filesize($destPath) < 512 * 1024) {
			$html = (string)@file_get_contents($destPath);
			if (preg_match('/action="(https:\/\/drive\.usercontent\.google\.com\/download[^"]*)"/i', $html, $actionMatch)) {
				$confirmUrl = html_entity_decode($actionMatch[1], ENT_QUOTES, 'UTF-8');
				$params = [];
				if (preg_match_all('/<input[^>]+type="hidden"[^>]+name="([^"]+)"[^>]+value="([^"]*)"/i', $html, $inputs, PREG_SET_ORDER)) {
					foreach ($inputs as $inp) {
						$params[$inp[1]] = html_entity_decode($inp[2], ENT_QUOTES, 'UTF-8');
					}
				}
				if (!empty($params)) {
					$sep = str_contains($confirmUrl, '?') ? '&' : '?';
					$confirmUrl .= $sep . http_build_query($params);
				}

				$fp2 = @fopen($destPath, 'wb');
				if ($fp2 !== false) {
					$ch2 = curl_init($confirmUrl);
					curl_setopt_array($ch2, [
						CURLOPT_FILE           => $fp2,
						CURLOPT_FOLLOWLOCATION => true,
						CURLOPT_MAXREDIRS      => 8,
						CURLOPT_TIMEOUT        => 45,
						CURLOPT_CONNECTTIMEOUT => 10,
						CURLOPT_USERAGENT      => 'Orma-Kirby-Archive/1.0',
					]);
					self::applyCurlSslOptions($ch2);
					$ok2 = curl_exec($ch2);
					$status2 = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
					fclose($fp2);

					if ($ok2 !== false && $status2 < 400 && is_file($destPath) && filesize($destPath) >= 16) {
						$head2 = (string)@file_get_contents($destPath, false, null, 0, 16);
						if (str_starts_with(ltrim($head2), '%PDF-')) {
							return true;
						}
					}
				}
			}
		}

		return false;
	}

	/**
	 * Renderizza la prima pagina di un PDF in un'immagine JPEG (max 1600px).
	 */
	public static function renderPdfFirstPageToJpeg(string $pdfPath, string $outputJpgPath): bool
	{
		if (!is_file($pdfPath) || filesize($pdfPath) < 16) {
			return false;
		}

		// 1. macOS sips
		if (is_executable('/usr/bin/sips') && function_exists('exec')) {
			$cmd = '/usr/bin/sips -s format jpeg -s formatOptions 88 -Z 1600 '
				. escapeshellarg($pdfPath)
				. ' --out '
				. escapeshellarg($outputJpgPath)
				. ' 2>/dev/null';
			$out = [];
			$code = 1;
			@exec($cmd, $out, $code);
			if ($code === 0 && is_file($outputJpgPath) && filesize($outputJpgPath) > 0) {
				return true;
			}
		}

		// 2. Linux/macOS pdftoppm (poppler-utils)
		if (function_exists('exec')) {
			$pdftoppm = trim((string)@shell_exec('command -v pdftoppm 2>/dev/null'));
			if ($pdftoppm !== '') {
				$prefix = $outputJpgPath . '.page';
				$cmd = escapeshellcmd($pdftoppm)
					. ' -jpeg -jpegopt quality=88 -f 1 -l 1 -singlefile -scale-to 1600 '
					. escapeshellarg($pdfPath)
					. ' '
					. escapeshellarg($prefix)
					. ' 2>/dev/null';
				$out = [];
				$code = 1;
				@exec($cmd, $out, $code);
				if ($code === 0 && is_file($prefix . '.jpg') && filesize($prefix . '.jpg') > 0) {
					@rename($prefix . '.jpg', $outputJpgPath);
					return is_file($outputJpgPath) && filesize($outputJpgPath) > 0;
				}
			}

			// 3. Ghostscript
			$gs = trim((string)@shell_exec('command -v gs 2>/dev/null'));
			if ($gs !== '') {
				$cmd = escapeshellcmd($gs)
					. ' -dSAFER -dBATCH -dNOPAUSE -sDEVICE=jpeg -dJPEGQ=88 -r150 -dFirstPage=1 -dLastPage=1 -sOutputFile='
					. escapeshellarg($outputJpgPath)
					. ' '
					. escapeshellarg($pdfPath)
					. ' 2>/dev/null';
				$out = [];
				$code = 1;
				@exec($cmd, $out, $code);
				if ($code === 0 && is_file($outputJpgPath) && filesize($outputJpgPath) > 0) {
					return true;
				}
			}
		}

		// 4. PHP Imagick
		if (class_exists(\Imagick::class)) {
			try {
				$im = new \Imagick();
				$im->setResolution(150, 150);
				$im->readImage($pdfPath . '[0]');
				$im->setImageBackgroundColor('white');
				$im = $im->mergeImageLayers(\Imagick::LAYERMETHOD_FLATTEN);
				$im->setImageFormat('jpeg');
				$im->setImageCompressionQuality(88);
				$im->thumbnailImage(1600, 1600, true);
				$im->writeImage($outputJpgPath);
				$im->clear();
				return is_file($outputJpgPath) && filesize($outputJpgPath) > 0;
			} catch (\Throwable $e) {
				// fallback below
			}
		}

		return false;
	}
}
