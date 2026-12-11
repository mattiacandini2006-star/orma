<?php
  $videoSrc = trim((string)($src ?? ''));
  $videoMime = trim((string)($mime ?? 'video/mp4')) ?: 'video/mp4';
  $videoPoster = trim((string)($poster ?? ''));
  if ($videoSrc === '') {
    return;
  }
?>
<div class="orma-video-player" data-orma-video-player>
  <video
    class="orma-project__video"
    playsinline
    preload="metadata"
    <?php if ($videoPoster !== '' && $videoPoster !== $videoSrc): ?>poster="<?= esc($videoPoster, 'attr') ?>"<?php endif ?>
  >
    <source src="<?= esc($videoSrc, 'attr') ?>" type="<?= esc($videoMime, 'attr') ?>">
  </video>
  <div class="orma-video-player__controls" role="group" aria-label="Controlli video">
    <button
      type="button"
      class="orma-video-player__btn orma-video-player__play"
      data-video-play
      aria-label="Riproduci"
    >Play</button>
    <div
      class="orma-video-player__progress"
      data-video-progress
      role="slider"
      tabindex="0"
      aria-label="Avanzamento video"
      aria-valuemin="0"
      aria-valuemax="100"
      aria-valuenow="0"
    >
      <div class="orma-video-player__progress-track">
        <div class="orma-video-player__progress-fill" data-video-fill></div>
      </div>
    </div>
    <span class="orma-video-player__time" data-video-time>0:00 / 0:00</span>
    <button
      type="button"
      class="orma-video-player__btn orma-video-player__mute"
      data-video-mute
      aria-label="Disattiva audio"
    >Audio</button>
    <button
      type="button"
      class="orma-video-player__btn orma-video-player__fullscreen"
      data-video-fullscreen
      aria-label="Schermo intero"
    >Full</button>
  </div>
</div>
