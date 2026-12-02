<?php if ($image = $block->image()->toFile()): ?>
  <?php
    $ratio = $block->ratio()->value();
    $isUploadCard = strtolower($image->extension()) === 'svg' && strtolower($image->name()) === 'piu';
  ?>
  <figure class="orma-image<?php e($isUploadCard, ' orma-image--upload') ?>">
    <div class="orma-image__frame"<?php e($ratio, ' style="aspect-ratio: ' . esc($ratio, 'attr') . '"') ?>>
      <?php if ($isUploadCard): ?>
        <?php
          $svg = $image->read();
          $svg = preg_replace('/<rect\b[^>]*\/?>/i', '', $svg);
          $svg = preg_replace('/(<path\b[^>]*?)\sfill="[^"]*"/i', '$1 fill="currentColor"', $svg);
          echo $svg;
        ?>
      <?php else: ?>
        <img
          src="<?= $image->url() ?>"
          alt="<?= $block->alt()->or($image->alt())->esc() ?>"
          loading="lazy"
        >
      <?php endif ?>
    </div>
    <?php if ($block->caption()->isNotEmpty()): ?>
      <figcaption><?= $block->caption() ?></figcaption>
    <?php endif ?>
  </figure>
<?php endif ?>
