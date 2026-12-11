(() => {
  const ACCENT_COLORS = ['#3D4DF3', '#F84A25', '#FFE733'];

  const pickAccentColor = (prevColor) => {
    const pool = prevColor
      ? ACCENT_COLORS.filter((c) => c !== prevColor)
      : ACCENT_COLORS;
    return pool[Math.floor(Math.random() * pool.length)];
  };

  const formatTime = (seconds) => {
    if (!Number.isFinite(seconds) || seconds < 0) return '0:00';
    const total = Math.floor(seconds);
    const hours = Math.floor(total / 3600);
    const mins = Math.floor((total % 3600) / 60);
    const secs = total % 60;
    const secStr = secs < 10 ? `0${secs}` : `${secs}`;
    if (hours > 0) {
      const minStr = mins < 10 ? `0${mins}` : `${mins}`;
      return `${hours}:${minStr}:${secStr}`;
    }
    return `${mins}:${secStr}`;
  };

  const getFullscreenElement = () =>
    document.fullscreenElement || document.webkitFullscreenElement || null;

  const initPlayer = (player) => {
    if (!player || player.dataset.ormaVideoInit === '1') return;
    player.dataset.ormaVideoInit = '1';

    const video = player.querySelector('video.orma-project__video');
    const controls = player.querySelector('.orma-video-player__controls');
    const playBtn = player.querySelector('[data-video-play]');
    const progressEl = player.querySelector('[data-video-progress]');
    const fillEl = player.querySelector('[data-video-fill]');
    const timeEl = player.querySelector('[data-video-time]');
    const fullscreenBtn = player.querySelector('[data-video-fullscreen]');

    if (!video || !controls) return;

    const frame = player.closest('.orma-project__frame');
    let aspectRatio = null;
    let isCompact = false;
    let isScrubbing = false;
    let progressRafId = null;
    let lastTimeLabel = '';

    const stopProgressLoop = () => {
      if (progressRafId !== null) {
        window.cancelAnimationFrame(progressRafId);
        progressRafId = null;
      }
    };

    const tickProgress = () => {
      progressRafId = null;
      if (!player.isConnected || video.paused || video.ended) {
        syncTimeAndProgress();
        return;
      }
      syncTimeAndProgress();
      progressRafId = window.requestAnimationFrame(tickProgress);
    };

    const startProgressLoop = () => {
      if (progressRafId !== null) return;
      progressRafId = window.requestAnimationFrame(tickProgress);
    };

    const applyProgressAccent = () => {
      if (!progressEl) return;
      if (progressEl.dataset.accentActive === '1') return;
      const color = pickAccentColor(progressEl.dataset.accentLastColor);
      progressEl.dataset.accentLastColor = color;
      progressEl.dataset.accentActive = '1';
      progressEl.style.setProperty('--video-progress-accent', color);
    };

    const clearProgressAccent = () => {
      if (!progressEl) return;
      progressEl.style.removeProperty('--video-progress-accent');
      delete progressEl.dataset.accentActive;
    };

    const syncTimeAndProgress = () => {
      const duration = Number.isFinite(video.duration) && video.duration > 0 ? video.duration : 0;
      const current = Number.isFinite(video.currentTime) ? video.currentTime : 0;
      const pct = duration > 0 ? Math.min(100, Math.max(0, (current / duration) * 100)) : 0;

      if (fillEl) {
        fillEl.style.width = `${pct}%`;
      }
      if (progressEl) {
        progressEl.style.setProperty('--video-progress', `${pct}%`);
        progressEl.setAttribute('aria-valuenow', String(Math.round(pct)));
      }
      if (timeEl) {
        const nextLabel = isCompact
          ? formatTime(current)
          : `${formatTime(current)} / ${formatTime(duration)}`;
        if (nextLabel !== lastTimeLabel) {
          lastTimeLabel = nextLabel;
          timeEl.textContent = nextLabel;
        }
      }
    };

    const syncPlayState = () => {
      const playing = !video.paused && !video.ended;
      player.classList.toggle('is-playing', playing);
      if (playBtn) {
        playBtn.setAttribute('aria-label', playing ? 'Metti in pausa' : 'Riproduci');
      }
      if (playing) {
        startProgressLoop();
      } else {
        stopProgressLoop();
        syncTimeAndProgress();
      }
    };

    const syncFullscreenState = () => {
      const isFs = getFullscreenElement() === player;
      player.classList.toggle('is-fullscreen', isFs);
      if (fullscreenBtn) {
        fullscreenBtn.setAttribute('aria-label', isFs ? 'Esci da schermo intero' : 'Schermo intero');
      }
      updatePlayerSize();
    };

    const updatePlayerSize = () => {
      if (!frame) return;
      if (getFullscreenElement() === player) {
        player.style.width = '';
        isCompact = false;
        player.classList.remove('orma-video-player--compact');
        syncTimeAndProgress();
        return;
      }

      const frameW = frame.clientWidth;
      const frameH = frame.clientHeight;
      if (!frameW || !frameH) return;

      const controlsH = controls.offsetHeight || 40;
      const maxVideoH = Math.max(1, frameH - controlsH);

      if (aspectRatio && Number.isFinite(aspectRatio) && aspectRatio > 0) {
        let targetW;
        if (aspectRatio >= frameW / maxVideoH) {
          targetW = frameW;
        } else {
          targetW = maxVideoH * aspectRatio;
        }
        const finalW = Math.max(1, Math.min(frameW, Math.round(targetW)));
        player.style.width = `${finalW}px`;
        const nextCompact = finalW < 340;
        if (nextCompact !== isCompact) {
          isCompact = nextCompact;
          player.classList.toggle('orma-video-player--compact', isCompact);
          syncTimeAndProgress();
        }
      } else {
        player.style.width = '';
        const currentW = player.getBoundingClientRect().width;
        const nextCompact = currentW > 0 && currentW < 340;
        if (nextCompact !== isCompact) {
          isCompact = nextCompact;
          player.classList.toggle('orma-video-player--compact', isCompact);
          syncTimeAndProgress();
        }
      }
    };

    const applyVideoDimensions = () => {
      if (video.videoWidth > 0 && video.videoHeight > 0) {
        aspectRatio = video.videoWidth / video.videoHeight;
        updatePlayerSize();
      }
    };

    // Prima che i metadati del video siano pronti, usa il rapporto del poster se presente
    const posterSrc = video.getAttribute('poster');
    if (posterSrc) {
      const posterImg = new Image();
      posterImg.referrerPolicy = 'no-referrer';
      posterImg.onload = () => {
        if (!aspectRatio && posterImg.naturalWidth > 0 && posterImg.naturalHeight > 0) {
          aspectRatio = posterImg.naturalWidth / posterImg.naturalHeight;
          updatePlayerSize();
        }
      };
      posterImg.src = posterSrc;
    }

    const togglePlay = () => {
      if (video.paused || video.ended) {
        const playPromise = video.play();
        if (playPromise && typeof playPromise.catch === 'function') {
          playPromise.catch(() => {});
        }
      } else {
        video.pause();
      }
    };

    const seekFromClientX = (clientX) => {
      if (!progressEl || !Number.isFinite(video.duration) || video.duration <= 0) return;
      const rect = progressEl.getBoundingClientRect();
      if (!rect.width) return;
      const ratio = Math.min(1, Math.max(0, (clientX - rect.left) / rect.width));
      video.currentTime = ratio * video.duration;
      syncTimeAndProgress();
    };

    if (playBtn) {
      playBtn.addEventListener('click', togglePlay);
    }

    video.addEventListener('click', togglePlay);

    if (progressEl) {
      progressEl.addEventListener('pointerenter', () => {
        applyProgressAccent();
      });

      progressEl.addEventListener('pointerleave', () => {
        if (!isScrubbing && !progressEl.matches(':focus-visible')) {
          clearProgressAccent();
        }
      });

      progressEl.addEventListener('focus', () => {
        if (progressEl.matches(':focus-visible')) {
          applyProgressAccent();
        }
      });

      progressEl.addEventListener('blur', () => {
        if (!isScrubbing && !progressEl.matches(':hover')) {
          clearProgressAccent();
        }
      });

      progressEl.addEventListener('pointerdown', (event) => {
        isScrubbing = true;
        progressEl.classList.add('is-scrubbing');
        applyProgressAccent();
        if (progressEl.setPointerCapture) {
          try {
            progressEl.setPointerCapture(event.pointerId);
          } catch (_) {}
        }
        seekFromClientX(event.clientX);
      });

      progressEl.addEventListener('pointermove', (event) => {
        if (!isScrubbing) return;
        seekFromClientX(event.clientX);
      });

      const endScrub = (event) => {
        if (!isScrubbing) return;
        isScrubbing = false;
        progressEl.classList.remove('is-scrubbing');
        if (progressEl.releasePointerCapture) {
          try {
            progressEl.releasePointerCapture(event.pointerId);
          } catch (_) {}
        }
        if (!progressEl.matches(':hover') && !progressEl.matches(':focus-visible')) {
          clearProgressAccent();
        }
      };

      progressEl.addEventListener('pointerup', endScrub);
      progressEl.addEventListener('pointercancel', endScrub);

      progressEl.addEventListener('keydown', (event) => {
        if (!Number.isFinite(video.duration) || video.duration <= 0) return;
        if (event.key === 'ArrowRight') {
          event.preventDefault();
          video.currentTime = Math.min(video.duration, video.currentTime + 5);
        } else if (event.key === 'ArrowLeft') {
          event.preventDefault();
          video.currentTime = Math.max(0, video.currentTime - 5);
        } else if (event.key === ' ' || event.key === 'Enter') {
          event.preventDefault();
          togglePlay();
        }
      });
    }

    if (fullscreenBtn) {
      fullscreenBtn.addEventListener('click', () => {
        if (getFullscreenElement() === player) {
          if (document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
          } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
          }
          return;
        }

        if (player.requestFullscreen) {
          player.requestFullscreen().catch(() => {});
        } else if (player.webkitRequestFullscreen) {
          player.webkitRequestFullscreen();
        } else if (video.webkitEnterFullscreen) {
          video.webkitEnterFullscreen();
        }
      });
    }

    video.addEventListener('loadedmetadata', () => {
      applyVideoDimensions();
      syncTimeAndProgress();
    });
    video.addEventListener('loadeddata', applyVideoDimensions);
    video.addEventListener('resize', applyVideoDimensions);
    video.addEventListener('durationchange', syncTimeAndProgress);
    video.addEventListener('timeupdate', syncTimeAndProgress);
    video.addEventListener('play', syncPlayState);
    video.addEventListener('pause', syncPlayState);
    video.addEventListener('ended', syncPlayState);

    document.addEventListener('fullscreenchange', syncFullscreenState);
    document.addEventListener('webkitfullscreenchange', syncFullscreenState);

    if (frame && typeof ResizeObserver !== 'undefined') {
      const observer = new ResizeObserver(() => {
        updatePlayerSize();
      });
      observer.observe(frame);
    } else {
      window.addEventListener('resize', updatePlayerSize);
    }

    applyVideoDimensions();
    syncPlayState();
    syncTimeAndProgress();
    updatePlayerSize();
  };

  const initAllVideoPlayers = () => {
    document.querySelectorAll('[data-orma-video-player]').forEach(initPlayer);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllVideoPlayers);
  } else {
    initAllVideoPlayers();
  }

  window.addEventListener('orma:navigate', initAllVideoPlayers);
})();
