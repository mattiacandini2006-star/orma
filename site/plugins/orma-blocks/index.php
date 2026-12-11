<?php

require_once __DIR__ . '/OrmaArchiveSheet.php';

use Kirby\Cms\Page;
use Kirby\Cms\Pages;
use Kirby\Form\Field\DisplayField;
use Kirby\Http\Response;

class OrmaNavigatorPreviewField extends DisplayField
{
	public function props(): array
	{
		$model = $this->model();
		$enabled = true;
		$separator = '>';

		if ($model !== null) {
			if ($model->navigatorEnabled()->isNotEmpty()) {
				$enabled = $model->navigatorEnabled()->toBool();
			}
			if ($model->navigatorSeparator()->isNotEmpty()) {
				$separator = $model->navigatorSeparator()->value();
			}
		}

		return [
			...parent::props(),
			'enabled'   => $enabled,
			'separator' => $separator,
		];
	}
}

class OrmaSheetStatusField extends DisplayField
{
	public function props(): array
	{
		return [
			...parent::props(),
		];
	}
}

/**
 * Page model per le pagine con template `default`.
 * Se la pagina contiene un blocco `orma-archive-grid` collegato a un Google Sheet,
 * genera automaticamente le sottopagine virtuali dei progetti dallo sheet.
 */
class OrmaDefaultPage extends Page
{
	public function children(): Pages
	{
		if ($this->children instanceof Pages) {
			return $this->children;
		}

		$sheetUrl = OrmaArchiveSheet::extractSheetUrlFromPage($this);
		if ($sheetUrl !== '') {
			return $this->children = OrmaArchiveSheet::buildVirtualPages($this, $sheetUrl);
		}

		return parent::children();
	}
}

$findArchiveGridBlock = static function ($site, $targetParent = null) {
	$fallbackBlock = null;

	foreach ($site->children() as $p) {
		if ($p->layout()->isEmpty()) {
			continue;
		}
		foreach ($p->layout()->toLayouts() as $layout) {
			foreach ($layout->columns() as $column) {
				foreach ($column->blocks()->filterBy('type', 'orma-archive-grid') as $block) {
					if ($fallbackBlock === null) {
						$fallbackBlock = $block;
					}
					if ($targetParent !== null && $p->id() === $targetParent->id()) {
						return $block;
					}
					if ($targetParent === null) {
						return $block;
					}
				}
			}
		}
	}

	return $fallbackBlock;
};

$toOptionMap = static function (array $items): array {
	$map = [];
	foreach ($items as $item) {
		$val = trim((string)$item);
		if ($val !== '') {
			$map[$val] = $val;
		}
	}
	return $map;
};

$extractOptions = static function ($block, string $type) use ($toOptionMap): array {
	if ($block) {
		$sheetUrl = trim((string)$block->content()->get('sheet_url')->value());
		if ($sheetUrl !== '') {
			$filters = OrmaArchiveSheet::buildFilterOptions(OrmaArchiveSheet::getItems($sheetUrl));
			if (isset($filters[$type]) && is_array($filters[$type])) {
				return $toOptionMap($filters[$type]);
			}
		}
	}

	if ($type === 'aa') {
		$items = ($block && $block->aa()->isNotEmpty())
			? $block->aa()->split(',')
			: ['2025/2026', '2026/2027'];
		return $toOptionMap($items);
	}
	if ($type === 'anno') {
		$items = ($block && $block->anno()->isNotEmpty())
			? $block->anno()->split(',')
			: ['Primo', 'Secondo', 'Terzo'];
		return $toOptionMap($items);
	}
	if ($type === 'sezione') {
		$items = ($block && $block->sezione()->isNotEmpty())
			? $block->sezione()->split(',')
			: ['A', 'B'];
		return $toOptionMap($items);
	}

	$items = [];
	if ($block) {
		foreach (['corsi_primo', 'corsi_secondo', 'corsi_terzo'] as $fieldName) {
			$field = $block->content()->get($fieldName);
			if ($field->isNotEmpty()) {
				foreach ($field->toStructure() as $row) {
					$title = trim($row->title()->value());
					if ($title !== '') {
						$items[] = $title;
					}
				}
			}
		}
	}
	return $toOptionMap($items);
};

Kirby::plugin('orma/blocks', [
	'pageModels' => [
		'default' => OrmaDefaultPage::class,
	],
	'fields' => [
		'orma-navigator-preview' => OrmaNavigatorPreviewField::class,
		'orma-sheet-status'      => OrmaSheetStatusField::class,
	],
	'routes' => [
		[
			'pattern' => 'orma-drive-video/(:any).mp4',
			'method'  => 'GET|HEAD',
			'action'  => function (string $driveId) {
				$videoPath = OrmaArchiveSheet::getDriveVideo($driveId);
				if ($videoPath === null || !is_file($videoPath)) {
					return new Response('Video not available', 'text/plain', 404);
				}

				$fileSize = (int)filesize($videoPath);
				if ($fileSize <= 0) {
					return new Response('Video not available', 'text/plain', 404);
				}

				$start = 0;
				$end = $fileSize - 1;
				$status = 200;
				$rangeHeader = (string)($_SERVER['HTTP_RANGE'] ?? '');

				if ($rangeHeader !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
					$reqStart = $matches[1];
					$reqEnd = $matches[2];
					if ($reqStart === '' && $reqEnd !== '') {
						$suffixLength = (int)$reqEnd;
						$start = max(0, $fileSize - $suffixLength);
					} else {
						$start = $reqStart !== '' ? (int)$reqStart : 0;
						$end = $reqEnd !== '' ? min((int)$reqEnd, $fileSize - 1) : ($fileSize - 1);
					}

					if ($start > $end || $start >= $fileSize) {
						return new Response('', 'text/plain', 416, [
							'Content-Range' => 'bytes */' . $fileSize,
						]);
					}

					$status = 206;
				}

				$length = $end - $start + 1;
				while (ob_get_level() > 0) {
					ob_end_clean();
				}

				http_response_code($status);
				header('Content-Type: video/mp4');
				header('Accept-Ranges: bytes');
				header('Content-Length: ' . $length);
				header('Cache-Control: public, max-age=2592000');
				if ($status === 206) {
					header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
				}

				if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD') {
					exit;
				}

				$fp = @fopen($videoPath, 'rb');
				if ($fp !== false) {
					if ($start > 0) {
						fseek($fp, $start);
					}
					$remaining = $length;
					while ($remaining > 0 && !feof($fp)) {
						$chunk = fread($fp, min(65536, $remaining));
						if ($chunk === false || $chunk === '') {
							break;
						}
						echo $chunk;
						flush();
						$remaining -= strlen($chunk);
					}
					fclose($fp);
				}
				exit;
			},
		],
		[
			'pattern' => 'orma-drive-pdf/(:any).pdf',
			'method'  => 'GET|HEAD',
			'action'  => function (string $driveId) {
				$pdfPath = OrmaArchiveSheet::getDrivePdf($driveId);
				if ($pdfPath === null || !is_file($pdfPath)) {
					return new Response('PDF not available', 'text/plain', 404);
				}

				$fileSize = (int)filesize($pdfPath);
				if ($fileSize <= 0) {
					return new Response('PDF not available', 'text/plain', 404);
				}

				$start = 0;
				$end = $fileSize - 1;
				$status = 200;
				$rangeHeader = (string)($_SERVER['HTTP_RANGE'] ?? '');

				if ($rangeHeader !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
					$reqStart = $matches[1];
					$reqEnd = $matches[2];
					if ($reqStart === '' && $reqEnd !== '') {
						$suffixLength = (int)$reqEnd;
						$start = max(0, $fileSize - $suffixLength);
					} else {
						$start = $reqStart !== '' ? (int)$reqStart : 0;
						$end = $reqEnd !== '' ? min((int)$reqEnd, $fileSize - 1) : ($fileSize - 1);
					}

					if ($start > $end || $start >= $fileSize) {
						return new Response('', 'text/plain', 416, [
							'Content-Range' => 'bytes */' . $fileSize,
						]);
					}

					$status = 206;
				}

				$length = $end - $start + 1;
				while (ob_get_level() > 0) {
					ob_end_clean();
				}

				http_response_code($status);
				header('Content-Type: application/pdf');
				header('Accept-Ranges: bytes');
				header('Content-Length: ' . $length);
				header('Cache-Control: public, max-age=2592000');
				if ($status === 206) {
					header('Content-Range: bytes ' . $start . '-' . $end . '/' . $fileSize);
				}

				if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'HEAD') {
					exit;
				}

				$fp = @fopen($pdfPath, 'rb');
				if ($fp !== false) {
					if ($start > 0) {
						fseek($fp, $start);
					}
					$remaining = $length;
					while ($remaining > 0 && !feof($fp)) {
						$chunk = fread($fp, min(65536, $remaining));
						if ($chunk === false || $chunk === '') {
							break;
						}
						echo $chunk;
						flush();
						$remaining -= strlen($chunk);
					}
					fclose($fp);
				}
				exit;
			},
		],
		[
			'pattern' => 'orma-pdf-cover/(:any).jpg',
			'method'  => 'GET|HEAD',
			'action'  => function (string $driveId) {
				$jpgPath = OrmaArchiveSheet::getDrivePdfCover($driveId);
				if ($jpgPath === null || !is_file($jpgPath)) {
					return new Response('PDF cover not available', 'text/plain', 404);
				}

				return new Response(
					(string)file_get_contents($jpgPath),
					'image/jpeg',
					200,
					[
						'Cache-Control' => 'public, max-age=2592000',
					]
				);
			},
		],
		[
			'pattern' => 'orma-pdf-cover-local/(:all)',
			'method'  => 'GET|HEAD',
			'action'  => function (string $path) {
				$path = preg_replace('/\.jpg$/i', '', $path) ?? $path;
				$lastSlash = strrpos($path, '/');
				if ($lastSlash === false) {
					return new Response('Not found', 'text/plain', 404);
				}

				$pageId = substr($path, 0, $lastSlash);
				$filename = rawurldecode(substr($path, $lastSlash + 1));
				$page = kirby()->page($pageId);
				$file = $page ? $page->file($filename) : null;

				if (!$file || strtolower($file->extension()) !== 'pdf') {
					return new Response('Not found', 'text/plain', 404);
				}

				$jpgPath = OrmaArchiveSheet::getLocalPdfCover($file->root());
				if ($jpgPath === null || !is_file($jpgPath)) {
					return new Response('PDF cover not available', 'text/plain', 404);
				}

				return new Response(
					(string)file_get_contents($jpgPath),
					'image/jpeg',
					200,
					[
						'Cache-Control' => 'public, max-age=2592000',
					]
				);
			},
		],
	],
	'api' => [
		'routes' => [
			[
				'pattern' => 'orma/sheet-check',
				'method'  => 'POST',
				'action'  => function () {
					$sheetUrl = trim((string)kirby()->request()->body()->get('sheet_url', ''));
					if ($sheetUrl === '') {
						return [
							'ok'    => false,
							'error' => 'Inserisci il link o l\'ID del Google Sheet.',
						];
					}
					$info = OrmaArchiveSheet::inspect($sheetUrl);
					// Limita il payload anteprima per il Panel
					$previewItems = array_map(static fn(array $item) => [
						'title'      => $item['title'],
						'students'   => $item['students'],
						'aa'         => $item['aa'],
						'anno'       => $item['anno'],
						'sezione'    => $item['sezione'],
						'corso'      => $item['corso'],
						'mediaCount'       => $item['mediaCount'],
						'attachmentsCount' => $item['attachmentsCount'] ?? 0,
						'slug'             => $item['slug'],
					], array_slice($info['items'] ?? [], 0, 12));

					return [
						'ok'                => (bool)$info['ok'],
						'error'             => $info['error'] ?? null,
						'sheetId'           => $info['sheetId'] ?? null,
						'rowCount'          => count($info['items'] ?? []),
						'headers'           => $info['headers'] ?? [],
						'mappedColumns'     => $info['mappedColumns'] ?? [],
						'filters'           => $info['filters'] ?? [],
						'items'             => $previewItems,
						'driveMediaWarning' => $info['driveMediaWarning'] ?? null,
						'checkedAt'         => $info['checkedAt'] ?? date('H:i:s'),
					];
				},
			],
		],
	],
	'pageMethods' => [
		'archiveAaOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'aa');
		},
		'archiveAnnoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'anno');
		},
		'archiveSezioneOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'sezione');
		},
		'archiveCorsoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this->site(), $this->parent()), 'corso');
		},
	],
	'siteMethods' => [
		'archiveAaOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'aa');
		},
		'archiveAnnoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'anno');
		},
		'archiveSezioneOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'sezione');
		},
		'archiveCorsoOptions' => function () use ($findArchiveGridBlock, $extractOptions): array {
			return $extractOptions($findArchiveGridBlock($this), 'corso');
		},
	],
]);
