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

    $tags = [];
    foreach ($page->aa()->split(',') as $val) {
      $val = trim($val);
      if ($val !== '') {
        $tags[] = ['key' => 'aa', 'label' => 'A.A. ' . $val, 'value' => $val];
      }
    }
    foreach ($page->anno()->split(',') as $val) {
      $val = trim($val);
      if ($val !== '') {
        $tags[] = ['key' => 'anno', 'label' => $val . ' anno', 'value' => $val];
      }
    }
    foreach ($page->sezione()->split(',') as $val) {
      $val = trim($val);
      if ($val !== '') {
        $tags[] = ['key' => 'sezione', 'label' => 'Sezione ' . $val, 'value' => $val];
      }
    }
    foreach ($page->corso()->split(',') as $val) {
      $val = trim($val);
      if ($val !== '') {
        $tags[] = ['key' => 'corso', 'label' => $val, 'value' => $val];
      }
    }

    $mediaEntries = $page->media_items()->toStructure();
    $coverFile = $page->cover()->toFile();
  ?>

  <main class="site-main" data-page="<?= esc($page->uid(), 'attr') ?>" data-page-title="<?= esc($page->title()->value(), 'attr') ?>">
    <article class="orma-project">
      <section class="orma-section orma-project__opening">
        <div class="orma-page-opening">
          <h1 class="orma-page-opening__title"><?= $page->title()->esc() ?></h1>
        </div>
      </section>

      <?php if (!empty($tags) || $page->students()->isNotEmpty() || $page->contact()->isNotEmpty() || $page->description()->isNotEmpty()): ?>
        <section class="orma-section orma-project__header">
          <div class="orma-grid">
            <?php if (!empty($tags)): ?>
              <div class="orma-column" style="--span: 12">
                <ul class="orma-project__tags" aria-label="Tag progetto">
                  <?php foreach ($tags as $tag): ?>
                    <li>
                      <a
                        class="orma-project__tag"
                        href="<?= esc($archiveUrl . '?' . http_build_query([$tag['key'] => $tag['value']]), 'attr') ?>"
                      ><?= esc($tag['label']) ?></a>
                    </li>
                  <?php endforeach ?>
                </ul>
              </div>
            <?php endif ?>

            <?php if ($page->students()->isNotEmpty() || $page->contact()->isNotEmpty()): ?>
              <div class="orma-column" style="--span: 4">
                <dl class="orma-project__meta">
                  <?php if ($page->students()->isNotEmpty()): ?>
                    <div>
                      <dt>Studenti</dt>
                      <dd><?= $page->students()->esc() ?></dd>
                    </div>
                  <?php endif ?>
                  <?php if ($page->contact()->isNotEmpty()): ?>
                    <div>
                      <dt>Contatto</dt>
                      <dd><?= $page->contact()->esc() ?></dd>
                    </div>
                  <?php endif ?>
                </dl>
              </div>
            <?php endif ?>

            <?php if ($page->description()->isNotEmpty()): ?>
              <div class="orma-column" style="--span: <?= ($page->students()->isNotEmpty() || $page->contact()->isNotEmpty()) ? 8 : 12 ?>">
                <div class="orma-text orma-project__description">
                  <?= $page->description()->kt() ?>
                </div>
              </div>
            <?php endif ?>
          </div>
        </section>
      <?php endif ?>

      <?php if ($mediaEntries->isNotEmpty()): ?>
        <section class="orma-section orma-project__media">
          <div class="orma-grid">
            <?php foreach ($mediaEntries as $entry): ?>
              <?php $file = $entry->file()->toFile(); ?>
              <?php if (!$file) continue; ?>
              <div class="orma-column" style="--span: 12">
                <figure class="orma-project__figure">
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
                  <?php if ($entry->caption()->isNotEmpty()): ?>
                    <figcaption class="orma-project__caption"><?= $entry->caption()->esc() ?></figcaption>
                  <?php endif ?>
                </figure>
              </div>
            <?php endforeach ?>
          </div>
        </section>
      <?php elseif ($coverFile): ?>
        <section class="orma-section orma-project__media">
          <div class="orma-grid">
            <div class="orma-column" style="--span: 12">
              <figure class="orma-project__figure">
                <img
                  class="orma-project__image"
                  src="<?= $coverFile->url() ?>"
                  alt="<?= $coverFile->alt()->or($page->title())->esc() ?>"
                >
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
