<?php
$archiveGridBlock = null;
foreach ($page->layout()->toLayouts() as $layout):
  $theme = $layout->attrs()->theme()->or('light');
?>
  <section class="orma-section orma-section--<?= $theme->esc() ?>" id="<?= $layout->id() ?>">
    <div class="orma-grid">
      <?php foreach ($layout->columns() as $column): ?>
        <?php
          if (!$archiveGridBlock) {
            $found = $column->blocks()->findBy('type', 'orma-archive-grid');
            if ($found && !$found->isHidden()) {
              $archiveGridBlock = $found;
            }
          }
        ?>
        <div class="orma-column" style="--span: <?= $column->span() ?>">
          <?= $column->blocks() ?>
        </div>
      <?php endforeach ?>
    </div>
  </section>
<?php endforeach ?>
<?php if ($archiveGridBlock): ?>
  <?php snippet('blocks/orma-archive-menu', ['block' => $archiveGridBlock, 'page' => $page]) ?>
<?php endif ?>
