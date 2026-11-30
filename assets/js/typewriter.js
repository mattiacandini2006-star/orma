(() => {
  const CHAOS_COLORS = ['#3D4DF3', '#F84A25', '#FFE733'];
  const UPPER_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
  const LOWER_CHARS = 'abcdefghijklmnopqrstuvwxyz';
  const DIGIT_CHARS = '0123456789';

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
  const activeScrambling = new Set();
  let currentItem = null;
  let loopRaf = null;
  let lastScrambleTime = 0;
  let flushTimer = null;
  let mainObserver = null;
  let headerObserver = null;
  let footerObserver = null;

  function randomColor() {
    return CHAOS_COLORS[Math.floor(Math.random() * CHAOS_COLORS.length)];
  }

  function randomCharFor(original) {
    if (/[A-ZÀ-ÖØ-Þ]/.test(original)) {
      return UPPER_CHARS[Math.floor(Math.random() * UPPER_CHARS.length)];
    }
    if (/[a-zà-öø-ÿ]/.test(original)) {
      return LOWER_CHARS[Math.floor(Math.random() * LOWER_CHARS.length)];
    }
    if (/[0-9]/.test(original)) {
      return DIGIT_CHARS[Math.floor(Math.random() * DIGIT_CHARS.length)];
    }
    // Punctuation or symbols occasionally glitch into letters too
    return LOWER_CHARS[Math.floor(Math.random() * LOWER_CHARS.length)];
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

    const chars = [];

    textNodes.forEach((textNode) => {
      const frag = document.createDocumentFragment();
      const letters = Array.from(textNode.nodeValue);

      letters.forEach((ch) => {
        if (/\s/.test(ch)) {
          frag.appendChild(document.createTextNode(ch));
        } else {
          const span = document.createElement('span');
          span.className = 'tw-char';
          span.textContent = randomCharFor(ch);
          span.style.color = randomColor();
          frag.appendChild(span);
          chars.push({ el: span, orig: ch, resolved: false });
        }
      });

      textNode.parentNode.replaceChild(frag, textNode);
    });

    return chars;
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
      scrambled: true,
      resolvedCount: 0,
      startTime: null,
      msPerChar: 18,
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

  function startNextItem(now) {
    if (currentItem || queue.length === 0) {
      return;
    }

    sortQueue();
    while (queue.length > 0) {
      const next = queue.shift();
      if (next && !next.done && next.el.isConnected) {
        const total = next.chars.length;
        const targetDuration = Math.min(1250, Math.max(240, total * 30));
        next.msPerChar = targetDuration / total;
        next.startTime = now;
        next.resolvedCount = 0;
        currentItem = next;
        activeScrambling.add(next);
        return;
      }
    }
  }

  function ensureLoop() {
    if (loopRaf !== null) {
      return;
    }
    if (!currentItem && activeScrambling.size === 0 && queue.length === 0) {
      return;
    }
    loopRaf = requestAnimationFrame(tick);
  }

  function tick(now) {
    loopRaf = null;

    if (!currentItem && queue.length > 0) {
      startNextItem(now);
    }

    // Chaotically mutate unresolved letters & colors ~every 110ms
    const shouldScramble = now - lastScrambleTime >= 110;
    if (shouldScramble) {
      lastScrambleTime = now;
      activeScrambling.forEach((item) => {
        if (item.done || !item.el.isConnected) {
          activeScrambling.delete(item);
          return;
        }
        const chars = item.chars;
        for (let i = item.resolvedCount; i < chars.length; i++) {
          const entry = chars[i];
          if (Math.random() < 0.55) {
            entry.el.textContent = randomCharFor(entry.orig);
          }
          if (Math.random() < 0.55) {
            entry.el.style.color = randomColor();
          }
        }
      });
    }

    // Advance decryption wave on the active item
    if (currentItem) {
      const item = currentItem;
      if (!item.el.isConnected) {
        activeScrambling.delete(item);
        currentItem = null;
      } else {
        const elapsed = now - item.startTime;
        const targetResolved = Math.min(
          item.chars.length,
          Math.floor(elapsed / item.msPerChar) + 1
        );

        while (item.resolvedCount < targetResolved) {
          const entry = item.chars[item.resolvedCount];
          entry.el.textContent = entry.orig;
          entry.el.style.color = '';
          entry.resolved = true;
          item.resolvedCount++;
        }

        if (item.resolvedCount >= item.chars.length) {
          item.done = true;
          item.scrambled = false;
          item.el.innerHTML = item.originalHTML;
          item.el.dataset.twDone = '1';
          activeScrambling.delete(item);
          currentItem = null;
          startNextItem(now);
        }
      }
    }

    if (currentItem || activeScrambling.size > 0 || queue.length > 0) {
      loopRaf = requestAnimationFrame(tick);
    }
  }

  function resetItem(item) {
    if (!item.repeatable || !item.el.isConnected) {
      return;
    }

    activeScrambling.delete(item);

    if (currentItem === item) {
      currentItem = null;
    }

    const idx = queue.indexOf(item);
    if (idx !== -1) {
      queue.splice(idx, 1);
    }

    if (!item.scrambled) {
      item.chars = wrapChars(item.el, item.originalHTML);
      item.scrambled = true;
    }
    item.resolvedCount = 0;
    item.startTime = null;
    item.queued = false;
    item.done = false;
  }

  function scheduleQueueStart() {
    if (flushTimer) {
      return;
    }
    flushTimer = setTimeout(() => {
      flushTimer = null;
      sortQueue();
      ensureLoop();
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
              activeScrambling.add(item);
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
      activeScrambling.delete(currentItem);
      currentItem = null;
    }

    for (let i = queue.length - 1; i >= 0; i--) {
      if (queue[i].scope === 'main') {
        activeScrambling.delete(queue[i]);
        queue.splice(i, 1);
      }
    }

    activeScrambling.forEach((item) => {
      if (item.scope === 'main') {
        activeScrambling.delete(item);
      }
    });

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
      ensureLoop();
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
