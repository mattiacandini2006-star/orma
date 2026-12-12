<?php
  $videoSrc = trim((string)($src ?? ''));
  $videoMime = trim((string)($mime ?? 'video/mp4')) ?: 'video/mp4';
  $videoPoster = trim((string)($poster ?? ''));
  $videoFilename = trim((string)($filename ?? ''));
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
        <span class="orma-video-player__progress-thumb" data-video-thumb aria-hidden="true"></span>
      </div>
    </div>
    <button
      type="button"
      class="orma-video-player__btn orma-video-player__play"
      data-video-play
      aria-label="Riproduci"
    >
      <svg
        class="orma-video-player__icon orma-video-player__icon--play"
        viewBox="0 0 15 15"
        width="14"
        height="14"
        fill="none"
        aria-hidden="true"
        focusable="false"
      >
        <path d="M3 1.5L13 7.5L3 13.5Z" fill="currentColor" stroke="currentColor" stroke-linejoin="miter" />
      </svg>
      <svg
        class="orma-video-player__icon orma-video-player__icon--pause"
        viewBox="0 0 15 15"
        width="14"
        height="14"
        fill="none"
        aria-hidden="true"
        focusable="false"
      >
        <path d="M4 1.5V13.5M11 1.5V13.5" stroke="currentColor" stroke-linecap="square" stroke-linejoin="miter" />
      </svg>
    </button>
    <span class="orma-video-player__time" data-video-time>0:00 / 0:00</span>
    <a
      class="orma-video-player__btn orma-video-player__download"
      href="<?= esc($videoSrc, 'attr') ?>"
      download="<?= esc($videoFilename, 'attr') ?>"
      aria-label="Scarica video"
      title="Scarica video"
    >
      <svg
        class="orma-video-player__icon orma-video-player__icon--download"
        viewBox="0 0 15 15"
        width="14"
        height="14"
        fill="none"
        aria-hidden="true"
        focusable="false"
      >
        <path d="M7.5 1.5V10.5M4 7L7.5 10.5L11 7M1.5 13.5H13.5" stroke="currentColor" stroke-linecap="square" stroke-linejoin="miter" />
      </svg>
    </a>
    <button
      type="button"
      class="orma-video-player__btn orma-video-player__fullscreen"
      data-video-fullscreen
      aria-label="Schermo intero"
    >
      <svg
        class="orma-video-player__icon orma-video-player__icon--expand"
        viewBox="0 0 15 15"
        width="14"
        height="14"
        fill="none"
        aria-hidden="true"
        focusable="false"
      >
        <path d="M1.5 5.5V1.5H5.5M9.5 1.5H13.5V5.5M13.5 9.5V13.5H9.5M5.5 13.5H1.5V9.5" stroke="currentColor" stroke-linecap="square" stroke-linejoin="miter" />
      </svg>
      <svg
        class="orma-video-player__icon orma-video-player__icon--collapse"
        viewBox="0 0 15 15"
        width="14"
        height="14"
        fill="none"
        aria-hidden="true"
        focusable="false"
      >
        <path d="M5.5 1.5V5.5H1.5M9.5 1.5V5.5H13.5M9.5 13.5V9.5H13.5M5.5 13.5V9.5H1.5" stroke="currentColor" stroke-linecap="square" stroke-linejoin="miter" />
      </svg>
    </button>
  </div>
</div>
