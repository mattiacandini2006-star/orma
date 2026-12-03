<?php
$separator = $site->navigatorSeparator()->or('>')->value();
$crumbPages = $page->parents()->flip()->add($page);
$lastIndex = $crumbPages->count() - 1;
?>
<nav
  class="site-breadcrumb"
  aria-label="Percorso di navigazione"
  data-separator="<?= esc($separator, 'attr') ?>"
>
  <ol class="site-breadcrumb__list">
    <?php foreach ($crumbPages->values() as $index => $crumb): ?>
      <?php if ($index > 0): ?>
        <li class="site-breadcrumb__sep" aria-hidden="true"><?= esc($separator) ?></li>
      <?php endif ?>
      <li class="site-breadcrumb__item">
        <a
          class="site-breadcrumb__link"
          href="<?= $crumb->url() ?>"
          aria-label="<?= $crumb->title()->esc('attr') ?>"
          <?php e($index === $lastIndex, 'aria-current="page"') ?>
        ><?= $crumb->title()->esc() ?></a>
      </li>
    <?php endforeach ?>
  </ol>
</nav>
