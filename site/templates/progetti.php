<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page->title()->esc() ?> — <?= $site->title()->esc() ?></title>
  <?= css('assets/css/index.css') ?>
  <?= js('assets/js/header-nav.js', ['defer' => true]) ?>
  <?= js('assets/js/video-player.js', ['defer' => true]) ?>
  <?= js('assets/js/pdf-viewer.js', ['defer' => true]) ?>
</head>
<body>
  <?php snippet('header') ?>
  <?php if ($site->navigatorEnabled()->isEmpty() || $site->navigatorEnabled()->toBool()): ?>
    <?php snippet('breadcrumb') ?>
  <?php endif ?>

  <?php
    $archivePage = $page->parent() ?? $site->find('archivio');
    $archiveUrl = $archivePage ? $archivePage->url() : url('archivio');

    $aaValues = array_values(array_filter(array_map('trim', $page->aa()->split(','))));
    $annoValues = array_values(array_filter(array_map('trim', $page->anno()->split(','))));
    $sezioneValues = array_values(array_filter(array_map('trim', $page->sezione()->split(','))));
    $corsoValues = array_values(array_filter(array_map('trim', $page->corso()->split(','))));
    $contactRaw = (string)$page->contact()->value();
    $contactLines = $contactRaw !== ''
      ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $contactRaw) ?: [])))
      : [];

    $mediaEntries = $page->media_items()->toStructure();
    $coverFile = $page->cover()->toFile();
    $sheetMediaRaw = trim((string)$page->content()->get('sheet_media')->value());
    $sheetMedia = $sheetMediaRaw !== '' ? (json_decode($sheetMediaRaw, true) ?: []) : [];
    $sheetAttachmentsRaw = trim((string)$page->content()->get('sheet_attachments')->value());
    $sheetAttachments = $sheetAttachmentsRaw !== '' ? (json_decode($sheetAttachmentsRaw, true) ?: []) : [];

    // Unifica allegati PDF provenienti dal Google Sheet e file PDF locali Kirby
    $pdfAttachments = [];
    $seenPdfUrls = [];

    foreach ($sheetAttachments as $att) {
      if (!is_array($att)) {
        continue;
      }
      $previewUrl = trim((string)($att['preview_url'] ?? ''));
      if ($previewUrl === '' || isset($seenPdfUrls[$previewUrl])) {
        continue;
      }
      $seenPdfUrls[$previewUrl] = true;
      $driveId = trim((string)($att['drive_id'] ?? ''));
      $coverUrl = '';
      $pdfStreamUrl = '';
      if ($driveId !== '') {
        $coverUrl = url('orma-pdf-cover/' . rawurlencode($driveId) . '.jpg');
        $pdfStreamUrl = url('orma-drive-pdf/' . rawurlencode($driveId) . '.pdf');
      } else {
        $coverUrl = trim((string)($att['url'] ?? $att['thumb'] ?? ''));
        $pdfStreamUrl = trim((string)($att['download_url'] ?? '')) ?: $previewUrl;
      }
      $pdfAttachments[] = [
        'name'         => trim((string)($att['name'] ?? '')) ?: 'Allegato PDF',
        'preview_url'  => $previewUrl,
        'view_url'     => trim((string)($att['view_url'] ?? '')) ?: $previewUrl,
        'download_url' => trim((string)($att['download_url'] ?? '')) ?: $previewUrl,
        'cover_url'    => $coverUrl,
        'pdf_url'      => $pdfStreamUrl,
      ];
    }

    foreach ($page->files()->filterBy('extension', 'pdf') as $pdfFile) {
      $url = $pdfFile->url();
      if (isset($seenPdfUrls[$url])) {
        continue;
      }
      $seenPdfUrls[$url] = true;
      $pdfAttachments[] = [
        'name'         => $pdfFile->filename(),
        'preview_url'  => $url,
        'view_url'     => $url,
        'download_url' => $url,
        'cover_url'    => url('orma-pdf-cover-local/' . $page->id() . '/' . rawurlencode($pdfFile->filename()) . '.jpg'),
        'pdf_url'      => $url,
      ];
    }
  ?>

  <main class="site-main" data-page="<?= esc($page->uid(), 'attr') ?>" data-page-title="<?= esc($page->title()->value(), 'attr') ?>">
    <article class="orma-project">
      <section class="orma-section orma-project__opening">
        <div class="orma-page-opening">
          <div class="orma-project__opening-group">
            <h1 class="orma-page-opening__title"><?= $page->title()->esc() ?></h1>
            <?php if ($page->students()->isNotEmpty()): ?>
              <?php
                $studentsDisplay = class_exists('OrmaArchiveSheet')
                  ? OrmaArchiveSheet::normalizeStudents((string)$page->students()->value())
                  : (string)$page->students()->value();
              ?>
              <p class="orma-project__students"><?= esc($studentsDisplay) ?></p>
            <?php endif ?>
          </div>
        </div>
      </section>

      <section class="orma-section orma-project__intro">
        <div class="orma-grid">
          <div class="orma-column orma-project__description-col" style="--span: 6">
            <?php if ($page->description()->isNotEmpty()): ?>
              <?php
                $descriptionClean = str_replace(["\r\n", "\r"], "\n", trim((string)$page->description()->value()));
                $descriptionClean = preg_replace('/([\p{L}])-[ \t]*\n[ \t]*([\p{L}])/u', '$1$2', $descriptionClean) ?? $descriptionClean;
                $descriptionClean = preg_replace('/[ \t]*(?<!\n)\n(?!\n)[ \t]*/u', ' ', $descriptionClean) ?? $descriptionClean;
                $descriptionClean = preg_replace('/[ \t]{2,}/u', ' ', $descriptionClean) ?? $descriptionClean;
              ?>
              <div class="orma-text orma-project__description">
                <?= kirbytext($descriptionClean) ?>
              </div>
            <?php endif ?>
          </div>

          <div class="orma-column orma-project__filters-col" style="--span: 6">
            <dl class="orma-project__filters">
              <div class="orma-project__filter-row">
                <dt>A.A.</dt>
                <dd>
                  <?php if (!empty($aaValues)): ?>
                    <?php foreach ($aaValues as $i => $val): ?>
                      <?php if ($i > 0): ?>, <?php endif ?><a class="orma-project__filter-link" href="<?= esc($archiveUrl . '?' . http_build_query(['aa' => $val]), 'attr') ?>"><?= esc($val) ?></a>
                    <?php endforeach ?>
                  <?php else: ?>
                    /
                  <?php endif ?>
                </dd>
              </div>

              <div class="orma-project__filter-row">
                <dt>ANNO</dt>
                <dd class="orma-project__filter-value--upper">
                  <?php if (!empty($annoValues)): ?>
                    <?php foreach ($annoValues as $i => $val): ?>
                      <?php if ($i > 0): ?>, <?php endif ?><a class="orma-project__filter-link" href="<?= esc($archiveUrl . '?' . http_build_query(['anno' => $val]), 'attr') ?>"><?= esc($val) ?></a>
                    <?php endforeach ?>
                  <?php else: ?>
                    /
                  <?php endif ?>
                </dd>
              </div>

              <div class="orma-project__filter-row">
                <dt>SEZIONE</dt>
                <dd class="orma-project__filter-value--upper">
                  <?php if (!empty($sezioneValues)): ?>
                    <?php foreach ($sezioneValues as $i => $val): ?>
                      <?php if ($i > 0): ?>, <?php endif ?><a class="orma-project__filter-link" href="<?= esc($archiveUrl . '?' . http_build_query(['sezione' => $val]), 'attr') ?>"><?= esc($val) ?></a>
                    <?php endforeach ?>
                  <?php else: ?>
                    /
                  <?php endif ?>
                </dd>
              </div>

              <div class="orma-project__filter-row">
                <dt>CORSO</dt>
                <dd>
                  <?php if (!empty($corsoValues)): ?>
                    <?php foreach ($corsoValues as $i => $val): ?>
                      <?php if ($i > 0): ?><br><?php endif ?><a class="orma-project__filter-link" href="<?= esc($archiveUrl . '?' . http_build_query(['corso' => $val]), 'attr') ?>"><?= esc($val) ?></a>
                    <?php endforeach ?>
                  <?php else: ?>
                    /
                  <?php endif ?>
                </dd>
              </div>

              <div class="orma-project__filter-row">
                <dt>Contatti</dt>
                <dd>
                  <?php if (!empty($contactLines)): ?>
                    <?php foreach ($contactLines as $i => $line): ?>
                      <?php if ($i > 0): ?><br><?php endif ?><?= esc($line) ?>
                    <?php endforeach ?>
                  <?php else: ?>
                    /
                  <?php endif ?>
                </dd>
              </div>
            </dl>
          </div>
        </div>
      </section>

      <?php
        $hasRegularMedia = !empty($sheetMedia) || $mediaEntries->isNotEmpty() || (bool)$coverFile;
        $hasAnyMedia = $hasRegularMedia || !empty($pdfAttachments);
      ?>

      <?php if ($hasAnyMedia): ?>
        <section class="orma-section orma-project__media">
          <div class="orma-grid">
            <?php if (!empty($sheetMedia)): ?>
              <?php $renderedMedia = 0; ?>
              <?php foreach ($sheetMedia as $entry): ?>
                <?php if ($renderedMedia >= 10) break; ?>
                <?php
                  $imgUrl = trim((string)($entry['url'] ?? ''));
                  $entryType = strtolower(trim((string)($entry['type'] ?? 'image')));
                  $entryName = trim((string)($entry['name'] ?? ''));
                  $driveId = trim((string)($entry['drive_id'] ?? ''));
                  $videoUrl = trim((string)($entry['video_url'] ?? ''));
                  $isVideo = $entryType === 'video'
                    || preg_match('/\.(mp4|webm|mov|m4v)$/i', $entryName)
                    || preg_match('/\.(mp4|webm|mov|m4v)(\?.*)?$/i', $imgUrl);

                  if ($isVideo && $videoUrl === '') {
                    if ($driveId !== '') {
                      $videoUrl = url('orma-drive-video/' . rawurlencode($driveId) . '.mp4');
                    } elseif (preg_match('/\.(mp4|webm|mov|m4v)(\?.*)?$/i', $imgUrl)) {
                      $videoUrl = $imgUrl;
                    }
                  }

                  if (!$isVideo && $imgUrl === '') continue;
                  if ($isVideo && $videoUrl === '' && $imgUrl === '') continue;
                  $renderedMedia++;
                ?>
                <div class="orma-column" style="--span: 6">
                  <figure class="orma-project__figure">
                    <div class="orma-project__frame">
                      <?php if ($isVideo && $videoUrl !== ''): ?>
                        <?php snippet('video-player', [
                          'src'      => $videoUrl,
                          'mime'     => (string)($entry['mime'] ?? 'video/mp4') ?: 'video/mp4',
                          'poster'   => $imgUrl,
                          'filename' => $entryName,
                        ]) ?>
                      <?php else: ?>
                        <img
                          class="orma-project__image"
                          src="<?= esc($imgUrl, 'attr') ?>"
                          alt="<?= esc((string)($entry['alt'] ?? $page->title()->value()), 'attr') ?>"
                          loading="lazy"
                          referrerpolicy="no-referrer"
                        >
                      <?php endif ?>
                    </div>
                  </figure>
                </div>
              <?php endforeach ?>
            <?php elseif ($mediaEntries->isNotEmpty()): ?>
              <?php $renderedMedia = 0; ?>
              <?php foreach ($mediaEntries as $entry): ?>
                <?php if ($renderedMedia >= 10) break; ?>
                <?php $file = $entry->file()->toFile(); ?>
                <?php if (!$file || strtolower($file->extension()) === 'pdf') continue; ?>
                <?php $renderedMedia++; ?>
                <div class="orma-column" style="--span: 6">
                  <figure class="orma-project__figure">
                    <div class="orma-project__frame">
                      <?php if ($file->type() === 'video'): ?>
                        <?php snippet('video-player', [
                          'src'  => $file->url(),
                          'mime' => $file->mime(),
                        ]) ?>
                      <?php else: ?>
                        <img
                          class="orma-project__image"
                          src="<?= $file->url() ?>"
                          alt="<?= $entry->alt()->or($entry->caption())->or($file->alt())->or($page->title())->esc() ?>"
                          loading="lazy"
                        >
                      <?php endif ?>
                    </div>
                  </figure>
                </div>
              <?php endforeach ?>
            <?php elseif ($coverFile): ?>
              <div class="orma-column" style="--span: 6">
                <figure class="orma-project__figure">
                  <div class="orma-project__frame">
                    <?php if ($coverFile->type() === 'video'): ?>
                      <?php snippet('video-player', [
                        'src'  => $coverFile->url(),
                        'mime' => $coverFile->mime(),
                      ]) ?>
                    <?php else: ?>
                      <img
                        class="orma-project__image"
                        src="<?= $coverFile->url() ?>"
                        alt="<?= $coverFile->alt()->or($page->title())->esc() ?>"
                      >
                    <?php endif ?>
                  </div>
                </figure>
              </div>
            <?php endif ?>

            <?php foreach ($pdfAttachments as $att): ?>
              <div class="orma-column" style="--span: 6">
                <figure class="orma-project__figure orma-project__figure--pdf">
                  <div
                    class="orma-project__frame orma-pdf-viewer"
                    data-orma-pdf-viewer
                    data-pdf-url="<?= esc((string)($att['pdf_url'] ?? ''), 'attr') ?>"
                  >
                    <div class="orma-pdf-viewer__stage">
                      <div class="orma-pdf-viewer__media">
                        <?php if (!empty($att['cover_url'])): ?>
                          <img
                            class="orma-pdf-viewer__cover"
                            src="<?= esc($att['cover_url'], 'attr') ?>"
                            alt="<?= esc($att['name'], 'attr') ?>"
                            loading="lazy"
                            referrerpolicy="no-referrer"
                          >
                        <?php else: ?>
                          <span class="orma-project__pdf-fallback">
                            <span class="orma-project__pdf-fallback-badge">PDF</span>
                            <span class="orma-project__pdf-fallback-name"><?= esc($att['name']) ?></span>
                          </span>
                        <?php endif ?>
                        <canvas class="orma-pdf-viewer__canvas" hidden></canvas>
                      </div>
                      <a
                        class="orma-pdf-viewer__open-cta"
                        href="<?= esc($att['view_url'], 'attr') ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="<?= esc('Apri PDF: ' . $att['name'], 'attr') ?>"
                        title="<?= esc($att['name'], 'attr') ?>"
                      >APRI</a>
                      <button
                        type="button"
                        class="orma-pdf-viewer__arrow orma-pdf-viewer__arrow--prev is-hidden"
                        data-pdf-prev
                        aria-label="Pagina precedente"
                        aria-hidden="true"
                        tabindex="-1"
                        disabled
                      >&lt;</button>
                      <button
                        type="button"
                        class="orma-pdf-viewer__arrow orma-pdf-viewer__arrow--next is-hidden"
                        data-pdf-next
                        aria-label="Pagina successiva"
                        aria-hidden="true"
                        tabindex="-1"
                        disabled
                      >&gt;</button>
                    </div>
                  </div>
                </figure>
              </div>
            <?php endforeach ?>
          </div>
        </section>
      <?php endif ?>
    </article>
  </main>

  <?php snippet('footer') ?>
</body>
</html>
