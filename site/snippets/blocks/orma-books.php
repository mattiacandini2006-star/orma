<?php
$books = $block->books()->toStructure();
if ($books->isEmpty()) {
  return;
}
?>
<div class="orma-books">
  <?php foreach ($books as $book): ?>
    <?php
      $covers = $book->covers()->toFiles();
      $hasDescription = $book->description()->isNotEmpty();
      $hasPublisher = $book->publisher()->isNotEmpty();
    ?>
    <article class="orma-book" tabindex="0" role="button" aria-expanded="false">
      <div class="orma-book__head">
        <div class="orma-book__title"><?= $book->title()->esc() ?></div>

        <?php if ($book->author()->isNotEmpty()): ?>
          <div class="orma-book__author"><?= $book->author()->esc() ?></div>
        <?php endif ?>
      </div>

      <div class="orma-book__drawer">
        <div class="orma-book__drawer-inner">
          <?php if ($hasDescription): ?>
            <div class="orma-book__description"><?= $book->description()->kt() ?></div>
          <?php endif ?>

          <?php if ($covers->isNotEmpty()): ?>
            <div class="orma-book__covers">
              <?php foreach ($covers as $cover): ?>
                <div class="orma-book__cover">
                  <img
                    src="<?= $cover->url() ?>"
                    alt="<?= $cover->alt()->or($book->title())->esc() ?>"
                    loading="eager"
                    decoding="async"
                  >
                </div>
              <?php endforeach ?>
            </div>
          <?php endif ?>

          <?php if ($hasPublisher): ?>
            <div class="orma-book__publisher"><?= $book->publisher()->esc() ?></div>
          <?php endif ?>
        </div>
      </div>
    </article>
  <?php endforeach ?>
</div>
