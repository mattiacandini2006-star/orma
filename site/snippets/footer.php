<?php
$footerLogo = $site->footerLogo()->toFile();
$footerInfo = $site->footerInfo();
?>
<footer class="site-footer">
  <?php if ($footerLogo || $footerInfo->isNotEmpty()): ?>
    <div class="site-footer__inner">
      <?php if ($footerLogo): ?>
        <div class="site-footer__logo">
          <img src="<?= $footerLogo->url() ?>" alt="<?= $site->title()->esc() ?>">
        </div>
      <?php endif ?>

      <?php if ($footerInfo->isNotEmpty()): ?>
        <div class="site-footer__info">
          <?= $footerInfo ?>
        </div>
      <?php endif ?>
    </div>
  <?php endif ?>
</footer>
