<?php
$label = $block->label()->or('SCOPRI');
$targetPage = $block->page()->toPage();
$href = $targetPage ? $targetPage->url() : $block->url()->value();
$isExternal = !$targetPage && $href && str_starts_with($href, 'http');
?>
<div class="orma-button-wrap">
  <?php if ($href): ?>
    <a
      class="orma-button"
      href="<?= esc($href, 'attr') ?>"
      <?php e($isExternal, 'target="_blank" rel="noopener noreferrer"') ?>
    >
      <?= $label->esc() ?>
    </a>
  <?php else: ?>
    <span class="orma-button"><?= $label->esc() ?></span>
  <?php endif ?>
</div>
