<?php
$archivePage = $block->content()->get('source')->toPage()
  ?? $block->content()->get('parent')->toPage()
  ?? $site->find('archivio');
$items = $archivePage ? $archivePage->children()->listed() : null;
$uploadSvg = ($page->uid() === 'archivio' && $archivePage) ? $archivePage->file('piu.svg') : null;
$uploadFormUrl = 'https://forms.gle/jFENgrXi2soFnk8w6';
if ($uploadSvg || ($items && $items->isNotEmpty())):
?>
<div class="orma-archive-grid">
  <?php if ($uploadSvg): ?>
    <figure class="orma-image orma-image--upload orma-archive-tile orma-archive-tile--upload">
      <a
        class="orma-image__upload-link"
        href="<?= esc($uploadFormUrl, 'attr') ?>"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="Carica un progetto"
      >
        <div class="orma-image__frame">
          <?php
            $svg = $uploadSvg->read();
            $svg = preg_replace('/<rect\b[^>]*\/?>/i', '', $svg);
            $svg = preg_replace('/(<path\b[^>]*?)\sfill="[^"]*"/i', '$1 fill="currentColor"', $svg);
            echo $svg;
          ?>
        </div>
        <figcaption>CARICA</figcaption>
      </a>
    </figure>
  <?php endif ?>

  <?php if ($items && $items->isNotEmpty()): ?>
    <?php foreach ($items as $item): ?>
      <?php
        $cover = $item->cover()->toFile() ?? $item->images()->first();
        $coverUrl = null;
        if ($cover) {
          $ext = strtolower($cover->extension());
          $coverUrl = in_array($ext, ['svg', 'gif'], true)
            ? $cover->url()
            : $cover->resize(1200, 1200)->url();
        }
      ?>
      <a
        class="orma-archive-tile"
        href="<?= $item->url() ?>"
        data-aa="<?= esc(trim($item->aa()->value()), 'attr') ?>"
        data-anno="<?= esc(trim($item->anno()->value()), 'attr') ?>"
        data-sezione="<?= esc(trim($item->sezione()->value()), 'attr') ?>"
        data-corso="<?= esc(trim($item->corso()->value()), 'attr') ?>"
      >
        <div class="orma-archive-tile__media">
          <?php if ($cover && $coverUrl): ?>
            <img
              src="<?= $coverUrl ?>"
              alt="<?= $cover->alt()->or($item->title())->esc() ?>"
              loading="lazy"
            >
          <?php endif ?>
        </div>
        <div class="orma-archive-tile__meta">
          <div class="orma-archive-tile__title"><?= $item->title()->esc() ?></div>
          <?php if ($item->students()->isNotEmpty()): ?>
            <div class="orma-archive-tile__students"><?= $item->students()->esc() ?></div>
          <?php endif ?>
        </div>
      </a>
    <?php endforeach ?>
  <?php endif ?>
  <p class="orma-archive-empty" hidden>Nessun lavoro corrisponde ai filtri selezionati.</p>
</div>
<?php endif ?>
