<?php

use Kirby\Cms\Response;
use Kirby\Data\Yaml;
use Kirby\Toolkit\F;
use Kirby\Toolkit\Str;

return [
  'orma.importToken' => getenv('ORMA_IMPORT_TOKEN') ?: 'orma-archive-import-2026',

  'routes' => [
    [
      'pattern' => 'api/orma-import',
      'method'  => 'POST',
      'action'  => function () {
        $kirby = kirby();
        $expectedToken = (string)$kirby->option('orma.importToken', '');

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '', true);
        if (!is_array($payload)) {
          return Response::json(['status' => 'error', 'message' => 'Invalid JSON payload'], 400);
        }

        $providedToken = (string)($payload['token'] ?? $kirby->request()->header('X-Orma-Token') ?? '');
        if ($expectedToken === '' || !hash_equals($expectedToken, $providedToken)) {
          return Response::json(['status' => 'error', 'message' => 'Unauthorized'], 401);
        }

        $archive = $kirby->site()->find('archivio');
        if (!$archive) {
          return Response::json(['status' => 'error', 'message' => 'Archivio page not found'], 404);
        }

        $responseId = trim((string)($payload['response_id'] ?? ''));
        if ($responseId !== '') {
          $existing = $archive->childrenAndDrafts()->findBy('form_response_id', $responseId);
          if ($existing) {
            return Response::json([
              'status' => 'skipped',
              'message' => 'Response already imported',
              'slug' => $existing->slug(),
              'url' => $existing->url(),
            ], 200);
          }
        }

        $title = trim((string)($payload['title'] ?? ''));
        if ($title === '') {
          $title = 'Progetto senza titolo';
        }

        $students = trim((string)($payload['students'] ?? ''));
        $aa = trim((string)($payload['aa'] ?? ''));
        $anno = strtoupper(trim((string)($payload['anno'] ?? '')));
        $sezione = strtoupper(trim((string)($payload['sezione'] ?? '')));
        $corso = trim((string)($payload['corso'] ?? ''));
        $description = trim((string)($payload['description'] ?? ''));

        $extraRows = [];
        if (!empty($payload['extra']) && is_array($payload['extra'])) {
          foreach ($payload['extra'] as $row) {
            if (!is_array($row)) {
              continue;
            }
            $label = trim((string)($row['label'] ?? ''));
            $value = trim((string)($row['value'] ?? ''));
            if ($label !== '' || $value !== '') {
              $extraRows[] = [
                'label' => $label,
                'value' => $value,
              ];
            }
          }
        }

        $baseSlug = Str::slug($title) ?: 'progetto';
        $slug = $baseSlug;
        $counter = 2;
        while ($archive->childrenAndDrafts()->find($slug)) {
          $slug = $baseSlug . '-' . $counter;
          $counter++;
        }

        $savedFiles = [];

        $page = $kirby->impersonate('kirby', function () use (
          $archive,
          $slug,
          $title,
          $students,
          $aa,
          $anno,
          $sezione,
          $corso,
          $description,
          $extraRows,
          $responseId,
          $payload,
          &$savedFiles
        ) {
          $newPage = $archive->createChild([
            'slug'     => $slug,
            'template' => 'progetto',
            'content'  => [
              'title'            => $title,
              'students'         => $students,
              'aa'               => $aa,
              'anno'             => $anno,
              'sezione'          => $sezione,
              'corso'            => $corso,
              'description'      => $description,
              'extra'            => !empty($extraRows) ? Yaml::encode($extraRows) : '',
              'form_response_id' => $responseId,
            ],
          ]);

          $newPage = $newPage->changeStatus('listed');

          $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
          $images = is_array($payload['images'] ?? null) ? $payload['images'] : [];
          $imgIndex = 1;

          foreach ($images as $img) {
            if (!is_array($img) || empty($img['data'])) {
              continue;
            }

            $binary = base64_decode((string)$img['data'], true);
            if ($binary === false || strlen($binary) === 0) {
              continue;
            }

            $rawName = (string)($img['filename'] ?? ('immagine-' . $imgIndex . '.jpg'));
            $ext = strtolower(pathinfo($rawName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExts, true)) {
              $mime = strtolower((string)($img['mime'] ?? ''));
              $extMap = [
                'image/jpeg'    => 'jpg',
                'image/png'     => 'png',
                'image/webp'    => 'webp',
                'image/gif'     => 'gif',
                'image/svg+xml' => 'svg',
              ];
              $ext = $extMap[$mime] ?? 'jpg';
            }

            $safeBase = Str::slug(pathinfo($rawName, PATHINFO_FILENAME)) ?: ('immagine-' . $imgIndex);
            $filename = $safeBase . '.' . $ext;
            $targetPath = $newPage->root() . '/' . $filename;
            $fileSuffix = 2;
            while (F::exists($targetPath)) {
              $filename = $safeBase . '-' . $fileSuffix . '.' . $ext;
              $targetPath = $newPage->root() . '/' . $filename;
              $fileSuffix++;
            }

            F::write($targetPath, $binary);
            $savedFiles[] = $filename;
            $imgIndex++;
          }

          if (!empty($savedFiles)) {
            $newPage = $newPage->update([
              'cover' => Yaml::encode([$savedFiles[0]]),
            ]);
          }

          return $newPage;
        });

        return Response::json([
          'status' => 'ok',
          'slug'   => $page->slug(),
          'url'    => $page->url(),
          'images' => $savedFiles,
        ], 201);
      }
    ]
  ]
];
