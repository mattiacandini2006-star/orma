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

  const HEADER_SELECTOR = '.site-menu a';
  const FOOTER_SELECTOR = '.site-footer__info p, .site-footer__info li';

  const prefersReducedMotion =
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const queue = [];
  let currentItem = null;
  let currentRaf = null;
  let flushTimer = null;
  let mainObserver = null;
  let chromeObserver = null;

  function pickColor(prevColor) {
    if (prevColor && Math.random() < 0.25) {
      return prevColor;
    }
    return TRAIL_COLORS[Math.floor(Math.random() * TRAIL_COLORS.length)];
  }

  function prepareElement(el, scope, priority) {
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
      scope,
      priority,
      originalHTML,
      chars: visibleChars,
      queued: false,
      done: false,
    };
  }

  function sortQueue() {
    queue.sort((a, b) => {
      if (a.priority !== b.priority) {
        return a.priority - b.priority;
      }
      const rectA = a.el.getBoundingClientRect();
      const rectB = b.el.getBoundingClientRect();
      if (Math.abs(rectA.top - rectB.top) > 16) {
        return rectA.top - rectB.top;
      }
      return rectA.left - rectB.left;
    });
  }

  function runNext() {
    if (currentItem || queue.length === 0) {
      return;
    }

    sortQueue();
    const item = queue.shift();
    if (!item || item.done || !item.el.isConnected) {
      runNext();
      return;
    }

    currentItem = item;
    const chars = item.chars;
    const total = chars.length;

    // Slightly slower, crisp sequential speed (~28ms/char, capped ~1150ms for long paragraphs)
    const targetDuration = Math.min(1150, Math.max(200, total * 28));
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
      if (currentItem !== item) {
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
        currentRaf = requestAnimationFrame(frame);
      } else {
        item.done = true;
        item.el.innerHTML = item.originalHTML;
        item.el.dataset.twDone = '1';
        currentItem = null;
        currentRaf = null;
        runNext();
      }
    }

    currentRaf = requestAnimationFrame(frame);
  }

  function scheduleQueueStart() {
    if (flushTimer) {
      return;
    }
    flushTimer = setTimeout(() => {
      flushTimer = null;
      sortQueue();
      runNext();
    }, 24);
  }

  function observeElements(items) {
    const itemMap = new Map();
    items.forEach((item) => itemMap.set(item.el, item));

    const observer = new IntersectionObserver(
      (entries) => {
        let added = false;
        entries.forEach((entry) => {
          if (!entry.isIntersecting) {
            return;
          }
          const item = itemMap.get(entry.target);
          if (item && !item.queued && !item.done) {
            observer.unobserve(entry.target);
            item.queued = true;
            queue.push(item);
            added = true;
          }
        });

        if (added) {
          scheduleQueueStart();
        }
      },
      {
        threshold: 0.05,
        rootMargin: '0px 0px -10px 0px',
      }
    );

    items.forEach((item) => observer.observe(item.el));
    return observer;
  }

  function initChrome() {
    const items = [];
    document.querySelectorAll(HEADER_SELECTOR).forEach((el) => {
      if (el.textContent && el.textContent.trim().length > 0) {
        const prepared = prepareElement(el, 'chrome', 0);
        if (prepared) {
          items.push(prepared);
        }
      }
    });
    document.querySelectorAll(FOOTER_SELECTOR).forEach((el) => {
      if (el.textContent && el.textContent.trim().length > 0) {
        const prepared = prepareElement(el, 'chrome', 2);
        if (prepared) {
          items.push(prepared);
        }
      }
    });

    if (items.length > 0) {
      chromeObserver = observeElements(items);
    }
  }

  function initMain() {
    if (prefersReducedMotion) {
      return;
    }

    if (mainObserver) {
      mainObserver.disconnect();
      mainObserver = null;
    }

    // Cancel running main animation if navigating away mid-type
    if (currentItem && currentItem.scope === 'main') {
      if (currentRaf) {
        cancelAnimationFrame(currentRaf);
        currentRaf = null;
      }
      currentItem = null;
    }

    // Remove pending main items from queue, keep chrome items
    for (let i = queue.length - 1; i >= 0; i--) {
      if (queue[i].scope === 'main') {
        queue.splice(i, 1);
      }
    }

    const main = document.querySelector('main.site-main');
    if (!main) {
      return;
    }

    const items = [];
    main.querySelectorAll(MAIN_SELECTOR).forEach((el) => {
      if (el.textContent && el.textContent.trim().length > 0) {
        const prepared = prepareElement(el, 'main', 1);
        if (prepared) {
          items.push(prepared);
        }
      }
    });

    if (items.length > 0) {
      mainObserver = observeElements(items);
    } else {
      runNext();
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (prefersReducedMotion) {
      return;
    }
    initChrome();
    initMain();
  });

  window.addEventListener('orma:navigate', initMain);
})();
