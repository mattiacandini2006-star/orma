<?php
$items = [
  [
    'title' => $block->left_title(),
    'text'  => $block->left_text(),
    'label' => $block->left_label(),
    'page'  => $block->left_page()->toPage(),
    'url'   => $block->left_url()->value(),
  ],
  [
    'title' => $block->right_title(),
    'text'  => $block->right_text(),
    'label' => $block->right_label(),
    'page'  => $block->right_page()->toPage(),
    'url'   => $block->right_url()->value(),
  ],
];
?>
<div class="orma-cta-block">
  <div class="orma-grid">
    <?php foreach ($items as $item): ?>
      <?php
        $label = $item['label']->or('SCOPRI');
        $targetPage = $item['page'];
        $href = $targetPage ? $targetPage->url() : $item['url'];
        $isExternal = !$targetPage && $href && str_starts_with($href, 'http');
      ?>
      <div class="orma-column">
        <?php if ($item['title']->isNotEmpty()): ?>
          <h2 class="orma-heading orma-heading--h2 orma-align-left">
            <?= $item['title'] ?>
          </h2>
        <?php endif ?>

        <?php if ($item['text']->isNotEmpty()): ?>
          <div class="orma-text">
            <?= $item['text'] ?>
          </div>
        <?php endif ?>

        <?php if ($item['label']->isNotEmpty() || $href): ?>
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
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </div>
</div>
