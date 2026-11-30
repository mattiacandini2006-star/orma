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
  let headerObserver = null;
  let footerObserver = null;

  function pickColor(prevColor) {
    if (prevColor && Math.random() < 0.25) {
      return prevColor;
    }
    return TRAIL_COLORS[Math.floor(Math.random() * TRAIL_COLORS.length)];
  }

  function wrapChars(el, originalHTML) {
    el.innerHTML = originalHTML;
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null);
    const textNodes = [];
    let node;
    while ((node = walker.nextNode())) {
      if (node.nodeValue && node.nodeValue.length > 0) {
        textNodes.push(node);
      }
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

    return visibleChars;
  }

  function prepareElement(el, scope, priority, repeatable) {
    if (el.dataset.twPrepared === '1') {
      return null;
    }
    el.dataset.twPrepared = '1';

    const originalHTML = el.innerHTML;
    const chars = wrapChars(el, originalHTML);
    if (chars.length === 0) {
      return null;
    }

    return {
      el,
      scope,
      priority,
      repeatable,
      originalHTML,
      chars,
      queued: false,
      done: false,
      hidden: true,
    };
  }

  function resetItem(item) {
    if (!item.repeatable || !item.el.isConnected) {
      return;
    }

    // If currently typing, stop it and move to next in queue
    if (currentItem === item) {
      if (currentRaf) {
        cancelAnimationFrame(currentRaf);
        currentRaf = null;
      }
      currentItem = null;
      runNext();
    }

    // Remove from queue if waiting
    const idx = queue.indexOf(item);
    if (idx !== -1) {
      queue.splice(idx, 1);
    }

    if (!item.hidden) {
      item.chars = wrapChars(item.el, item.originalHTML);
      item.hidden = true;
    }
    item.queued = false;
    item.done = false;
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
    item.hidden = false;
    const chars = item.chars;
    const total = chars.length;

    // Crisp sequential speed (~20ms/char, capped ~800ms for long paragraphs)
    const targetDuration = Math.min(800, Math.max(140, total * 20));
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
          const item = itemMap.get(entry.target);
          if (!item) {
            return;
          }

          if (entry.isIntersecting) {
            if (!item.queued && !item.done) {
              if (!item.repeatable) {
                observer.unobserve(entry.target);
              }
              item.queued = true;
              queue.push(item);
              added = true;
            }
          } else if (item.repeatable) {
            resetItem(item);
          }
        });

        if (added) {
          scheduleQueueStart();
        }
      },
      {
        threshold: 0.01,
        rootMargin: '0px',
      }
    );

    items.forEach((item) => observer.observe(item.el));
    return observer;
  }

  function initChrome() {
    const headerItems = [];
    document.querySelectorAll(HEADER_SELECTOR).forEach((el) => {
      if (el.textContent && el.textContent.trim().length > 0) {
        const prepared = prepareElement(el, 'chrome', 0, false);
        if (prepared) {
          headerItems.push(prepared);
        }
      }
    });
    if (headerItems.length > 0) {
      headerObserver = observeElements(headerItems);
    }

    const footerItems = [];
    document.querySelectorAll(FOOTER_SELECTOR).forEach((el) => {
      if (el.textContent && el.textContent.trim().length > 0) {
        const prepared = prepareElement(el, 'chrome', 2, true);
        if (prepared) {
          footerItems.push(prepared);
        }
      }
    });
    if (footerItems.length > 0) {
      footerObserver = observeElements(footerItems);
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

    if (currentItem && currentItem.scope === 'main') {
      if (currentRaf) {
        cancelAnimationFrame(currentRaf);
        currentRaf = null;
      }
      currentItem = null;
    }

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
        const prepared = prepareElement(el, 'main', 1, true);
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
