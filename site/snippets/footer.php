<?php
$footerLogo = $site->footerLogo()->toFile();
$footerOrmaContact = $site->footerOrmaContact();
$footerRismaContact = $site->footerRismaContact();
$footerSocial = $site->footerSocial();
$hasRightCol = $footerRismaContact->isNotEmpty() || $footerSocial->isNotEmpty();
$hasContent = $footerLogo || $footerOrmaContact->isNotEmpty() || $hasRightCol;
?>
<footer class="site-footer">
  <?php if ($hasContent): ?>
    <div class="site-footer__inner">
      <?php if ($footerLogo): ?>
        <div class="site-footer__logo">
          <img src="<?= $footerLogo->url() ?>" alt="<?= $site->title()->esc() ?>">
        </div>
      <?php endif ?>

      <?php if ($footerOrmaContact->isNotEmpty() || $hasRightCol): ?>
        <div class="site-footer__contacts">
          <?php if ($footerOrmaContact->isNotEmpty()): ?>
            <div class="site-footer__info site-footer__orma-contact">
              <?= $footerOrmaContact ?>
            </div>
          <?php endif ?>

          <?php if ($footerRismaContact->isNotEmpty()): ?>
            <div class="site-footer__info site-footer__risma-contact">
              <?= $footerRismaContact ?>
            </div>
          <?php endif ?>

          <?php if ($footerSocial->isNotEmpty()): ?>
            <div class="site-footer__info site-footer__social">
              <?= $footerSocial ?>
            </div>
          <?php endif ?>
        </div>
      <?php endif ?>
    </div>
  <?php endif ?>
</footer>
