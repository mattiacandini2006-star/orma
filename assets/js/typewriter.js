(() => {
  const TRAIL_COLORS = ['#3D4DF3', '#F84A25', '#FFE733'];
  const MAIN_SELECTOR = [
    '.orma-page-opening__title',
    '.orma-heading',
    '.orma-large-text p',
    '.orma-large-text li',
    '.orma-text p',
    '.orma-text li',
    '.orma-button',
    '.orma-archive-tile__title',
    '.orma-archive-tile__students',
    '.orma-image figcaption',
    '.orma-gallery figcaption',
  ].join(', ');

  const CHROME_SELECTOR = [
    '.site-menu a',
    '.site-footer__info p',
    '.site-footer__info li',
  ].join(', ');

  const prefersReducedMotion =
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let mainController = null;

  function pickColor(prevColor) {
    if (prevColor && Math.random() < 0.25) {
      return prevColor;
    }
    return TRAIL_COLORS[Math.floor(Math.random() * TRAIL_COLORS.length)];
  }

  function prepareElement(el) {
    if (el.dataset.twPrepared === '1') {
      return null;
    }
    el.dataset.twPrepared = '1';

    const originalHTML = el.innerHTML;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    const textNodes = [];
    let node;
    while ((node = walker.nextNode())) {
      if (node.nodeValue && node.nodeValue.length > 0) {
        textNodes.push(node);
      }
    }

    if (textNodes.length === 0) {
      return null;
    }

    const visibleChars = [];
    let prevColor = null;

    textNodes.forEach((textNode) => {
      const frag = document.createDocumentFragment();
      const chars = Array.from(textNode.nodeValue);

      chars.forEach((ch) => {
        const span = document.createElement('span');
        span.className = /\s/.test(ch) ? 'tw-char tw-space' : 'tw-char';
        span.textContent = ch;
        span.style.visibility = 'hidden';

        if (/\s/.test(ch)) {
          visibleChars.push({ el: span, isSpace: true, color: null });
        } else {
          const color = pickColor(prevColor);
          prevColor = color;
          visibleChars.push({ el: span, isSpace: false, color });
        }
        frag.appendChild(span);
      });

      textNode.parentNode.replaceChild(frag, textNode);
    });

    if (visibleChars.length === 0) {
      return null;
    }

    return {
      el,
      originalHTML,
      chars: visibleChars,
      started: false,
      done: false,
    };
  }

  function createScope(root, selector) {
    const timers = new Set();
    const rafs = new Set();
    let destroyed = false;

    const elements = Array.from(root.querySelectorAll(selector)).filter(
      (el) => el.textContent && el.textContent.trim().length > 0
    );

    const itemMap = new Map();
    elements.forEach((el) => {
      const prepared = prepareElement(el);
      if (prepared) {
        itemMap.set(el, prepared);
      }
    });

    function animateItem(item) {
      if (destroyed || item.started || item.done) {
        return;
      }
      item.started = true;

      const chars = item.chars;
      const total = chars.length;

      // Very fast typing: ~14ms/char for short texts, capped around ~580ms for long paragraphs
      const targetDuration = Math.min(580, Math.max(140, total * 14));
      const msPerChar = targetDuration / total;
      const trailSteps = 3;
      const totalSteps = total + trailSteps;

      const nonSpaceRevealed = [];
      let currentIndex = 0;
      let startTime = null;

      function applyTrail(endOffset) {
        const len = nonSpaceRevealed.length;
        const trailStart = Math.max(0, len - 3 + endOffset);

        for (let i = Math.max(0, trailStart - 6); i < len; i++) {
          const entry = nonSpaceRevealed[i];
          if (i >= trailStart && i < len) {
            entry.el.style.color = entry.color;
          } else {
            entry.el.style.color = '';
          }
        }
      }

      function frame(now) {
        if (destroyed) {
          return;
        }
        if (startTime === null) {
          startTime = now;
        }

        const elapsed = now - startTime;
        const targetStep = Math.min(totalSteps, Math.floor(elapsed / msPerChar) + 1);
        const revealLimit = Math.min(total, targetStep);

        while (currentIndex < revealLimit) {
          const entry = chars[currentIndex];
          entry.el.style.visibility = 'visible';
          if (!entry.isSpace) {
            nonSpaceRevealed.push(entry);
          }
          currentIndex++;
        }

        const endOffset = Math.max(0, targetStep - total);
        applyTrail(endOffset);

        if (targetStep < totalSteps) {
          const rafId = requestAnimationFrame(frame);
          rafs.add(rafId);
        } else {
          item.done = true;
          item.el.innerHTML = item.originalHTML;
          item.el.dataset.twDone = '1';
        }
      }

      const rafId = requestAnimationFrame(frame);
      rafs.add(rafId);
    }

    let pendingBatch = [];
    let batchTimer = null;

    function flushBatch() {
      batchTimer = null;
      if (destroyed || pendingBatch.length === 0) {
        return;
      }

      const batch = pendingBatch.slice();
      pendingBatch = [];

      // Sort top-to-bottom, then left-to-right
      batch.sort((a, b) => {
        const rectA = a.el.getBoundingClientRect();
        const rectB = b.el.getBoundingClientRect();
        if (Math.abs(rectA.top - rectB.top) > 16) {
          return rectA.top - rectB.top;
        }
        return rectA.left - rectB.left;
      });

      batch.forEach((item, idx) => {
        const delay = idx * 75;
        if (delay === 0) {
          animateItem(item);
        } else {
          const timerId = setTimeout(() => {
            timers.delete(timerId);
            animateItem(item);
          }, delay);
          timers.add(timerId);
        }
      });
    }

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) {
            return;
          }
          const item = itemMap.get(entry.target);
          if (item && !item.started && !item.done) {
            observer.unobserve(entry.target);
            pendingBatch.push(item);
          }
        });

        if (pendingBatch.length > 0 && !batchTimer) {
          batchTimer = setTimeout(flushBatch, 16);
          timers.add(batchTimer);
        }
      },
      {
        threshold: 0.05,
        rootMargin: '0px 0px -10px 0px',
      }
    );

    itemMap.forEach((_item, el) => observer.observe(el));

    return {
      destroy() {
        destroyed = true;
        observer.disconnect();
        timers.forEach((id) => clearTimeout(id));
        timers.clear();
        rafs.forEach((id) => cancelAnimationFrame(id));
        rafs.clear();
      },
    };
  }

  function initMain() {
    if (prefersReducedMotion) {
      return;
    }
    if (mainController) {
      mainController.destroy();
      mainController = null;
    }
    const main = document.querySelector('main.site-main');
    if (main) {
      mainController = createScope(main, MAIN_SELECTOR);
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (prefersReducedMotion) {
      return;
    }
    createScope(document, CHROME_SELECTOR);
    initMain();
  });

  window.addEventListener('orma:navigate', initMain);
})();
