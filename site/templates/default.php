<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $page->title()->esc() ?> — <?= $site->title()->esc() ?></title>
  <?= css('assets/css/index.css') ?>
  <?= js('assets/js/header-nav.js', ['defer' => true]) ?>
  <?= js('assets/js/books.js', ['defer' => true]) ?>
  <?= js('assets/js/video-player.js', ['defer' => true]) ?>
  <?= js('assets/js/pdf-viewer.js', ['defer' => true]) ?>
  <?= js('assets/js/event-slider.js', ['defer' => true]) ?>
</head>
<body>
  <?php snippet('header') ?>
  <?php if ($site->navigatorEnabled()->isEmpty() || $site->navigatorEnabled()->toBool()): ?>
    <?php snippet('breadcrumb') ?>
  <?php endif ?>

  <main class="site-main" data-page="<?= esc($page->uid(), 'attr') ?>" data-parent="<?= esc($page->parent()?->uid() ?? '', 'attr') ?>" data-page-title="<?= esc($page->title()->value(), 'attr') ?>">
    <?php if ($page->layout()->isNotEmpty()): ?>
      <?php snippet('layouts') ?>
    <?php else: ?>
      <section class="orma-section">
        <div class="orma-grid">
          <div class="orma-column" style="--span: 12">
            <h1 class="orma-heading orma-heading--h1"><?= $page->title()->esc() ?></h1>
          </div>
        </div>
      </section>
    <?php endif ?>
  </main>

  <?php snippet('footer') ?>
</body>
</html>
