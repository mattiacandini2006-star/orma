<header class="site-header">
  <a
    class="site-logo<?php e($page->isHomePage(), ' is-home') ?>"
    href="<?= $site->url() ?>"
    aria-label="<?= $site->title()->esc() ?>"
    <?php e($page->isHomePage(), 'aria-current="page"') ?>
  >
    <?php if ($logo = $site->logo()->toFile()): ?>
      <?php if (strtolower($logo->extension()) === 'svg'): ?>
        <?php
          $svg = $logo->read();
          $svg = preg_replace('/fill="(white|#fff|#ffffff)"/i', 'fill="currentColor"', $svg);
          echo $svg;
        ?>
      <?php else: ?>
        <img src="<?= $logo->url() ?>" alt="<?= $site->title()->esc() ?>">
      <?php endif ?>
    <?php else: ?>
      <span><?= $site->title()->esc() ?></span>
    <?php endif ?>
  </a>

  <?php snippet('menu') ?>
</header>
