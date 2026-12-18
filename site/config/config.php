<?php

use Kirby\Http\Response;
use Kirby\Toolkit\F;
use Kirby\Toolkit\Str;
use Kirby\Uuid\Uuid;

$secretsFile = __DIR__ . '/secrets.php';
$secrets = is_file($secretsFile) ? (require $secretsFile) : [];

return [
  // Chiave segreta condivisa con Google Apps Script.
  // Per sicurezza, imposta il valore reale in site/config/secrets.php (ignorato da Git)
  // oppure nella variabile d'ambiente ORMA_GOOGLE_FORM_SECRET sul server.
  'orma.googleFormSecret' => $secrets['googleFormSecret']
    ?? getenv('ORMA_GOOGLE_FORM_SECRET')
    ?: 'CAMBIA_QUESTA_CHIAVE_SEGRETA',

  'routes' => [
    [
      'pattern' => 'archivio/raccolta-stampata',
      'method'  => 'GET',
      'action'  => function () {
        $kirby = kirby();
        $site = $kirby->site();
        $archivePage = $site->find('archivio');
        $rawSlugs = trim((string)get('progetti', ''));
        $slugs = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawSlugs)))));

        $selectedProjects = [];
        if ($archivePage && !empty($slugs)) {
          $children = $archivePage->children()->listed();
          foreach ($slugs as $slug) {
            if ($project = $children->findBy('slug', $slug)) {
              $selectedProjects[] = $project;
            }
          }
        }

        $rawTitle = trim((string)get('titolo', ''));
        $collectionTitle = $rawTitle !== '' ? mb_substr($rawTitle, 0, 120, 'UTF-8') : '';

        $html = snippet('print-collection', [
          'site'            => $site,
          'archivePage'     => $archivePage,
          'projects'        => $selectedProjects,
          'collectionTitle' => $collectionTitle,
        ], true);

        return new Response($html, 'text/html', 200);
      },
    ],
    [
      'pattern' => 'orma-import/progetto',
      'method'  => 'POST',
      'action'  => function () {
        $kirby = kirby();
        $expectedSecret = (string)$kirby->option('orma.googleFormSecret', '');

        if ($expectedSecret === '' || $expectedSecret === 'CAMBIA_QUESTA_CHIAVE_SEGRETA') {
          return Response::json([
            'ok'    => false,
            'error' => 'Chiave segreta non configurata sul server (site/config/secrets.php o ORMA_GOOGLE_FORM_SECRET).'
          ], 500);
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '', true);

        if (!is_array($payload)) {
          return Response::json([
            'ok'    => false,
            'error' => 'Payload JSON non valido.'
          ], 400);
        }

        $providedSecret = (string)(
          $kirby->request()->header('X-Orma-Token')
          ?? $payload['secret']
          ?? ''
        );

        if ($providedSecret === '' || !hash_equals($expectedSecret, $providedSecret)) {
          return Response::json([
            'ok'    => false,
            'error' => 'Non autorizzato.'
          ], 401);
        }

        $title       = trim((string)($payload['title'] ?? ''));
        $students    = trim((string)($payload['students'] ?? ''));
        $aa          = trim((string)($payload['aa'] ?? ''));
        $rawAnno     = mb_strtoupper(trim((string)($payload['anno'] ?? '')), 'UTF-8');
        $annoMap     = [
          '1'       => 'PRIMO',
          '1°'      => 'PRIMO',
          '1° ANNO' => 'PRIMO',
          '1 ANNO'  => 'PRIMO',
          'PRIMO'   => 'PRIMO',
          '2'       => 'SECONDO',
          '2°'      => 'SECONDO',
          '2° ANNO' => 'SECONDO',
          '2 ANNO'  => 'SECONDO',
          'SECONDO' => 'SECONDO',
          '3'       => 'TERZO',
          '3°'      => 'TERZO',
          '3° ANNO' => 'TERZO',
          '3 ANNO'  => 'TERZO',
          'TERZO'   => 'TERZO',
        ];
        $anno        = $annoMap[$rawAnno] ?? $rawAnno;
        $sezione     = mb_strtoupper(trim((string)($payload['sezione'] ?? '')), 'UTF-8');
        $corso       = trim((string)($payload['corso'] ?? ''));
        $description = trim((string)($payload['description'] ?? ''));

        if ($title === '' || $aa === '' || $anno === '' || $sezione === '' || $corso === '') {
          return Response::json([
            'ok'    => false,
            'error' => 'Campi obbligatori mancanti (title, aa, anno, sezione, corso).'
          ], 422);
        }

        $allowedMimes = [
          'image/jpeg'      => 'jpg',
          'image/png'       => 'png',
          'image/webp'      => 'webp',
          'image/gif'       => 'gif',
          'application/pdf' => 'pdf',
        ];
        $maxFileBytes = 25 * 1024 * 1024; // 25 MB per file

        $saveMediaToPage = function ($page, array $fileData, string $prefix) use ($allowedMimes, $maxFileBytes) {
          $b64 = (string)($fileData['base64'] ?? '');
          if ($b64 === '') {
            return null;
          }

          $binary = base64_decode($b64, true);
          if ($binary === false || strlen($binary) === 0) {
            throw new \RuntimeException('File base64 non valido.');
          }
          if (strlen($binary) > $maxFileBytes) {
            throw new \RuntimeException('File troppo pesante (max 25 MB).');
          }

          $mime = '';
          $info = @getimagesizefromstring($binary);
          if ($info !== false && !empty($info['mime'])) {
            $mime = $info['mime'];
          } elseif (str_starts_with(ltrim($binary), '%PDF-')) {
            $mime = 'application/pdf';
          } elseif (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
              $detected = finfo_buffer($finfo, $binary);
              if (is_string($detected)) {
                $mime = $detected;
              }
            }
          }

          if ($mime === '' || !isset($allowedMimes[$mime])) {
            throw new \RuntimeException('Formato file non supportato (ammessi JPG, PNG, WebP, GIF, PDF).');
          }

          $ext = $allowedMimes[$mime];
          $origName = (string)($fileData['filename'] ?? '');
          $baseName = F::safeName(pathinfo($origName, PATHINFO_FILENAME));
          if ($baseName === '') {
            $baseName = $prefix;
          }
          $filename = $prefix . '-' . $baseName . '.' . $ext;

          $tmpPath = tempnam(sys_get_temp_dir(), 'orma_file_');
          if ($tmpPath === false) {
            throw new \RuntimeException('Impossibile creare file temporaneo.');
          }

          try {
            file_put_contents($tmpPath, $binary);
            return $page->createFile([
              'source'   => $tmpPath,
              'filename' => $filename,
            ]);
          } finally {
            if (is_file($tmpPath)) {
              @unlink($tmpPath);
            }
          }
        };

        try {
          $result = $kirby->impersonate('kirby', function () use (
            $kirby,
            $title,
            $students,
            $aa,
            $anno,
            $sezione,
            $corso,
            $description,
            $payload,
            $saveMediaToPage
          ) {
            $archivePage = $kirby->site()->find('archivio');
            if (!$archivePage) {
              throw new \RuntimeException('Pagina Archivio non trovata.');
            }

            $baseSlug = Str::slug($title);
            if ($baseSlug === '') {
              $baseSlug = 'progetto';
            }

            $slug = $baseSlug;
            $suffix = 2;
            while ($archivePage->childrenAndDrafts()->findBy('slug', $slug)) {
              $slug = $baseSlug . '-' . $suffix;
              $suffix++;
            }

            $page = $archivePage->createChild([
              'slug'     => $slug,
              'template' => 'progetto',
              'content'  => [
                'title'    => $title,
                'students' => $students,
                'aa'       => $aa,
                'anno'     => $anno,
                'sezione'  => $sezione,
                'corso'    => $corso,
              ],
            ]);

            $coverFile = null;
            $seenHashes = [];
            $galleryFiles = [];
            $pdfFiles = [];

            if (!empty($payload['cover']) && is_array($payload['cover'])) {
              $savedCover = $saveMediaToPage($page, $payload['cover'], 'cover');
              if (!empty($payload['cover']['base64'])) {
                $seenHashes[md5((string)$payload['cover']['base64'])] = true;
              }
              if ($savedCover) {
                if (strtolower($savedCover->extension()) === 'pdf') {
                  $pdfFiles[] = $savedCover;
                } else {
                  $coverFile = $savedCover;
                }
              }
            }

            if (!empty($payload['gallery']) && is_array($payload['gallery'])) {
              foreach (array_values($payload['gallery']) as $imgData) {
                if (!is_array($imgData)) {
                  continue;
                }
                $hash = !empty($imgData['base64']) ? md5((string)$imgData['base64']) : null;
                if ($hash !== null && isset($seenHashes[$hash])) {
                  continue;
                }
                if ($hash !== null) {
                  $seenHashes[$hash] = true;
                }
                $saved = $saveMediaToPage($page, $imgData, 'galleria-' . (count($galleryFiles) + count($pdfFiles) + 1));
                if ($saved) {
                  if (strtolower($saved->extension()) === 'pdf') {
                    $pdfFiles[] = $saved;
                  } else {
                    $galleryFiles[] = $saved;
                  }
                }
              }
            }

            if (!empty($payload['attachments']) && is_array($payload['attachments'])) {
              foreach (array_values($payload['attachments']) as $attData) {
                if (!is_array($attData)) {
                  continue;
                }
                $hash = !empty($attData['base64']) ? md5((string)$attData['base64']) : null;
                if ($hash !== null && isset($seenHashes[$hash])) {
                  continue;
                }
                if ($hash !== null) {
                  $seenHashes[$hash] = true;
                }
                $saved = $saveMediaToPage($page, $attData, 'allegato-' . (count($pdfFiles) + 1));
                if ($saved) {
                  if (strtolower($saved->extension()) === 'pdf') {
                    $pdfFiles[] = $saved;
                  } else {
                    $galleryFiles[] = $saved;
                  }
                }
              }
            }

            if (!$coverFile && !empty($galleryFiles)) {
              $coverFile = $galleryFiles[0];
            }

            // Costruisce un layout di base leggibile subito quando si apre la scheda progetto
            $layoutRows = [];

            $metaParts = array_filter([
              $students !== '' ? $students : null,
              'A.A. ' . $aa,
              $anno . ' anno',
              'Sezione ' . $sezione,
              $corso,
            ]);
            $metaHtml = '<p>' . htmlspecialchars(implode(' — ', $metaParts), ENT_QUOTES, 'UTF-8') . '</p>';
            if ($description !== '') {
              $paragraphs = preg_split('/\R{2,}/', $description) ?: [];
              foreach ($paragraphs as $p) {
                $p = trim($p);
                if ($p !== '') {
                  $metaHtml .= '<p>' . nl2br(htmlspecialchars($p, ENT_QUOTES, 'UTF-8')) . '</p>';
                }
              }
            }

            $headerBlocks = [
              [
                'id'       => Uuid::generate(),
                'type'     => 'orma-heading',
                'isHidden' => false,
                'content'  => [
                  'text'  => $title,
                  'level' => 'h1',
                  'align' => 'left',
                ],
              ],
              [
                'id'       => Uuid::generate(),
                'type'     => 'orma-text',
                'isHidden' => false,
                'content'  => [
                  'text' => $metaHtml,
                ],
              ],
            ];

            $layoutRows[] = [
              'id'      => Uuid::generate(),
              'attrs'   => ['theme' => 'light'],
              'columns' => [
                [
                  'id'     => Uuid::generate(),
                  'width'  => '1/1',
                  'blocks' => $headerBlocks,
                ],
              ],
            ];

            if ($coverFile) {
              $layoutRows[] = [
                'id'      => Uuid::generate(),
                'attrs'   => ['theme' => 'light'],
                'columns' => [
                  [
                    'id'     => Uuid::generate(),
                    'width'  => '1/1',
                    'blocks' => [
                      [
                        'id'       => Uuid::generate(),
                        'type'     => 'orma-image',
                        'isHidden' => false,
                        'content'  => [
                          'image'   => [$coverFile->uuid()->toString()],
                          'alt'     => $title,
                          'caption' => '',
                          'ratio'   => '',
                        ],
                      ],
                    ],
                  ],
                ],
              ];
            }

            if (!empty($galleryFiles)) {
              $galleryUuids = array_map(fn($file) => $file->uuid()->toString(), $galleryFiles);
              $layoutRows[] = [
                'id'      => Uuid::generate(),
                'attrs'   => ['theme' => 'light'],
                'columns' => [
                  [
                    'id'     => Uuid::generate(),
                    'width'  => '1/1',
                    'blocks' => [
                      [
                        'id'       => Uuid::generate(),
                        'type'     => 'orma-gallery',
                        'isHidden' => false,
                        'content'  => [
                          'images'  => $galleryUuids,
                          'columns' => '2',
                          'caption' => '',
                        ],
                      ],
                    ],
                  ],
                ],
              ];
            }

            $updateData = [
              'layout' => $layoutRows,
            ];
            if ($coverFile) {
              $updateData['cover'] = [$coverFile->uuid()->toString()];
            }

            $page = $page->update($updateData);
            $page = $page->changeStatus('listed', 1);

            return [
              'slug' => $page->slug(),
              'url'  => $page->url(),
            ];
          });

          return Response::json([
            'ok'   => true,
            'slug' => $result['slug'],
            'url'  => $result['url'],
          ], 201);
        } catch (\Throwable $e) {
          return Response::json([
            'ok'    => false,
            'error' => $e->getMessage(),
          ], 500);
        }
      },
    ],
  ],
];
