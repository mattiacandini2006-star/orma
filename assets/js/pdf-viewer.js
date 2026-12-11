(() => {
  const PDFJS_CDN = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js';
  const PDFJS_WORKER_CDN = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.worker.min.js';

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
    const coverImg = viewer.querySelector('.orma-pdf-viewer__cover');
    const fallbackEl = viewer.querySelector('.orma-project__pdf-fallback');
    const canvas = viewer.querySelector('.orma-pdf-viewer__canvas');

    if (!pdfUrl || !canvas || !stage) return;

    let pdfDoc = null;
    let docPromise = null;
    let currentPage = 1;
    let numPages = 0;
    let isRendering = false;
    let pendingPage = null;
    let activeRenderTask = null;

    const updateButtons = () => {
      if (prevBtn) {
        const disabled = currentPage <= 1;
        prevBtn.disabled = disabled;
        prevBtn.setAttribute('aria-disabled', disabled ? 'true' : 'false');
      }
      if (nextBtn) {
        const disabled = numPages > 0 && currentPage >= numPages;
        nextBtn.disabled = disabled;
        nextBtn.setAttribute('aria-disabled', disabled ? 'true' : 'false');
      }
    };

    const ensureLoaded = () => {
      if (pdfDoc) {
        return Promise.resolve(pdfDoc);
      }
      if (docPromise) {
        return docPromise;
      }

      viewer.classList.add('is-loading');
      docPromise = loadPdfJs()
        .then((pdfjsLib) => {
          const loadingTask = pdfjsLib.getDocument({
            url: pdfUrl,
            disableAutoFetch: false,
            disableStream: false,
          });
          return loadingTask.promise;
        })
        .then((doc) => {
          pdfDoc = doc;
          numPages = doc.numPages || 1;
          viewer.classList.remove('is-loading');
          viewer.classList.toggle('is-single-page', numPages <= 1);
          updateButtons();
          return doc;
        })
        .catch(() => {
          docPromise = null;
          viewer.classList.remove('is-loading');
          return null;
        });

      return docPromise;
    };

    const renderPage = (pageNum) => {
      if (!pdfDoc) return;

      const target = Math.min(numPages, Math.max(1, pageNum));
      if (isRendering) {
        pendingPage = target;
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

      pdfDoc
        .getPage(target)
        .then((page) => {
          const baseViewport = page.getViewport({ scale: 1 });
          const stageW = stage.clientWidth || 600;
          const stageH = stage.clientHeight || 600;
          const fitScale = Math.min(stageW / baseViewport.width, stageH / baseViewport.height);
          const dpr = Math.min(window.devicePixelRatio || 1, 2);
          const renderScale = Math.max(0.5, fitScale * dpr);
          const viewport = page.getViewport({ scale: renderScale });

          canvas.width = Math.max(1, Math.floor(viewport.width));
          canvas.height = Math.max(1, Math.floor(viewport.height));
          canvas.style.width = `${Math.round(baseViewport.width * fitScale)}px`;
          canvas.style.height = `${Math.round(baseViewport.height * fitScale)}px`;

          const ctx = canvas.getContext('2d', { alpha: false });
          if (!ctx) {
            throw new Error('2D context unavailable');
          }

          ctx.fillStyle = '#ffffff';
          ctx.fillRect(0, 0, canvas.width, canvas.height);

          activeRenderTask = page.render({
            canvasContext: ctx,
            viewport,
          });

          return activeRenderTask.promise;
        })
        .then(() => {
          activeRenderTask = null;
          isRendering = false;
          if (coverImg) {
            coverImg.hidden = true;
          }
          if (fallbackEl) {
            fallbackEl.hidden = true;
          }
          canvas.hidden = false;

          if (pendingPage !== null && pendingPage !== currentPage) {
            const next = pendingPage;
            pendingPage = null;
            renderPage(next);
          } else {
            pendingPage = null;
          }
        })
        .catch((err) => {
          activeRenderTask = null;
          isRendering = false;
          if (err && err.name === 'RenderingCancelledException' && pendingPage !== null) {
            const next = pendingPage;
            pendingPage = null;
            renderPage(next);
          } else {
            pendingPage = null;
          }
        });
    };

    const goToDelta = (delta) => {
      ensureLoaded().then((doc) => {
        if (!doc) return;
        const target = Math.min(numPages, Math.max(1, currentPage + delta));
        if (target !== currentPage || canvas.hidden) {
          renderPage(target);
        }
      });
    };

    if (prevBtn) {
      prevBtn.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        goToDelta(-1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();
        goToDelta(1);
      });
      nextBtn.addEventListener('pointerenter', () => {
        ensureLoaded();
      }, { once: true });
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
        if (pdfDoc && !canvas.hidden && !isRendering) {
          renderPage(currentPage);
        }
      });
      observer.observe(stage);
    }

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
