<?php
$icon = $block->icon()->toFile()
  ?? $page->file('piu.svg')
  ?? ($site->find('archivio') ? $site->find('archivio')->file('piu.svg') : null);
$label = $block->label()->or('CARICA');
$url = trim($block->url()->value());
?>
<figure class="orma-image orma-image--upload">
  <?php if ($url !== ''): ?>
    <a
      class="orma-image__upload-link"
      href="<?= esc($url, 'attr') ?>"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="<?= esc($label, 'attr') ?>"
    >
  <?php endif ?>

  <div class="orma-image__frame">
    <?php if ($icon && strtolower($icon->extension()) === 'svg'): ?>
      <?php
        $svg = $icon->read();
        $svg = preg_replace('/<rect\b[^>]*\/?>/i', '', $svg);
        $svg = preg_replace('/(<path\b[^>]*?)\sfill="[^"]*"/i', '$1 fill="currentColor"', $svg);
        echo $svg;
      ?>
    <?php elseif ($icon): ?>
      <img src="<?= $icon->url() ?>" alt="<?= esc($label, 'attr') ?>" loading="lazy">
    <?php else: ?>
      <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <path d="M50 26V74M26 50H74" stroke="currentColor" stroke-width="2"/>
      </svg>
    <?php endif ?>
  </div>

  <?php if ($label->isNotEmpty()): ?>
    <figcaption><?= $label->esc() ?></figcaption>
  <?php endif ?>

  <?php if ($url !== ''): ?>
    </a>
  <?php endif ?>
</figure>
