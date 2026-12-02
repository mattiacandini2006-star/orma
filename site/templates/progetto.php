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

  <main class="site-main" data-page="progetto">
    <article class="orma-section orma-project">
      <div class="orma-grid">
        <div class="orma-project__back">
          <a href="<?= $page->parent() ? $page->parent()->url() : $site->url() ?>">← ARCHIVIO</a>
        </div>

        <header class="orma-project__header">
          <h1 class="orma-project__title"><?= $page->title()->esc() ?></h1>
          <?php if ($page->students()->isNotEmpty()): ?>
            <p class="orma-project__students"><?= $page->students()->esc() ?></p>
          <?php endif ?>
        </header>

        <?php
          $metaFields = [
            'A.A.' => trim($page->aa()->value()),
            'ANNO' => trim($page->anno()->value()),
            'SEZIONE' => trim($page->sezione()->value()),
            'CORSO' => trim($page->corso()->value()),
          ];
          $hasMeta = count(array_filter($metaFields)) > 0;
        ?>
        <?php if ($hasMeta): ?>
          <dl class="orma-project__meta">
            <?php foreach ($metaFields as $label => $value): ?>
              <?php if ($value !== ''): ?>
                <div class="orma-project__meta-item">
                  <dt><?= esc($label) ?></dt>
                  <dd><?= esc($value) ?></dd>
                </div>
              <?php endif ?>
            <?php endforeach ?>
          </dl>
        <?php endif ?>

        <?php if ($page->description()->isNotEmpty()): ?>
          <div class="orma-project__description orma-text">
            <?= $page->description()->kt() ?>
          </div>
        <?php endif ?>

        <?php
          $extraItems = $page->extra()->isNotEmpty() ? $page->extra()->toStructure() : null;
        ?>
        <?php if ($extraItems && $extraItems->isNotEmpty()): ?>
          <dl class="orma-project__extra">
            <?php foreach ($extraItems as $row): ?>
              <?php if ($row->label()->isNotEmpty() || $row->value()->isNotEmpty()): ?>
                <div class="orma-project__extra-item">
                  <dt><?= $row->label()->esc() ?></dt>
                  <dd><?= nl2br($row->value()->esc()) ?></dd>
                </div>
              <?php endif ?>
            <?php endforeach ?>
          </dl>
        <?php endif ?>

        <?php
          $orderedImages = [];
          $cover = $page->cover()->toFile();
          if ($cover) {
            $orderedImages[$cover->filename()] = $cover;
          }
          foreach ($page->images()->sortBy('sort', 'asc', 'filename', 'asc') as $img) {
            if (!isset($orderedImages[$img->filename()])) {
              $orderedImages[$img->filename()] = $img;
            }
          }
        ?>
        <?php if (!empty($orderedImages)): ?>
          <div class="orma-project__gallery">
            <?php foreach ($orderedImages as $img): ?>
              <?php
                $ext = strtolower($img->extension());
                $imgUrl = in_array($ext, ['svg', 'gif'], true)
                  ? $img->url()
                  : $img->resize(2000)->url();
              ?>
              <figure class="orma-project__photo">
                <img
                  src="<?= $imgUrl ?>"
                  alt="<?= $img->alt()->or($page->title())->esc() ?>"
                  loading="lazy"
                >
              </figure>
            <?php endforeach ?>
          </div>
        <?php endif ?>
      </div>
    </article>

    <?php if ($page->layout()->isNotEmpty()): ?>
      <?php snippet('layouts') ?>
    <?php endif ?>
  </main>

  <?php snippet('footer') ?>
</body>
</html>
