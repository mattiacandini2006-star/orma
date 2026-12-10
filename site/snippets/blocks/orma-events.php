<?php
use Kirby\Toolkit\Str;

$events = $block->events()->toStructure();
if ($events->isEmpty()) {
  return;
}
$parentPage = $block->parent();
?>
<div class="orma-events">
  <?php foreach ($events as $event): ?>
    <?php
      $images = $event->images()->toFiles();
      $isFuture = $images->isEmpty();
      $eventPage = $event->page()->toPage();
      if (!$eventPage && $parentPage) {
        $slug = Str::slug($event->title()->value());
        if ($slug !== '') {
          $eventPage = $parentPage->find($slug);
        }
      }
      $tag = $eventPage ? 'a' : 'article';
      $hrefAttr = $eventPage ? ' href="' . esc($eventPage->url(), 'attr') . '"' : '';
    ?>
    <<?= $tag ?> class="orma-event<?php e($isFuture, ' orma-event--future') ?><?php e($eventPage, ' orma-event--linked') ?>"<?= $hrefAttr ?>>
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
    </<?= $tag ?>>
  <?php endforeach ?>
</div>
