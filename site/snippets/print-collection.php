<?php
  $projects = $projects ?? [];
  $projectCount = count($projects);
  $archiveUrl = $archivePage ? $archivePage->url() : url('archivio');
  $dateLabel = date('d.m.Y');
  $customTitle = trim((string)($collectionTitle ?? ''));
  $displayTitle = $customTitle !== '' ? $customTitle : 'Raccolta Stampata';
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($displayTitle) ?> — <?= $site->title()->esc() ?></title>
  <style>
    @font-face {
      font-family: 'ABC Monument Grotesk';
      src: url('<?= url('assets/fonts/ABCMonumentGroteskWidthsVariableTrial.ttf') ?>') format('truetype');
      font-weight: 200 1000;
      font-style: normal;
      font-display: swap;
    }

    @font-face {
      font-family: 'ABC Maxi Round';
      src: url('<?= url('assets/fonts/ABCMaxiRoundTrial-Regular.otf') ?>') format('opentype');
      font-weight: 400;
      font-style: normal;
      font-display: swap;
    }

    :root {
      --color-black: #333333;
      --color-white: #ffffff;
      --font-body: 'ABC Monument Grotesk', -apple-system, BlinkMacSystemFont, sans-serif;
      --font-display: 'ABC Maxi Round', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
    }

    html,
    body {
      margin: 0;
      padding: 0;
      background-color: #e6e6e6;
      color: var(--color-black);
      font-family: var(--font-body);
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      print-color-adjust: exact;
      -webkit-print-color-adjust: exact;
    }

    /* Screen preview toolbar */
    .orma-print-bar {
      position: sticky;
      top: 0;
      z-index: 100;
      height: 64px;
      padding: 0 40px;
      background-color: var(--color-black);
      color: var(--color-white);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
    }

    .orma-print-bar__info {
      font-size: 13px;
      line-height: 1;
      text-transform: uppercase;
      letter-spacing: 0.02em;
      white-space: nowrap;
    }

    .orma-print-bar__actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .orma-print-bar__btn {
      appearance: none;
      border: 0;
      margin: 0;
      height: 36px;
      padding: 0 18px;
      background-color: var(--color-white);
      color: var(--color-black);
      font-family: var(--font-body);
      font-weight: 400;
      font-variation-settings: 'wght' 400;
      font-size: 13px;
      line-height: 1;
      text-transform: uppercase;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.25s ease, color 0.25s ease, font-weight 0.25s ease;
    }

    .orma-print-bar__btn:hover,
    .orma-print-bar__btn:focus-visible {
      background-color: #3D4DF3;
      color: var(--color-white);
      font-weight: 700;
      font-variation-settings: 'wght' 700;
      outline: none;
    }

    .orma-print-bar__btn--ghost {
      background-color: transparent;
      color: var(--color-white);
      border: 1px solid rgba(255, 255, 255, 0.4);
    }

    .orma-print-bar__btn--ghost:hover,
    .orma-print-bar__btn--ghost:focus-visible {
      background-color: var(--color-white);
      color: var(--color-black);
      border-color: var(--color-white);
    }

    .orma-print-doc {
      padding: 28px 20px 56px;
    }

    .orma-print-sheet {
      width: 210mm;
      min-height: 297mm;
      margin: 0 auto 28px;
      background-color: var(--color-white);
      color: var(--color-black);
      box-shadow: 0 14px 40px rgba(0, 0, 0, 0.14);
      position: relative;
      overflow: hidden;
    }

    /* Cover Sheet */
    .orma-print-cover {
      background-color: var(--color-black);
      color: var(--color-white);
      padding: 16mm;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      height: 297mm;
    }

    .orma-print-cover__top {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12mm;
    }

    .orma-print-cover__logo {
      height: 11mm;
      display: inline-flex;
      align-items: center;
      color: var(--color-white);
      font-family: var(--font-display);
      font-size: 20pt;
      line-height: 1;
    }

    .orma-print-cover__logo svg,
    .orma-print-cover__logo img {
      height: 100%;
      width: auto;
      display: block;
    }

    .orma-print-cover__meta {
      font-size: 9pt;
      line-height: 1.3;
      text-transform: uppercase;
      text-align: right;
    }

    .orma-print-cover__hero {
      margin: auto 0;
      padding: 16mm 0 12mm;
    }

    .orma-print-cover__title {
      margin: 0;
      font-family: var(--font-display);
      font-weight: 400;
      font-size: 52pt;
      line-height: 0.94;
      text-transform: uppercase;
      letter-spacing: -0.01em;
    }

    .orma-print-cover__subtitle {
      margin: 8mm 0 0;
      font-size: 11pt;
      line-height: 1.3;
      text-transform: uppercase;
      opacity: 0.85;
    }

    .orma-print-cover__index {
      border-top: 1px solid rgba(255, 255, 255, 0.45);
      padding-top: 6mm;
    }

    .orma-print-cover__index-label {
      margin: 0 0 4mm;
      font-size: 8.5pt;
      line-height: 1;
      text-transform: uppercase;
      opacity: 0.7;
    }

    .orma-print-cover__toc {
      list-style: none;
      margin: 0;
      padding: 0;
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      column-gap: 8mm;
      row-gap: 2.5mm;
    }

    .orma-print-cover__toc-item {
      display: grid;
      grid-template-columns: 7mm minmax(0, 1fr);
      column-gap: 2.5mm;
      align-items: baseline;
      font-size: 8.5pt;
      line-height: 1.3;
    }

    .orma-print-cover__toc-num {
      opacity: 0.65;
      font-variant-numeric: tabular-nums;
    }

    .orma-print-cover__toc-title {
      text-transform: uppercase;
      font-weight: 500;
      font-variation-settings: 'wght' 500;
    }

    .orma-print-cover__toc-students {
      display: block;
      font-size: 7.5pt;
      opacity: 0.72;
      text-transform: none;
    }

    /* Project Sheet */
    .orma-print-project {
      padding: 15mm 16mm 18mm;
    }

    .orma-print-running {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding-bottom: 3.5mm;
      margin-bottom: 10mm;
      border-bottom: 1px solid var(--color-black);
      font-size: 8pt;
      line-height: 1;
      text-transform: uppercase;
      font-variant-numeric: tabular-nums;
    }

    .orma-print-project__head {
      margin-bottom: 9mm;
    }

    .orma-print-project__title {
      margin: 0;
      font-family: var(--font-display);
      font-weight: 400;
      font-size: 28pt;
      line-height: 0.98;
      text-transform: uppercase;
      word-break: break-word;
    }

    .orma-print-project__students {
      margin: 3.5mm 0 0;
      font-size: 11pt;
      line-height: 1.25;
      text-transform: uppercase;
    }

    .orma-print-project__intro {
      display: grid;
      grid-template-columns: repeat(12, minmax(0, 1fr));
      column-gap: 6mm;
      align-items: start;
      padding-bottom: 8mm;
      margin-bottom: 8mm;
      border-bottom: 1px solid var(--color-black);
    }

    .orma-print-project__desc {
      grid-column: span 7;
      font-size: 9.2pt;
      line-height: 1.48;
    }

    .orma-print-project__desc p {
      margin: 0 0 3mm;
    }

    .orma-print-project__desc p:last-child {
      margin-bottom: 0;
    }

    .orma-print-project__meta {
      grid-column: span 5;
      margin: 0;
      display: grid;
      grid-template-columns: max-content minmax(0, 1fr);
      column-gap: 5mm;
      row-gap: 1.8mm;
      font-size: 8.5pt;
      line-height: 1.35;
    }

    .orma-print-project__meta dt {
      margin: 0;
      text-transform: uppercase;
      opacity: 0.65;
    }

    .orma-print-project__meta dd {
      margin: 0;
    }

    .orma-print-project__meta-upper {
      text-transform: uppercase;
    }

    .orma-print-project__media {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 6mm;
      align-items: start;
    }

    .orma-print-project__media--single {
      grid-template-columns: minmax(0, 1fr);
    }

    .orma-print-figure {
      margin: 0;
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .orma-print-figure__frame {
      width: 100%;
      aspect-ratio: 4 / 3;
      display: flex;
      align-items: center;
      justify-content: center;
      background-color: var(--color-white);
      overflow: hidden;
    }

    .orma-print-figure--pdf .orma-print-figure__frame {
      padding: 2mm;
    }

    .orma-print-figure__img {
      max-width: 100%;
      max-height: 100%;
      width: auto;
      height: auto;
      display: block;
      object-fit: contain;
    }

    .orma-print-figure--pdf .orma-print-figure__img {
      border: 1px solid var(--color-black);
    }

    .orma-print-figure__tag {
      margin-top: 1.5mm;
      font-size: 7.5pt;
      line-height: 1.2;
      text-transform: uppercase;
      opacity: 0.65;
    }

    .orma-print-empty {
      width: min(560px, calc(100% - 40px));
      margin: 80px auto;
      padding: 40px;
      background: var(--color-white);
      border: 1px solid var(--color-black);
      text-align: center;
    }

    .orma-print-empty h1 {
      margin: 0 0 12px;
      font-family: var(--font-display);
      font-size: 28px;
      font-weight: 400;
      text-transform: uppercase;
    }

    .orma-print-empty p {
      margin: 0 0 24px;
      font-size: 15px;
      line-height: 1.45;
    }

    .orma-print-empty a {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      height: 40px;
      padding: 0 24px;
      background: var(--color-black);
      color: var(--color-white);
      font-size: 14px;
      text-transform: uppercase;
      text-decoration: none;
    }

    @page {
      size: A4 portrait;
      margin: 0;
    }

    @media print {
      html,
      body {
        background-color: var(--color-white);
      }

      .orma-print-bar {
        display: none !important;
      }

      .orma-print-doc {
        padding: 0;
      }

      .orma-print-sheet {
        width: 210mm;
        min-height: 297mm;
        margin: 0;
        box-shadow: none;
        overflow: visible;
        break-after: page;
        page-break-after: always;
      }

      .orma-print-sheet:last-child {
        break-after: auto;
        page-break-after: auto;
      }

      .orma-print-cover {
        height: 297mm;
        overflow: hidden;
      }
    }
  </style>
</head>
<body>
  <header class="orma-print-bar">
    <div class="orma-print-bar__info">
      ORMA — <?= esc(mb_strtoupper($displayTitle, 'UTF-8')) ?> (<?= $projectCount ?> <?= $projectCount === 1 ? 'PROGETTO' : 'PROGETTI' ?>)
    </div>
    <div class="orma-print-bar__actions">
      <?php if ($projectCount > 0): ?>
        <button type="button" class="orma-print-bar__btn" id="orma-print-trigger">STAMPA / SALVA PDF</button>
      <?php endif ?>
      <button type="button" class="orma-print-bar__btn orma-print-bar__btn--ghost" id="orma-print-close">CHIUDI</button>
    </div>
  </header>

  <?php if ($projectCount === 0): ?>
    <div class="orma-print-empty">
      <h1>Nessun progetto selezionato</h1>
      <p>Torna all'archivio, attiva "Raccolta stampata" e seleziona uno o più progetti per generare il PDF.</p>
      <a href="<?= esc($archiveUrl, 'attr') ?>">TORNA ALL'ARCHIVIO</a>
    </div>
  <?php else: ?>
    <main class="orma-print-doc">
      <section class="orma-print-sheet orma-print-cover">
        <div class="orma-print-cover__top">
          <div class="orma-print-cover__logo">
            <?php if ($logo = $site->logo()->toFile()): ?>
              <?php if (strtolower($logo->extension()) === 'svg'): ?>
                <?php
                  $svg = $logo->read();
                  $svg = preg_replace('/fill="(white|#fff|#ffffff)"/i', 'fill="currentColor"', $svg);
                  echo $svg;
                ?>
              <?php else: ?>
                <img src="<?= $logo->url() ?>" alt="<?= $site->title()->esc() ?>">
              <?php endif ?>
            <?php else: ?>
              ORMA
            <?php endif ?>
          </div>
          <div class="orma-print-cover__meta">
            ARCHIVIO DIGITALE<br>
            <?= esc($dateLabel) ?>
          </div>
        </div>

        <div class="orma-print-cover__hero">
          <h1 class="orma-print-cover__title"><?= $customTitle !== '' ? esc($customTitle) : 'RACCOLTA<br>STAMPATA' ?></h1>
          <p class="orma-print-cover__subtitle">
            <?= $projectCount ?> <?= $projectCount === 1 ? 'PROGETTO SELEZIONATO' : 'PROGETTI SELEZIONATI' ?>
          </p>
        </div>

        <div class="orma-print-cover__index">
          <p class="orma-print-cover__index-label">INDICE</p>
          <ol class="orma-print-cover__toc">
            <?php foreach ($projects as $i => $proj): ?>
              <?php
                $projStudents = $proj->students()->isNotEmpty()
                  ? (class_exists('OrmaArchiveSheet')
                    ? OrmaArchiveSheet::normalizeStudents((string)$proj->students()->value())
                    : (string)$proj->students()->value())
                  : '';
              ?>
              <li class="orma-print-cover__toc-item">
                <span class="orma-print-cover__toc-num"><?= sprintf('%02d', $i + 1) ?></span>
                <span>
                  <span class="orma-print-cover__toc-title"><?= $proj->title()->esc() ?></span>
                  <?php if ($projStudents !== ''): ?>
                    <span class="orma-print-cover__toc-students"><?= esc($projStudents) ?></span>
                  <?php endif ?>
                </span>
              </li>
            <?php endforeach ?>
          </ol>
        </div>
      </section>

      <?php foreach ($projects as $index => $proj): ?>
        <?php
          $aaValues = array_values(array_filter(array_map('trim', $proj->aa()->split(','))));
          $annoValues = array_values(array_filter(array_map('trim', $proj->anno()->split(','))));
          $sezioneValues = array_values(array_filter(array_map('trim', $proj->sezione()->split(','))));
          $corsoValues = array_values(array_filter(array_map('trim', $proj->corso()->split(','))));
          $contactRaw = (string)$proj->contact()->value();
          $contactLines = $contactRaw !== ''
            ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $contactRaw) ?: [])))
            : [];

          $studentsDisplay = $proj->students()->isNotEmpty()
            ? (class_exists('OrmaArchiveSheet')
              ? OrmaArchiveSheet::normalizeStudents((string)$proj->students()->value())
              : (string)$proj->students()->value())
            : '';

          $descriptionClean = '';
          if ($proj->description()->isNotEmpty()) {
            $descriptionClean = str_replace(["\r\n", "\r"], "\n", trim((string)$proj->description()->value()));
            $descriptionClean = preg_replace('/([\p{L}])-[ \t]*\n[ \t]*([\p{L}])/u', '$1$2', $descriptionClean) ?? $descriptionClean;
            $descriptionClean = preg_replace('/[ \t]*(?<!\n)\n(?!\n)[ \t]*/u', ' ', $descriptionClean) ?? $descriptionClean;
            $descriptionClean = preg_replace('/[ \t]{2,}/u', ' ', $descriptionClean) ?? $descriptionClean;
          }

          $printMedia = [];
          $sheetMediaRaw = trim((string)$proj->content()->get('sheet_media')->value());
          $sheetMedia = $sheetMediaRaw !== '' ? (json_decode($sheetMediaRaw, true) ?: []) : [];
          $sheetAttachmentsRaw = trim((string)$proj->content()->get('sheet_attachments')->value());
          $sheetAttachments = $sheetAttachmentsRaw !== '' ? (json_decode($sheetAttachmentsRaw, true) ?: []) : [];
          $mediaEntries = $proj->media_items()->toStructure();
          $coverFile = $proj->cover()->toFile();

          if (!empty($sheetMedia)) {
            foreach ($sheetMedia as $entry) {
              if (count($printMedia) >= 8) break;
              $imgUrl = trim((string)($entry['url'] ?? ''));
              if ($imgUrl === '') continue;
              $entryType = strtolower(trim((string)($entry['type'] ?? 'image')));
              $entryName = trim((string)($entry['name'] ?? ''));
              $isVideo = $entryType === 'video' || preg_match('/\.(mp4|webm|mov|m4v)$/i', $entryName);
              $printMedia[] = [
                'src'  => $imgUrl,
                'alt'  => (string)($entry['alt'] ?? $proj->title()->value()),
                'kind' => $isVideo ? 'video' : 'image',
              ];
            }
          } elseif ($mediaEntries->isNotEmpty()) {
            foreach ($mediaEntries as $entry) {
              if (count($printMedia) >= 8) break;
              $file = $entry->file()->toFile();
              if (!$file || $file->type() !== 'image') continue;
              $printMedia[] = [
                'src'  => $file->url(),
                'alt'  => $entry->alt()->or($file->alt())->or($proj->title())->value(),
                'kind' => 'image',
              ];
            }
          } elseif ($coverFile && $coverFile->type() === 'image') {
            $printMedia[] = [
              'src'  => $coverFile->url(),
              'alt'  => $coverFile->alt()->or($proj->title())->value(),
              'kind' => 'image',
            ];
          }

          $seenPdfUrls = [];
          foreach ($sheetAttachments as $att) {
            if (!is_array($att)) continue;
            $previewUrl = trim((string)($att['preview_url'] ?? ''));
            if ($previewUrl === '' || isset($seenPdfUrls[$previewUrl])) continue;
            $seenPdfUrls[$previewUrl] = true;
            $driveId = trim((string)($att['drive_id'] ?? ''));
            $coverUrl = $driveId !== ''
              ? url('orma-pdf-cover/' . rawurlencode($driveId) . '.jpg')
              : trim((string)($att['url'] ?? $att['thumb'] ?? ''));
            if ($coverUrl !== '') {
              $printMedia[] = [
                'src'  => $coverUrl,
                'alt'  => trim((string)($att['name'] ?? '')) ?: 'Allegato PDF',
                'kind' => 'pdf',
              ];
            }
          }

          foreach ($proj->files()->filterBy('extension', 'pdf') as $pdfFile) {
            $url = $pdfFile->url();
            if (isset($seenPdfUrls[$url])) continue;
            $seenPdfUrls[$url] = true;
            $printMedia[] = [
              'src'  => url('orma-pdf-cover-local/' . $proj->id() . '/' . rawurlencode($pdfFile->filename()) . '.jpg'),
              'alt'  => $pdfFile->filename(),
              'kind' => 'pdf',
            ];
          }
        ?>
        <article class="orma-print-sheet orma-print-project">
          <div class="orma-print-running">
            <span>ORMA — RACCOLTA STAMPATA</span>
            <span><?= sprintf('%02d / %02d', $index + 1, $projectCount) ?></span>
          </div>

          <header class="orma-print-project__head">
            <h2 class="orma-print-project__title"><?= $proj->title()->esc() ?></h2>
            <?php if ($studentsDisplay !== ''): ?>
              <p class="orma-print-project__students"><?= esc($studentsDisplay) ?></p>
            <?php endif ?>
          </header>

          <div class="orma-print-project__intro">
            <div class="orma-print-project__desc">
              <?php if ($descriptionClean !== ''): ?>
                <?= kirbytext($descriptionClean) ?>
              <?php endif ?>
            </div>

            <dl class="orma-print-project__meta">
              <dt>A.A.</dt>
              <dd><?= !empty($aaValues) ? esc(implode(', ', $aaValues)) : '/' ?></dd>

              <dt>ANNO</dt>
              <dd class="orma-print-project__meta-upper"><?= !empty($annoValues) ? esc(implode(', ', $annoValues)) : '/' ?></dd>

              <dt>SEZIONE</dt>
              <dd class="orma-print-project__meta-upper"><?= !empty($sezioneValues) ? esc(implode(', ', $sezioneValues)) : '/' ?></dd>

              <dt>CORSO</dt>
              <dd><?= !empty($corsoValues) ? implode('<br>', array_map('esc', $corsoValues)) : '/' ?></dd>

              <dt>CONTATTI</dt>
              <dd><?= !empty($contactLines) ? implode('<br>', array_map('esc', $contactLines)) : '/' ?></dd>
            </dl>
          </div>

          <?php if (!empty($printMedia)): ?>
            <div class="orma-print-project__media<?= count($printMedia) === 1 ? ' orma-print-project__media--single' : '' ?>">
              <?php foreach ($printMedia as $media): ?>
                <figure class="orma-print-figure<?= $media['kind'] === 'pdf' ? ' orma-print-figure--pdf' : '' ?>">
                  <div class="orma-print-figure__frame">
                    <img
                      class="orma-print-figure__img"
                      src="<?= esc($media['src'], 'attr') ?>"
                      alt="<?= esc($media['alt'], 'attr') ?>"
                      referrerpolicy="no-referrer"
                    >
                  </div>
                  <?php if ($media['kind'] === 'pdf' || $media['kind'] === 'video'): ?>
                    <figcaption class="orma-print-figure__tag">
                      <?= $media['kind'] === 'pdf' ? 'PDF — ' . esc($media['alt']) : 'VIDEO — FRAME' ?>
                    </figcaption>
                  <?php endif ?>
                </figure>
              <?php endforeach ?>
            </div>
          <?php endif ?>
        </article>
      <?php endforeach ?>
    </main>
  <?php endif ?>

  <script>
    (() => {
      const printBtn = document.getElementById('orma-print-trigger');
      const closeBtn = document.getElementById('orma-print-close');

      if (printBtn) {
        printBtn.addEventListener('click', () => {
          window.print();
        });
      }

      if (closeBtn) {
        closeBtn.addEventListener('click', () => {
          if (window.opener) {
            window.close();
          } else {
            window.location.href = <?= json_encode($archiveUrl) ?>;
          }
        });
      }
    })();
  </script>
</body>
</html>
