<?php if ($image = $block->image()->toFile()): ?>
  <?php
    $ratio = $block->ratio()->value();
    $isUploadCard = strtolower($image->extension()) === 'svg' && strtolower($image->name()) === 'piu';
    $uploadFormUrl = 'https://forms.gle/jFENgrXi2soFnk8w6';
  ?>
  <figure class="orma-image<?php e($isUploadCard, ' orma-image--upload') ?>">
    <?php if ($isUploadCard): ?>
      <a
        class="orma-image__upload-link"
        href="<?= esc($uploadFormUrl, 'attr') ?>"
        target="_blank"
        rel="noopener noreferrer"
        aria-label="<?= esc($block->caption()->or('Carica un progetto'), 'attr') ?>"
      >
        <div class="orma-image__frame"<?php e($ratio, ' style="aspect-ratio: ' . esc($ratio, 'attr') . '"') ?>>
          <?php
            $svg = $image->read();
            $svg = preg_replace('/<rect\b[^>]*\/?>/i', '', $svg);
            $svg = preg_replace('/(<path\b[^>]*?)\sfill="[^"]*"/i', '$1 fill="currentColor"', $svg);
            echo $svg;
          ?>
        </div>
        <?php if ($block->caption()->isNotEmpty()): ?>
          <figcaption><?= $block->caption() ?></figcaption>
        <?php endif ?>
      </a>
    <?php else: ?>
      <div class="orma-image__frame"<?php e($ratio, ' style="aspect-ratio: ' . esc($ratio, 'attr') . '"') ?>>
        <img
          src="<?= $image->url() ?>"
          alt="<?= $block->alt()->or($image->alt())->esc() ?>"
          loading="lazy"
        >
      </div>
      <?php if ($block->caption()->isNotEmpty()): ?>
        <figcaption><?= $block->caption() ?></figcaption>
      <?php endif ?>
    <?php endif ?>
  </figure>
<?php endif ?>
