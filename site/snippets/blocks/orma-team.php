<?php
$members = $block->members()->toStructure();
if ($members->isEmpty()) {
  return;
}
?>
<div class="orma-team">
  <?php foreach ($members as $member): ?>
    <?php $photo = $member->photo()->toFile(); ?>
    <article class="orma-team__member">
      <div class="orma-team__photo">
        <?php if ($photo): ?>
          <img
            src="<?= $photo->url() ?>"
            alt="<?= $photo->alt()->or($member->name())->esc() ?>"
            loading="lazy"
          >
        <?php else: ?>
          <div class="orma-team__placeholder" aria-hidden="true"></div>
        <?php endif ?>
      </div>
      <div class="orma-team__name"><?= $member->name()->esc() ?></div>
    </article>
  <?php endforeach ?>
</div>
