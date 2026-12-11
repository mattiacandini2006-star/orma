<?php
use Kirby\Toolkit\Str;

$events = $block->events()->toStructure();
if ($events->isEmpty()) {
  return;
}
$parentPage = $block->parent();
$futureEvents = [];
$pastEvents = [];
foreach ($events as $event) {
  if ($event->images()->toFiles()->isEmpty()) {
    $futureEvents[] = $event;
  } else {
    $pastEvents[] = $event;
  }
}
$orderedEvents = array_merge($futureEvents, $pastEvents);
?>
<div class="orma-events">
  <?php foreach ($orderedEvents as $event): ?>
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
        <?php
          $futureLabel = $event->date()->isNotEmpty()
            ? $event->title()->value() . ' — ' . $event->date()->value()
            : $event->title()->value();
          $futureLabelEsc = esc($futureLabel);
        ?>
        <div class="orma-event__future-viewport">
          <div class="orma-event__future-track">
            <span class="orma-event__future-group">
              <span class="orma-event__future-title"><?= $futureLabelEsc ?></span>
              <span class="orma-event__future-title" aria-hidden="true"><?= $futureLabelEsc ?></span>
              <span class="orma-event__future-title" aria-hidden="true"><?= $futureLabelEsc ?></span>
            </span>
            <span class="orma-event__future-group" aria-hidden="true">
              <span class="orma-event__future-title"><?= $futureLabelEsc ?></span>
              <span class="orma-event__future-title"><?= $futureLabelEsc ?></span>
              <span class="orma-event__future-title"><?= $futureLabelEsc ?></span>
            </span>
          </div>
        </div>
      <?php else: ?>
        <div class="orma-event__info">
          <div class="orma-event__title"><?= $event->title()->esc() ?></div>
          <?php if ($event->date()->isNotEmpty()): ?>
            <div class="orma-event__date"><?= $event->date()->esc() ?></div>
          <?php endif ?>
        </div>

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
      <?php endif ?>
    </<?= $tag ?>>
  <?php endforeach ?>
</div>
