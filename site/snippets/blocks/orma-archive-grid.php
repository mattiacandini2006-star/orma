<?php
$archivePage = $block->content()->get('source')->toPage()
  ?? $block->content()->get('parent')->toPage()
  ?? $site->find('archivio');
$items = $archivePage ? $archivePage->children()->listed() : null;
if ($items && $items->isNotEmpty()):
?>
<div class="orma-archive-grid" data-archive-grid>
  <?php foreach ($items as $item): ?>
    <?php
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
      $aa = trim($item->aa()->value());
      $anno = mb_strtoupper(trim($item->anno()->value()), 'UTF-8');
      $sezione = mb_strtoupper(trim($item->sezione()->value()), 'UTF-8');
      $corso = trim($item->corso()->value());
    ?>
    <a
      class="orma-archive-tile"
      href="<?= $item->url() ?>"
      data-aa="<?= esc($aa, 'attr') ?>"
      data-anno="<?= esc($anno, 'attr') ?>"
      data-sezione="<?= esc($sezione, 'attr') ?>"
      data-corso="<?= esc($corso, 'attr') ?>"
    >
      <div class="orma-archive-tile__media">
        <?php if ($cover): ?>
          <img
            src="<?= $cover->crop(800, 800)->url() ?>"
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
  <p class="orma-archive-grid__empty" hidden>Nessun progetto trovato per i filtri selezionati.</p>
</div>
<?php endif ?>
