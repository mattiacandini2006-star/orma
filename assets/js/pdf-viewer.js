(() => {
  const PDFJS_CDN = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js';
  const PDFJS_WORKER_CDN = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';
  const SLIDE_DURATION_MS = 360;
  const SLIDE_EASING = 'cubic-bezier(0.25, 0.1, 0.25, 1)';

  let pdfjsPromise = null;

  const loadPdfJs = () => {
    if (window.pdfjsLib) {
      if (!window.pdfjsLib.GlobalWorkerOptions.workerSrc) {
        window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_CDN;
      }
      return Promise.resolve(window.pdfjsLib);
    }

    if (pdfjsPromise) {
      return pdfjsPromise;
    }

    pdfjsPromise = new Promise((resolve, reject) => {
      const script = document.createElement('script');
      script.src = PDFJS_CDN;
      script.async = true;
      script.onload = () => {
        if (window.pdfjsLib) {
          window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_CDN;
          resolve(window.pdfjsLib);
        } else {
          pdfjsPromise = null;
          reject(new Error('pdfjsLib not available'));
        }
      };
      script.onerror = (err) => {
        pdfjsPromise = null;
        reject(err);
      };
      document.head.appendChild(script);
    });

    return pdfjsPromise;
  };

  const initViewer = (viewer) => {
    if (!viewer || viewer.dataset.ormaPdfInit === '1') return;
    viewer.dataset.ormaPdfInit = '1';

    const pdfUrl = (viewer.dataset.pdfUrl || '').trim();
    const prevBtn = viewer.querySelector('[data-pdf-prev]');
    const nextBtn = viewer.querySelector('[data-pdf-next]');
    const stage = viewer.querySelector('.orma-pdf-viewer__stage');
    const media = viewer.querySelector('.orma-pdf-viewer__media');
    const coverImg = viewer.querySelector('.orma-pdf-viewer__cover');
    const fallbackEl = viewer.querySelector('.orma-project__pdf-fallback');
    const canvas = viewer.querySelector('.orma-pdf-viewer__canvas');

    if (!pdfUrl || !canvas || !stage || !media) return;

    let pdfDoc = null;
    let docPromise = null;
    let currentPage = 1;
    let numPages = 0;
    let aspectRatio = null;
    let isRendering = false;
    let pendingRequest = null;
    let activeRenderTask = null;
    let activeGhost = null;
    let slideTimer = null;
    let rafId1 = null;
    let rafId2 = null;

    const clearSlideArtifacts = () => {
      if (rafId1) {
        window.cancelAnimationFrame(rafId1);
        rafId1 = null;
      }
      if (rafId2) {
        window.cancelAnimationFrame(rafId2);
        rafId2 = null;
      }
      if (slideTimer) {
        window.clearTimeout(slideTimer);
        slideTimer = null;
      }
      if (activeGhost && activeGhost.parentNode) {
        activeGhost.parentNode.removeChild(activeGhost);
      }
      activeGhost = null;
      canvas.style.transition = '';
      canvas.style.transform = '';
    };

    const syncStageSize = () => {
      const frameW = viewer.clientWidth;
      const frameH = viewer.clientHeight;
      if (!frameW || !frameH || !aspectRatio || !Number.isFinite(aspectRatio) || aspectRatio <= 0) {
        return;
      }

      let targetW;
      let targetH;
      if (aspectRatio >= frameW / frameH) {
        targetW = frameW;
        targetH = frameW / aspectRatio;
      } else {
        targetH = frameH;
        targetW = frameH * aspectRatio;
      }

      stage.style.width = `${Math.max(1, Math.round(targetW))}px`;
      stage.style.height = `${Math.max(1, Math.round(targetH))}px`;
    };

    const syncCoverAspectRatio = () => {
      if (coverImg && coverImg.naturalWidth > 0 && coverImg.naturalHeight > 0) {
        aspectRatio = coverImg.naturalWidth / coverImg.naturalHeight;
        syncStageSize();
      }
    };

    if (coverImg) {
      if (coverImg.complete) {
        syncCoverAspectRatio();
      } else {
        coverImg.addEventListener('load', syncCoverAspectRatio, { once: true });
      }
    }

    const clearButtonCtaState = (btn) => {
      btn.style.removeProperty('--cta-bg');
      btn.style.removeProperty('--cta-color');
      delete btn.dataset.ctaColor;
    };

    const setArrowVisible = (btn, visible) => {
      if (!btn) return;
      btn.classList.toggle('is-hidden', !visible);
      btn.disabled = !visible;
      btn.setAttribute('aria-hidden', visible ? 'false' : 'true');
      btn.setAttribute('aria-disabled', visible ? 'false' : 'true');
      btn.tabIndex = visible ? 0 : -1;
      if (!visible) {
        clearButtonCtaState(btn);
      }
    };

    const updateButtons = () => {
      if (!pdfDoc || numPages <= 1) {
        setArrowVisible(prevBtn, false);
        setArrowVisible(nextBtn, false);
        return;
      }

      setArrowVisible(prevBtn, currentPage > 1);
      setArrowVisible(nextBtn, currentPage < numPages);
    };

    const ensureLoaded = () => {
      if (pdfDoc) {
        return Promise.resolve(pdfDoc);
      }
      if (docPromise) {
        return docPromise;
      }

      docPromise = loadPdfJs()
        .then((pdfjsLib) => {
          const loadingTask = pdfjsLib.getDocument({
            url: pdfUrl,
            disableAutoFetch: true,
            disableStream: false,
          });
          return loadingTask.promise;
        })
        .then((doc) => {
          pdfDoc = doc;
          numPages = doc.numPages || 1;
          viewer.classList.toggle('is-single-page', numPages <= 1);
          updateButtons();
          return doc;
        })
        .catch(() => {
          docPromise = null;
          return null;
        });

      return docPromise;
    };

    const createOutgoingGhost = () => {
      if (!canvas.hidden && canvas.width > 0 && canvas.height > 0) {
        const ghostCanvas = document.createElement('canvas');
        ghostCanvas.className = 'orma-pdf-viewer__ghost';
        ghostCanvas.width = canvas.width;
        ghostCanvas.height = canvas.height;
        const gctx = ghostCanvas.getContext('2d', { alpha: false });
        if (gctx) {
          gctx.drawImage(canvas, 0, 0);
          return ghostCanvas;
        }
      }

      if (coverImg && !coverImg.hidden && coverImg.complete && coverImg.naturalWidth > 0) {
        const ghostImg = coverImg.cloneNode(false);
        ghostImg.className = 'orma-pdf-viewer__ghost';
        ghostImg.removeAttribute('loading');
        return ghostImg;
      }

      return null;
    };

    const renderPage = (pageNum, direction = 0) => {
      if (!pdfDoc) return;

      const target = Math.min(numPages, Math.max(1, pageNum));
      if (isRendering) {
        pendingRequest = { pageNum: target, direction };
        if (activeRenderTask && typeof activeRenderTask.cancel === 'function') {
          try {
            activeRenderTask.cancel();
          } catch (_) {}
        }
        return;
      }

      isRendering = true;
      currentPage = target;
      updateButtons();

      const shouldAnimate = direction !== 0;
      const ghost = shouldAnimate ? createOutgoingGhost() : null;

      pdfDoc
        .getPage(target)
        .then((page) => {
          const baseViewport = page.getViewport({ scale: 1 });
          const nextAspectRatio = baseViewport.width / baseViewport.height;
          if (!aspectRatio) {
            aspectRatio = nextAspectRatio;
            syncStageSize();
          }

          const stageW = stage.clientWidth || viewer.clientWidth || 600;
          const stageH = stage.clientHeight || viewer.clientHeight || 600;
          const fitScale = Math.min(stageW / baseViewport.width, stageH / baseViewport.height);
          const dpr = Math.min(window.devicePixelRatio || 1, 2);
          const renderScale = Math.max(0.5, fitScale * dpr);
          const viewport = page.getViewport({ scale: renderScale });

          const offscreen = document.createElement('canvas');
          offscreen.width = Math.max(1, Math.floor(viewport.width));
          offscreen.height = Math.max(1, Math.floor(viewport.height));

          const offCtx = offscreen.getContext('2d', { alpha: false });
          if (!offCtx) {
            throw new Error('2D context unavailable');
          }

          offCtx.fillStyle = '#ffffff';
          offCtx.fillRect(0, 0, offscreen.width, offscreen.height);

          activeRenderTask = page.render({
            canvasContext: offCtx,
            viewport,
          });

          return activeRenderTask.promise.then(() => ({ offscreen, nextAspectRatio }));
        })
        .then(({ offscreen, nextAspectRatio }) => {
          activeRenderTask = null;
          isRendering = false;
          clearSlideArtifacts();

          canvas.width = offscreen.width;
          canvas.height = offscreen.height;
          const ctx = canvas.getContext('2d', { alpha: false });
          if (ctx) {
            ctx.drawImage(offscreen, 0, 0);
          }

          if (coverImg) {
            coverImg.hidden = true;
          }
          if (fallbackEl) {
            fallbackEl.hidden = true;
          }
          canvas.hidden = false;

          const finishSlide = () => {
            clearSlideArtifacts();
            if (Math.abs((aspectRatio || 0) - nextAspectRatio) > 0.01) {
              aspectRatio = nextAspectRatio;
              syncStageSize();
            }
          };

          if (shouldAnimate && ghost) {
            const incomingFrom = direction > 0 ? '100%' : '-100%';
            const outgoingTo = direction > 0 ? '-100%' : '100%';

            ghost.style.transition = 'none';
            ghost.style.transform = 'translateX(0)';
            media.appendChild(ghost);
            activeGhost = ghost;

            canvas.style.transition = 'none';
            canvas.style.transform = `translateX(${incomingFrom})`;

            rafId1 = window.requestAnimationFrame(() => {
              rafId1 = null;
              rafId2 = window.requestAnimationFrame(() => {
                rafId2 = null;
                const transitionValue = `transform ${SLIDE_DURATION_MS}ms ${SLIDE_EASING}`;
                ghost.style.transition = transitionValue;
                canvas.style.transition = transitionValue;
                ghost.style.transform = `translateX(${outgoingTo})`;
                canvas.style.transform = 'translateX(0)';

                slideTimer = window.setTimeout(finishSlide, SLIDE_DURATION_MS + 40);
              });
            });
          } else {
            aspectRatio = nextAspectRatio;
            syncStageSize();
          }

          if (pendingRequest !== null && pendingRequest.pageNum !== currentPage) {
            const nextReq = pendingRequest;
            pendingRequest = null;
            renderPage(nextReq.pageNum, nextReq.direction);
          } else {
            pendingRequest = null;
          }
        })
        .catch((err) => {
          activeRenderTask = null;
          isRendering = false;
          if (err && err.name === 'RenderingCancelledException' && pendingRequest !== null) {
            const nextReq = pendingRequest;
            pendingRequest = null;
            renderPage(nextReq.pageNum, nextReq.direction);
          } else {
            pendingRequest = null;
          }
        });
    };

    const goToDelta = (delta) => {
      ensureLoaded().then((doc) => {
        if (!doc || numPages <= 1) return;
        const target = Math.min(numPages, Math.max(1, currentPage + delta));
        if (target !== currentPage || canvas.hidden) {
          const dir = target > currentPage ? 1 : (target < currentPage ? -1 : delta);
          renderPage(target, dir);
        }
      });
    };

    if (prevBtn) {
      prevBtn.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (prevBtn.disabled) return;
        goToDelta(-1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        if (nextBtn.disabled) return;
        goToDelta(1);
      });
    }

    // Supporto swipe touch sinistra/destra sul PDF
    let touchStartX = null;
    let touchStartY = null;
    stage.addEventListener('touchstart', (event) => {
      if (event.touches.length !== 1) return;
      touchStartX = event.touches[0].clientX;
      touchStartY = event.touches[0].clientY;
    }, { passive: true });

    stage.addEventListener('touchend', (event) => {
      if (touchStartX === null || touchStartY === null || event.changedTouches.length !== 1) return;
      const dx = event.changedTouches[0].clientX - touchStartX;
      const dy = event.changedTouches[0].clientY - touchStartY;
      touchStartX = null;
      touchStartY = null;
      if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.4) {
        goToDelta(dx < 0 ? 1 : -1);
      }
    }, { passive: true });

    if (typeof ResizeObserver !== 'undefined') {
      const observer = new ResizeObserver(() => {
        syncStageSize();
        if (pdfDoc && !canvas.hidden && !isRendering) {
          renderPage(currentPage, 0);
        }
      });
      observer.observe(viewer);
    } else {
      window.addEventListener('resize', syncStageSize);
    }

    // Carica subito i metadati del PDF appena entra vicino al viewport per sapere il numero di pagine
    if (typeof IntersectionObserver !== 'undefined') {
      const io = new IntersectionObserver(
        (entries) => {
          if (entries.some((e) => e.isIntersecting)) {
            io.disconnect();
            ensureLoaded();
          }
        },
        { rootMargin: '300px' }
      );
      io.observe(viewer);
    } else {
      ensureLoaded();
    }

    syncStageSize();
    updateButtons();
  };

  const initAllPdfViewers = () => {
    const viewers = document.querySelectorAll('[data-orma-pdf-viewer]');
    if (!viewers.length) return;
    loadPdfJs().catch(() => {});
    viewers.forEach(initViewer);
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAllPdfViewers);
  } else {
    initAllPdfViewers();
  }

  window.addEventListener('orma:navigate', initAllPdfViewers);
})();
