<?php
$events = $block->events()->toStructure();
if ($events->isEmpty()) {
  return;
}
?>
<div class="orma-events">
  <?php foreach ($events as $event): ?>
    <?php
      $images = $event->images()->toFiles();
      $isFuture = $images->isEmpty();
    ?>
    <article class="orma-event<?php e($isFuture, ' orma-event--future') ?>">
      <?php if ($isFuture): ?>
        <div class="orma-event__future-row">
          <span class="orma-event__future-title"><?= $event->title()->esc() ?></span>
          <?php if ($event->date()->isNotEmpty()): ?>
            <span class="orma-event__future-date"><?= $event->date()->esc() ?></span>
          <?php endif ?>
        </div>
      <?php else: ?>
        <div class="orma-event__title"><?= $event->title()->esc() ?></div>

        <div class="orma-event__images">
          <?php foreach ($images as $image): ?>
            <div class="orma-event__image">
              <img
                src="<?= $image->url() ?>"
                alt="<?= $image->alt()->or($event->title())->esc() ?>"
                loading="lazy"
              >
            </div>
          <?php endforeach ?>
        </div>

        <?php if ($event->date()->isNotEmpty()): ?>
          <div class="orma-event__date"><?= $event->date()->esc() ?></div>
        <?php endif ?>
      <?php endif ?>
    </article>
  <?php endforeach ?>
</div>
