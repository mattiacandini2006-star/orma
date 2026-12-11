<?php
use Kirby\Toolkit\Str;

if ($image = $block->image()->toFile()):
  $ratio = $block->ratio()->value();
  $isUploadCard = strtolower($image->extension()) === 'svg' && strtolower($image->name()) === 'piu';
  $parentPage = isset($page) ? $page->parent() : null;
  $isRismaEvent = !$isUploadCard && $parentPage && $parentPage->uid() === 'risma';

  $slides = [$image];
  if ($isRismaEvent) {
    $seenUrls = [$image->url() => true];
    foreach ($parentPage->layout()->toLayouts() as $layout) {
      foreach ($layout->columns() as $col) {
        foreach ($col->blocks()->filterBy('type', 'orma-events') as $eventsBlock) {
          foreach ($eventsBlock->events()->toStructure() as $ev) {
            $linked = $ev->page()->toPage();
            $matches = ($linked && $linked->id() === $page->id())
              || (!$linked && Str::slug($ev->title()->value()) === $page->uid());
            if ($matches) {
              foreach ($ev->images()->toFiles() as $evImg) {
                if (!isset($seenUrls[$evImg->url()])) {
                  $seenUrls[$evImg->url()] = true;
                  $slides[] = $evImg;
                }
              }
            }
          }
        }
      }
    }
  }
?>
  <figure class="orma-image<?php e($isUploadCard, ' orma-image--upload') ?>">
    <div class="orma-image__frame<?php e($isRismaEvent, ' orma-event-slider') ?>"<?php e($ratio, ' style="aspect-ratio: ' . esc($ratio, 'attr') . '"') ?><?php e($isRismaEvent, ' data-event-slider tabindex="0"') ?>>
      <?php if ($isUploadCard): ?>
        <?php
          $svg = $image->read();
          $svg = preg_replace('/<rect\b[^>]*\/?>/i', '', $svg);
          $svg = preg_replace('/(<path\b[^>]*?)\sfill="[^"]*"/i', '$1 fill="currentColor"', $svg);
          echo $svg;
        ?>
      <?php elseif ($isRismaEvent): ?>
        <div class="orma-event-slider__track" data-event-slider-track>
          <?php foreach ($slides as $slide): ?>
            <div class="orma-event-slider__slide" data-event-slider-slide>
              <img
                src="<?= $slide->url() ?>"
                alt="<?= $block->alt()->or($slide->alt())->or($page->title())->esc() ?>"
                loading="lazy"
              >
            </div>
          <?php endforeach ?>
        </div>
        <button
          type="button"
          class="orma-event-slider__arrow orma-event-slider__arrow--prev"
          data-event-slider-prev
          aria-label="Immagine precedente"
        >&lt;</button>
        <button
          type="button"
          class="orma-event-slider__arrow orma-event-slider__arrow--next"
          data-event-slider-next
          aria-label="Immagine successiva"
        >&gt;</button>
      <?php else: ?>
        <img
          src="<?= $image->url() ?>"
          alt="<?= $block->alt()->or($image->alt())->esc() ?>"
          loading="lazy"
        >
      <?php endif ?>
    </div>
    <?php if ($block->caption()->isNotEmpty()): ?>
      <figcaption><?= $block->caption() ?></figcaption>
    <?php endif ?>
  </figure>
<?php endif ?>
