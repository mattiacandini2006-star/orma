<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page->title()->esc() ?> — <?= $site->title()->esc() ?></title>
  <?= css('assets/css/index.css') ?>
  <?= js('assets/js/header-nav.js', ['defer' => true]) ?>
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
      $pdfAttachments[] = [
        'name'         => trim((string)($att['name'] ?? '')) ?: 'Allegato PDF',
        'preview_url'  => $previewUrl,
        'view_url'     => trim((string)($att['view_url'] ?? '')) ?: $previewUrl,
        'download_url' => trim((string)($att['download_url'] ?? '')) ?: $previewUrl,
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
              <p class="orma-project__students"><?= $page->students()->esc() ?></p>
            <?php endif ?>
          </div>
        </div>
      </section>

      <section class="orma-section orma-project__intro">
        <div class="orma-grid">
          <div class="orma-column orma-project__description-col" style="--span: 6">
            <?php if ($page->description()->isNotEmpty()): ?>
              <div class="orma-text orma-project__description">
                <?= $page->description()->kt() ?>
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

              <?php if (!empty($pdfAttachments)): ?>
                <div class="orma-project__filter-row">
                  <dt><?= count($pdfAttachments) === 1 ? 'Allegato' : 'Allegati' ?></dt>
                  <dd class="orma-project__attachments-inline">
                    <?php foreach ($pdfAttachments as $att): ?>
                      <button
                        type="button"
                        class="orma-project__attachment-link"
                        data-pdf-open
                        data-pdf-src="<?= esc($att['preview_url'], 'attr') ?>"
                        data-pdf-view="<?= esc($att['view_url'], 'attr') ?>"
                        data-pdf-download="<?= esc($att['download_url'], 'attr') ?>"
                        data-pdf-title="<?= esc($att['name'], 'attr') ?>"
                      ><?= esc($att['name']) ?></button>
                    <?php endforeach ?>
                  </dd>
                </div>
              <?php endif ?>
            </dl>
          </div>
        </div>
      </section>

      <?php if (!empty($pdfAttachments)): ?>
        <section class="orma-section orma-project__attachments" aria-label="Allegati PDF">
          <div class="orma-grid">
            <div class="orma-column" style="--span: 12">
              <div class="orma-project__attachment-list">
                <?php foreach ($pdfAttachments as $att): ?>
                  <button
                    type="button"
                    class="orma-project__attachment-card"
                    data-pdf-open
                    data-pdf-src="<?= esc($att['preview_url'], 'attr') ?>"
                    data-pdf-view="<?= esc($att['view_url'], 'attr') ?>"
                    data-pdf-download="<?= esc($att['download_url'], 'attr') ?>"
                    data-pdf-title="<?= esc($att['name'], 'attr') ?>"
                  >
                    <span class="orma-project__attachment-badge">PDF</span>
                    <span class="orma-project__attachment-name"><?= esc($att['name']) ?></span>
                    <span class="orma-project__attachment-action">Apri allegato</span>
                  </button>
                <?php endforeach ?>
              </div>
            </div>
          </div>
        </section>
      <?php endif ?>

      <?php if (!empty($sheetMedia)): ?>
        <section class="orma-section orma-project__media">
          <div class="orma-grid">
            <?php $renderedMedia = 0; ?>
            <?php foreach ($sheetMedia as $entry): ?>
              <?php if ($renderedMedia >= 10) break; ?>
              <?php $imgUrl = trim((string)($entry['url'] ?? '')); ?>
              <?php if ($imgUrl === '') continue; ?>
              <?php $renderedMedia++; ?>
              <div class="orma-column" style="--span: 6">
                <figure class="orma-project__figure">
                  <div class="orma-project__frame">
                    <img
                      class="orma-project__image"
                      src="<?= esc($imgUrl, 'attr') ?>"
                      alt="<?= esc((string)($entry['alt'] ?? $page->title()->value()), 'attr') ?>"
                      loading="lazy"
                      referrerpolicy="no-referrer"
                    >
                  </div>
                </figure>
              </div>
            <?php endforeach ?>
          </div>
        </section>
      <?php elseif ($mediaEntries->isNotEmpty()): ?>
        <section class="orma-section orma-project__media">
          <div class="orma-grid">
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
                      <video class="orma-project__video" controls playsinline preload="metadata">
                        <source src="<?= $file->url() ?>" type="<?= esc($file->mime(), 'attr') ?>">
                      </video>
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
          </div>
        </section>
      <?php elseif ($coverFile): ?>
        <section class="orma-section orma-project__media">
          <div class="orma-grid">
            <div class="orma-column" style="--span: 6">
              <figure class="orma-project__figure">
                <div class="orma-project__frame">
                  <img
                    class="orma-project__image"
                    src="<?= $coverFile->url() ?>"
                    alt="<?= $coverFile->alt()->or($page->title())->esc() ?>"
                  >
                </div>
              </figure>
            </div>
          </div>
        </section>
      <?php endif ?>
    </article>
  </main>

  <?php snippet('footer') ?>
</body>
</html>
