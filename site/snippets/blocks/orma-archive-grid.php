<?php
$sheetUrl = trim((string)$block->content()->get('sheet_url')->value());
$sourcePage = null;

if ($sheetUrl !== '') {
  $items = $page->children()->listed();
} else {
  $sourcePage = $block->content()->get('source')->toPage();
  $items = $sourcePage ? $sourcePage->children()->listed() : null;
}

$formUrl = trim((string)$block->content()->get('form_url')->value());

$uploadIcon = $page->file('piu.svg')
  ?? ($sourcePage ? $sourcePage->file('piu.svg') : null)
  ?? ($site->find('archivio') ? $site->find('archivio')->file('piu.svg') : null);

if ($formUrl !== '' || ($items && $items->isNotEmpty())):
?>
<?php if ($page->uid() === 'archivio'): ?>
  <div class="orma-archive-toolbar" data-archive-toolbar>
    <div class="orma-archive-search" role="search">
      <label class="orma-archive-search__field">
        <input
          type="search"
          class="orma-archive-search__input"
          data-archive-search-input
          placeholder="CERCA"
          aria-label="Cerca nell'archivio"
          autocomplete="off"
          spellcheck="false"
        >
      </label>
      <button
        type="button"
        class="orma-archive-search__clear"
        data-archive-search-clear
        aria-label="Cancella ricerca"
        hidden
      >
        <svg viewBox="0 0 15 15" width="12" height="12" fill="none" aria-hidden="true" focusable="false">
          <path d="M2 2L13 13M13 2L2 13" stroke="currentColor" stroke-width="1.4" stroke-linecap="square" />
        </svg>
      </button>
    </div>
    <div class="orma-archive-toolbar__selected" data-print-collection-list aria-live="polite"></div>
    <div class="orma-archive-toolbar__actions" data-print-collection-actions hidden>
      <button
        type="button"
        class="orma-archive-toolbar__cancel"
        data-print-collection-cancel
        aria-label="Annulla raccolta stampata"
        hidden
      >X</button>
      <button
        type="button"
        class="orma-archive-toolbar__cta"
        data-print-collection-toggle
        data-print-url="<?= esc(url('archivio/raccolta-stampata'), 'attr') ?>"
        aria-pressed="false"
      >
        <span class="orma-archive-toolbar__label" data-print-collection-label></span>
      </button>
    </div>
  </div>
<?php endif ?>
<div class="orma-archive-grid" data-archive-grid>
  <?php if ($formUrl !== ''): ?>
    <figure class="orma-image orma-image--upload orma-archive-upload-tile">
      <a
        class="orma-image__upload-link"
        href="<?= esc($formUrl) ?>"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="CARICA"
      >
        <div class="orma-image__frame">
          <?php if ($uploadIcon && strtolower($uploadIcon->extension()) === 'svg'): ?>
            <?php
              $svg = $uploadIcon->read();
              $svg = preg_replace('/<rect\b[^>]*\/?>/i', '', $svg);
              $svg = preg_replace('/(<path\b[^>]*?)\sfill="[^"]*"/i', '$1 fill="currentColor"', $svg);
              echo $svg;
            ?>
          <?php elseif ($uploadIcon): ?>
            <img src="<?= $uploadIcon->url() ?>" alt="CARICA" loading="lazy">
          <?php else: ?>
            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M50 26V74M26 50H74" stroke="currentColor" stroke-width="2"/>
            </svg>
          <?php endif ?>
        </div>
        <figcaption>CARICA</figcaption>
      </a>
    </figure>
  <?php endif ?>
  <?php if ($page->uid() === 'archivio'): ?>
    <figure class="orma-image orma-image--upload orma-archive-upload-tile orma-archive-print-tile">
      <button
        type="button"
        class="orma-image__upload-link orma-archive-print-tile__btn"
        data-print-collection-start
        aria-label="RACCOLTA STAMPATA"
        aria-pressed="false"
      >
        <div class="orma-image__frame">
          <svg width="306" height="307" viewBox="0 0 306 307" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M78 118.393H227V128.029H78V118.393ZM78 180.293H227V189.929H78V180.293Z" fill="currentColor"/>
          </svg>
        </div>
        <figcaption>RACCOLTA STAMPATA</figcaption>
      </button>
    </figure>
  <?php endif ?>

  <?php if ($items && $items->isNotEmpty()): ?>
    <?php foreach ($items as $item): ?>
      <?php
        $sheetCoverUrl = trim((string)$item->content()->get('sheet_cover')->value());
        $cover = null;

        if ($sheetCoverUrl === '') {
          $cover = $item->cover()->toFile();
          if (!$cover && $item->media_items()->isNotEmpty()) {
            foreach ($item->media_items()->toStructure() as $mediaEntry) {
              $mediaFile = $mediaEntry->file()->toFile();
              if ($mediaFile && $mediaFile->type() === 'image') {
                $cover = $mediaFile;
                break;
              }
            }
          }
          if (!$cover) {
            $cover = $item->image();
          }
        }

        $aa = trim((string)$item->aa()->value());
        $anno = mb_strtoupper(trim((string)$item->anno()->value()), 'UTF-8');
        $sezione = mb_strtoupper(trim((string)$item->sezione()->value()), 'UTF-8');
        $corso = trim((string)$item->corso()->value());
      ?>
      <a
        class="orma-archive-tile"
        href="<?= $item->url() ?>"
        data-slug="<?= esc($item->slug(), 'attr') ?>"
        data-aa="<?= esc($aa, 'attr') ?>"
        data-anno="<?= esc($anno, 'attr') ?>"
        data-sezione="<?= esc($sezione, 'attr') ?>"
        data-corso="<?= esc($corso, 'attr') ?>"
      >
        <div class="orma-archive-tile__media">
          <?php if ($sheetCoverUrl !== ''): ?>
            <img
              src="<?= esc($sheetCoverUrl, 'attr') ?>"
              alt="<?= $item->title()->esc() ?>"
              loading="lazy"
              referrerpolicy="no-referrer"
            >
          <?php elseif ($cover): ?>
            <img
              src="<?= $cover->resize(800, 800)->url() ?>"
              alt="<?= $cover->alt()->or($item->title())->esc() ?>"
              loading="lazy"
            >
          <?php endif ?>
        </div>
        <div class="orma-archive-tile__meta">
          <div class="orma-archive-tile__title"><?= $item->title()->esc() ?></div>
          <?php if ($item->students()->isNotEmpty()): ?>
            <?php
              $studentsDisplay = class_exists('OrmaArchiveSheet')
                ? OrmaArchiveSheet::normalizeStudents((string)$item->students()->value())
                : (string)$item->students()->value();
            ?>
            <div class="orma-archive-tile__students"><?= esc($studentsDisplay) ?></div>
          <?php endif ?>
        </div>
      </a>
    <?php endforeach ?>
  <?php endif ?>
  <p class="orma-archive-grid__empty" hidden>Nessun progetto trovato per i filtri selezionati.</p>
</div>
<?php endif ?>
