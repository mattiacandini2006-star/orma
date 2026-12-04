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
					'sheet_cover'     => $item['cover'],
					'sheet_media'     => json_encode($item['media'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
					'sheet_timestamp' => $item['timestamp'],
					'sheet_virtual'   => 'true',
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
		$items = [];

		// Processa le righe in ordine cronologico (dal basso verso l'alto solo dopo)
		// così gli slug restano stabili per sempre anche quando arrivano nuove risposte.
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

			$timestamp   = self::readFirst($row, $colMap['timestamp']);
			$students    = self::readFirst($row, $colMap['students']);
			$email       = self::readFirst($row, $colMap['email']);
			$aa          = self::readFirst($row, $colMap['aa']);
			$sezione     = mb_strtoupper(self::readFirst($row, $colMap['sezione']), 'UTF-8');
			$anno        = self::normalizeAnno(self::readFirst($row, $colMap['anno']));
			$corsoList   = self::readAllNonEmpty($row, $colMap['corso']);
			$corso       = implode(', ', array_unique($corsoList));
			$description = self::readFirst($row, $colMap['description']);
			$instagram   = self::readFirst($row, $colMap['instagram']);
			$photosRaw   = implode(', ', self::readAllNonEmpty($row, $colMap['photos']));

			$contact = self::buildContact($instagram, $email);
			$media = self::parseMediaUrls($photosRaw, $title);
			$cover = !empty($media) ? $media[0]['thumb'] : '';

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
				'rowNumber'   => $i + 1,
				'slug'        => $slug,
				'timestamp'   => $timestamp,
				'title'       => $title,
				'students'    => $students,
				'email'       => $email,
				'instagram'   => $instagram,
				'contact'     => $contact,
				'aa'          => $aa,
				'anno'        => $anno,
				'sezione'     => $sezione,
				'corso'       => $corso,
				'description' => $description,
				'cover'       => $cover,
				'media'       => $media,
				'mediaCount'  => count($media),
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
			} elseif (str_contains($h, 'foto') || str_contains($h, 'immagin') || str_contains($h, 'carica') || str_contains($h, 'media')) {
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
	 * Converte i link Google Drive (o URL immagini diretti) della cella foto in URL visualizzabili.
	 *
	 * @return array<int, array{url: string, thumb: string, alt: string, drive_id: ?string}>
	 */
	private static function parseMediaUrls(string $raw, string $title): array
	{
		if (trim($raw) === '') {
			return [];
		}

		$parts = preg_split('/[\r\n,]+/', $raw) ?: [];
		$media = [];
		$seen = [];

		foreach ($parts as $part) {
			$url = trim($part);
			if ($url === '' || isset($seen[$url])) {
				continue;
			}
			$seen[$url] = true;

			$driveId = self::extractDriveFileId($url);
			if ($driveId !== null) {
				$media[] = [
					'url'      => 'https://drive.google.com/thumbnail?id=' . rawurlencode($driveId) . '&sz=w1600',
					'thumb'    => 'https://drive.google.com/thumbnail?id=' . rawurlencode($driveId) . '&sz=w800',
					'alt'      => $title,
					'drive_id' => $driveId,
				];
			} elseif (preg_match('#^https?://#i', $url)) {
				$media[] = [
					'url'      => $url,
					'thumb'    => $url,
					'alt'      => $title,
					'drive_id' => null,
				];
			}

			if (count($media) >= 10) {
				break;
			}
		}

		return $media;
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
				CURLOPT_SSL_VERIFYPEER => true,
			]);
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
}
