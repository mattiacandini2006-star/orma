(() => {
  const CTA_COLORS = ['#3D4DF3', '#F84A25', '#FFE733'];
  const CTA_SELECTOR = '.orma-button';
  const ENABLE_CTA_OIL_STAIN = false;
  let activeController = null;
  let activeWipe = null;
  let cursorX = window.innerWidth / 2;
  let cursorY = window.innerHeight / 2;

  window.addEventListener(
    'pointermove',
    (event) => {
      cursorX = event.clientX;
      cursorY = event.clientY;
    },
    { passive: true }
  );

  function pickCtaColor(prevColor) {
    const pool = prevColor
      ? CTA_COLORS.filter((c) => c !== prevColor)
      : CTA_COLORS;
    return pool[Math.floor(Math.random() * pool.length)];
  }

  function applyCtaHoverColor(btn) {
    const color = pickCtaColor(btn.dataset.ctaLastColor);
    btn.dataset.ctaColor = color;
    btn.dataset.ctaLastColor = color;
    btn.style.setProperty('--cta-bg', color);
    btn.style.setProperty('--cta-color', color === '#FFE733' ? '#333333' : '#ffffff');
  }

  function clearCtaHoverColor(btn) {
    btn.style.removeProperty('--cta-bg');
    btn.style.removeProperty('--cta-color');
    delete btn.dataset.ctaColor;
  }

  function applyTextAccentColor(el, cssVar) {
    const color = pickCtaColor(el.dataset.accentLastColor);
    el.dataset.accentLastColor = color;
    el.style.setProperty(cssVar, color);
  }

  function clearTextAccentColor(el, cssVar) {
    el.style.removeProperty(cssVar);
  }

  function applyArchiveTileHoverColor(tile) {
    const color = pickCtaColor(tile.dataset.tileLastColor);
    tile.dataset.tileLastColor = color;
    tile.style.setProperty('--tile-hover-bg', color);
    tile.style.setProperty('--tile-hover-color', color === '#FFE733' ? '#333333' : '#ffffff');
  }

  function clearArchiveTileHoverColor(tile) {
    tile.style.removeProperty('--tile-hover-color');
  }

  function applyProjectMediaGlowColor(target) {
    const color = pickCtaColor(target.dataset.mediaGlowLastColor);
    target.dataset.mediaGlowLastColor = color;
    target.style.setProperty('--media-glow-color', color);
    target.style.setProperty('--media-glow-ink', color === '#FFE733' ? '#333333' : '#ffffff');
  }

  document.addEventListener('pointerover', (event) => {
    const btn = event.target.closest(CTA_SELECTOR);
    if (btn && !btn.disabled && (!event.relatedTarget || !btn.contains(event.relatedTarget))) {
      applyCtaHoverColor(btn);
    }

    const menuLink = event.target.closest('.site-menu a');
    if (menuLink && (!event.relatedTarget || !menuLink.contains(event.relatedTarget))) {
      applyTextAccentColor(menuLink, '--menu-color');
    }

    const logo = event.target.closest('.site-logo');
    if (logo && (!event.relatedTarget || !logo.contains(event.relatedTarget))) {
      applyTextAccentColor(logo, '--logo-color');
    }

    const uploadCard = event.target.closest('.orma-image--upload');
    if (
      uploadCard &&
      !uploadCard.classList.contains('orma-archive-upload-tile') &&
      (!event.relatedTarget || !uploadCard.contains(event.relatedTarget))
    ) {
      applyTextAccentColor(uploadCard, '--upload-accent');
    }

    const archiveMenuItem = event.target.closest('.orma-archive-menu__item');
    if (archiveMenuItem && (!event.relatedTarget || !archiveMenuItem.contains(event.relatedTarget))) {
      applyTextAccentColor(archiveMenuItem, '--archive-menu-color');
    }

    const breadcrumbLink = event.target.closest('.site-breadcrumb__link');
    if (breadcrumbLink && (!event.relatedTarget || !breadcrumbLink.contains(event.relatedTarget))) {
      applyTextAccentColor(breadcrumbLink, '--breadcrumb-color');
    }

    const projectFilterLink = event.target.closest('.orma-project__filter-link');
    if (projectFilterLink && (!event.relatedTarget || !projectFilterLink.contains(event.relatedTarget))) {
      applyTextAccentColor(projectFilterLink, '--project-filter-color');
    }

    const printCta = event.target.closest('.orma-archive-toolbar__cta');
    if (printCta && (!event.relatedTarget || !printCta.contains(event.relatedTarget))) {
      const toolbar = printCta.closest('[data-archive-toolbar]');
      if (!toolbar || !toolbar.classList.contains('is-print-mode')) {
        applyTextAccentColor(printCta, '--print-cta-color');
      }
    }

    const archiveTile = event.target.closest('.orma-archive-tile, .orma-archive-upload-tile');
    if (
      archiveTile &&
      !archiveTile.classList.contains('is-print-selected') &&
      (!event.relatedTarget || !archiveTile.contains(event.relatedTarget))
    ) {
      applyArchiveTileHoverColor(archiveTile);
    }

    const projectMedia = event.target.closest('.orma-project__image, .orma-video-player');
    if (projectMedia && (!event.relatedTarget || !projectMedia.contains(event.relatedTarget))) {
      applyProjectMediaGlowColor(projectMedia);
    }

    const pdfCta = event.target.closest('.orma-pdf-viewer__open-cta, .orma-pdf-viewer__arrow');
    if (pdfCta && !pdfCta.disabled && (!event.relatedTarget || !pdfCta.contains(event.relatedTarget))) {
      const pdfViewer = pdfCta.closest('.orma-pdf-viewer');
      if (pdfViewer) {
        applyProjectMediaGlowColor(pdfViewer);
      }
    }
  });

  document.addEventListener('pointerout', (event) => {
    const btn = event.target.closest(CTA_SELECTOR);
    if (btn && (!event.relatedTarget || !btn.contains(event.relatedTarget))) {
      clearCtaHoverColor(btn);
    }

    const menuLink = event.target.closest('.site-menu a');
    if (menuLink && (!event.relatedTarget || !menuLink.contains(event.relatedTarget))) {
      clearTextAccentColor(menuLink, '--menu-color');
    }

    const logo = event.target.closest('.site-logo');
    if (logo && (!event.relatedTarget || !logo.contains(event.relatedTarget))) {
      clearTextAccentColor(logo, '--logo-color');
    }

    const uploadCard = event.target.closest('.orma-image--upload');
    if (uploadCard && (!event.relatedTarget || !uploadCard.contains(event.relatedTarget))) {
      clearTextAccentColor(uploadCard, '--upload-accent');
    }

    const archiveMenuItem = event.target.closest('.orma-archive-menu__item');
    if (archiveMenuItem && (!event.relatedTarget || !archiveMenuItem.contains(event.relatedTarget))) {
      clearTextAccentColor(archiveMenuItem, '--archive-menu-color');
    }

    const breadcrumbLink = event.target.closest('.site-breadcrumb__link');
    if (breadcrumbLink && (!event.relatedTarget || !breadcrumbLink.contains(event.relatedTarget))) {
      clearTextAccentColor(breadcrumbLink, '--breadcrumb-color');
    }

    const projectFilterLink = event.target.closest('.orma-project__filter-link');
    if (projectFilterLink && (!event.relatedTarget || !projectFilterLink.contains(event.relatedTarget))) {
      clearTextAccentColor(projectFilterLink, '--project-filter-color');
    }

    const printCta = event.target.closest('.orma-archive-toolbar__cta');
    if (printCta && (!event.relatedTarget || !printCta.contains(event.relatedTarget))) {
      clearTextAccentColor(printCta, '--print-cta-color');
    }

    const archiveTile = event.target.closest('.orma-archive-tile, .orma-archive-upload-tile');
    if (archiveTile && (!event.relatedTarget || !archiveTile.contains(event.relatedTarget))) {
      clearArchiveTileHoverColor(archiveTile);
    }
  });

  function clearAllStaleAccents() {
    document.querySelectorAll('.site-menu a').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--menu-color');
      }
    });
    document.querySelectorAll('.site-logo').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--logo-color');
      }
    });
    document.querySelectorAll(CTA_SELECTOR).forEach((el) => {
      if (!el.matches(':hover') || el.disabled) {
        clearCtaHoverColor(el);
      }
    });
    document.querySelectorAll('.orma-image--upload').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--upload-accent');
      }
    });
    document.querySelectorAll('.orma-archive-menu__item').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--archive-menu-color');
      }
    });
    document.querySelectorAll('.site-breadcrumb__link').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--breadcrumb-color');
      }
    });
    document.querySelectorAll('.orma-project__filter-link').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--project-filter-color');
      }
    });
    document.querySelectorAll('.orma-archive-toolbar__cta').forEach((el) => {
      if (!el.matches(':hover')) {
        clearTextAccentColor(el, '--print-cta-color');
      }
    });
    document.querySelectorAll('.orma-archive-tile, .orma-archive-upload-tile').forEach((el) => {
      if (!el.matches(':hover')) {
        clearArchiveTileHoverColor(el);
      }
    });
  }

  window.addEventListener('blur', clearAllStaleAccents);
  window.addEventListener('focus', clearAllStaleAccents);
  document.addEventListener('visibilitychange', clearAllStaleAccents);

  document.addEventListener('focusin', (event) => {
    const btn = event.target.closest(CTA_SELECTOR);
    if (btn && !btn.disabled && btn.matches(':focus-visible') && !btn.dataset.ctaColor) {
      applyCtaHoverColor(btn);
    }

    const menuLink = event.target.closest('.site-menu a');
    if (menuLink && menuLink.matches(':focus-visible')) {
      applyTextAccentColor(menuLink, '--menu-color');
    }

    const logo = event.target.closest('.site-logo');
    if (logo && logo.matches(':focus-visible')) {
      applyTextAccentColor(logo, '--logo-color');
    }

    const uploadCard = event.target.closest('.orma-image--upload');
    if (
      uploadCard &&
      !uploadCard.classList.contains('orma-archive-upload-tile') &&
      event.target.matches(':focus-visible')
    ) {
      applyTextAccentColor(uploadCard, '--upload-accent');
    }

    const archiveMenuItem = event.target.closest('.orma-archive-menu__item');
    if (archiveMenuItem && archiveMenuItem.matches(':focus-visible')) {
      applyTextAccentColor(archiveMenuItem, '--archive-menu-color');
    }

    const breadcrumbLink = event.target.closest('.site-breadcrumb__link');
    if (breadcrumbLink && breadcrumbLink.matches(':focus-visible')) {
      applyTextAccentColor(breadcrumbLink, '--breadcrumb-color');
    }

    const projectFilterLink = event.target.closest('.orma-project__filter-link');
    if (projectFilterLink && projectFilterLink.matches(':focus-visible')) {
      applyTextAccentColor(projectFilterLink, '--project-filter-color');
    }

    const printCta = event.target.closest('.orma-archive-toolbar__cta');
    if (printCta && printCta.matches(':focus-visible')) {
      const toolbar = printCta.closest('[data-archive-toolbar]');
      if (!toolbar || !toolbar.classList.contains('is-print-mode')) {
        applyTextAccentColor(printCta, '--print-cta-color');
      }
    }

    const archiveTile = event.target.closest('.orma-archive-tile, .orma-archive-upload-tile');
    if (archiveTile && event.target.matches(':focus-visible')) {
      applyArchiveTileHoverColor(archiveTile);
    }

    const pdfCta = event.target.closest('.orma-pdf-viewer__open-cta, .orma-pdf-viewer__arrow');
    if (pdfCta && !pdfCta.disabled && pdfCta.matches(':focus-visible')) {
      const pdfViewer = pdfCta.closest('.orma-pdf-viewer');
      if (pdfViewer) {
        applyProjectMediaGlowColor(pdfViewer);
      }
    }
  });

  document.addEventListener('focusout', (event) => {
    const btn = event.target.closest(CTA_SELECTOR);
    if (btn && !btn.matches(':hover')) {
      clearCtaHoverColor(btn);
    }

    const menuLink = event.target.closest('.site-menu a');
    if (menuLink && !menuLink.matches(':hover')) {
      clearTextAccentColor(menuLink, '--menu-color');
    }

    const logo = event.target.closest('.site-logo');
    if (logo && !logo.matches(':hover')) {
      clearTextAccentColor(logo, '--logo-color');
    }

    const uploadCard = event.target.closest('.orma-image--upload');
    if (uploadCard && !uploadCard.matches(':hover')) {
      clearTextAccentColor(uploadCard, '--upload-accent');
    }

    const archiveMenuItem = event.target.closest('.orma-archive-menu__item');
    if (archiveMenuItem && !archiveMenuItem.matches(':hover')) {
      clearTextAccentColor(archiveMenuItem, '--archive-menu-color');
    }

    const breadcrumbLink = event.target.closest('.site-breadcrumb__link');
    if (breadcrumbLink && !breadcrumbLink.matches(':hover')) {
      clearTextAccentColor(breadcrumbLink, '--breadcrumb-color');
    }

    const projectFilterLink = event.target.closest('.orma-project__filter-link');
    if (projectFilterLink && !projectFilterLink.matches(':hover')) {
      clearTextAccentColor(projectFilterLink, '--project-filter-color');
    }

    const printCta = event.target.closest('.orma-archive-toolbar__cta');
    if (printCta && !printCta.matches(':hover')) {
      clearTextAccentColor(printCta, '--print-cta-color');
    }

    const archiveTile = event.target.closest('.orma-archive-tile, .orma-archive-upload-tile');
    if (archiveTile && !archiveTile.matches(':hover')) {
      clearArchiveTileHoverColor(archiveTile);
    }
  });

  function normalizePath(url) {
    const path = url.pathname.replace(/\/+$/, '');
    return path || '/';
  }

  let navTrail = [];

  function getPageTitleFromDoc(doc, url) {
    const main = doc.querySelector('main.site-main');
    if (main && main.dataset.pageTitle) {
      return main.dataset.pageTitle.trim();
    }
    const rawTitle = (doc.title || '').split('—')[0].trim();
    if (rawTitle) {
      return rawTitle;
    }
    const path = normalizePath(url);
    return path === '/' ? 'ORMA' : path.slice(1).split('/').pop();
  }

  function getTrailFromDoc(doc, url) {
    const breadcrumbNav = doc.querySelector('.site-breadcrumb');
    if (breadcrumbNav && breadcrumbNav.hasAttribute('hidden')) {
      return [];
    }

    const links = doc.querySelectorAll('.site-breadcrumb__link');
    const items = [];
    links.forEach((link) => {
      const title = (link.getAttribute('aria-label') || link.textContent || '').trim();
      const rawHref = link.getAttribute('href') || url.href;
      if (!title) {
        return;
      }
      try {
        const resolved = new URL(rawHref, window.location.origin);
        items.push({
          path: normalizePath(resolved),
          href: resolved.href,
          title,
        });
      } catch {
        // ignore invalid href
      }
    });

    if (items.length > 0) {
      return items;
    }

    return [
      {
        path: normalizePath(url),
        href: url.href,
        title: getPageTitleFromDoc(doc, url),
      },
    ];
  }

  const BREADCRUMB_CHAR_DELAY_MS = 85;
  const BREADCRUMB_SEP_PAUSE_MS = 120;
  let breadcrumbTypeTimers = [];

  function clearBreadcrumbTypeTimers() {
    breadcrumbTypeTimers.forEach((id) => window.clearTimeout(id));
    breadcrumbTypeTimers = [];
  }

  function renderBreadcrumb(trail, { animateFromIndex = -1, animateErase = false } = {}) {
    const nav = document.querySelector('.site-breadcrumb');
    const list = nav ? nav.querySelector('.site-breadcrumb__list') : null;
    if (!list) {
      return;
    }

    clearBreadcrumbTypeTimers();

    const prefersReducedMotion =
      window.matchMedia &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const separator = (nav.dataset.separator || '>').trim() || '>';

    if (prefersReducedMotion || (animateFromIndex < 0 && !animateErase)) {
      list.textContent = '';
      trail.forEach((item, index) => {
        if (index > 0) {
          const sepLi = document.createElement('li');
          sepLi.className = 'site-breadcrumb__sep';
          sepLi.setAttribute('aria-hidden', 'true');
          sepLi.textContent = separator;
          list.appendChild(sepLi);
        }

        const li = document.createElement('li');
        li.className = 'site-breadcrumb__item';

        const link = document.createElement('a');
        link.className = 'site-breadcrumb__link';
        link.href = item.href;
        link.setAttribute('aria-label', item.title);
        link.textContent = item.title;
        if (index === trail.length - 1) {
          link.setAttribute('aria-current', 'page');
        }

        li.appendChild(link);
        list.appendChild(li);
      });
      nav.hidden = trail.length === 0;
      return;
    }

    if (trail.length > 0) {
      nav.hidden = false;
    }

    const prefixLen = animateFromIndex >= 0 ? animateFromIndex : trail.length;
    const keepLeadingSeparator = prefixLen > 0 && trail.length > prefixLen;
    const keepDomCount =
      prefixLen === 0
        ? 0
        : keepLeadingSeparator
          ? prefixLen * 2
          : prefixLen * 2 - 1;
    const existingChildren = Array.from(list.children);
    const canKeepExistingPrefix =
      animateErase && existingChildren.length >= keepDomCount;

    let elapsed = 40;

    if (canKeepExistingPrefix) {
      // Update aria-current on kept prefix links
      for (let i = 0; i < prefixLen; i += 1) {
        const domIndex = i === 0 ? 0 : i * 2;
        const link = existingChildren[domIndex]?.querySelector('.site-breadcrumb__link');
        if (link) {
          if (i === trail.length - 1) {
            link.setAttribute('aria-current', 'page');
          } else {
            link.removeAttribute('aria-current');
          }
        }
      }

      // Erase any extra tail nodes from right to left like a typewriter backspace
      const tailNodes = existingChildren.slice(keepDomCount).reverse();
      tailNodes.forEach((node) => {
        node.style.pointerEvents = 'none';
        const isSep = node.classList.contains('site-breadcrumb__sep');
        const textEl = node.querySelector('.site-breadcrumb__link') || node;
        const chars = Array.from(textEl.textContent || '');

        if (chars.length === 0) {
          node.remove();
          return;
        }

        if (isSep) {
          elapsed += BREADCRUMB_SEP_PAUSE_MS;
        }

        for (let len = chars.length - 1; len >= 0; len -= 1) {
          const slice = chars.slice(0, len).join('');
          const timerId = window.setTimeout(() => {
            if (!node.isConnected) {
              return;
            }
            if (len === 0) {
              node.remove();
            } else {
              textEl.textContent = slice;
            }
          }, elapsed);
          breadcrumbTypeTimers.push(timerId);
          elapsed += BREADCRUMB_CHAR_DELAY_MS;
        }
      });
    } else {
      // Rebuild prefix immediately
      list.textContent = '';
      for (let i = 0; i < prefixLen; i += 1) {
        const item = trail[i];
        if (i > 0) {
          const sepLi = document.createElement('li');
          sepLi.className = 'site-breadcrumb__sep';
          sepLi.setAttribute('aria-hidden', 'true');
          sepLi.textContent = separator;
          list.appendChild(sepLi);
        }

        const li = document.createElement('li');
        li.className = 'site-breadcrumb__item';

        const link = document.createElement('a');
        link.className = 'site-breadcrumb__link';
        link.href = item.href;
        link.setAttribute('aria-label', item.title);
        link.textContent = item.title;
        if (i === trail.length - 1) {
          link.setAttribute('aria-current', 'page');
        }

        li.appendChild(link);
        list.appendChild(li);
      }
    }

    // Type out any newly added items from left to right
    if (trail.length > prefixLen) {
      const appendNewItems = () => {
        if (!list.isConnected) {
          return;
        }
        const typeSteps = [];
        for (let index = prefixLen; index < trail.length; index += 1) {
          const item = trail[index];
          const reuseLeadingSeparator =
            keepLeadingSeparator && canKeepExistingPrefix && index === prefixLen;
          if (index > 0 && !reuseLeadingSeparator) {
            const sepLi = document.createElement('li');
            sepLi.className = 'site-breadcrumb__sep';
            sepLi.setAttribute('aria-hidden', 'true');
            sepLi.textContent = '';
            list.appendChild(sepLi);
            typeSteps.push({ el: sepLi, text: separator, isSep: true });
          }

          const li = document.createElement('li');
          li.className = 'site-breadcrumb__item';

          const link = document.createElement('a');
          link.className = 'site-breadcrumb__link';
          link.href = item.href;
          link.setAttribute('aria-label', item.title);
          link.textContent = '';
          if (index === trail.length - 1) {
            link.setAttribute('aria-current', 'page');
          }

          li.appendChild(link);
          list.appendChild(li);
          typeSteps.push({ el: link, text: item.title, isSep: false });
        }

        let typeOffset = 0;
        typeSteps.forEach((step) => {
          const chars = Array.from(step.text);
          chars.forEach((_, charIndex) => {
            const slice = chars.slice(0, charIndex + 1).join('');
            const timerId = window.setTimeout(() => {
              if (step.el.isConnected) {
                step.el.textContent = slice;
              }
            }, typeOffset);
            breadcrumbTypeTimers.push(timerId);
            typeOffset += BREADCRUMB_CHAR_DELAY_MS;
          });
          if (step.isSep) {
            typeOffset += BREADCRUMB_SEP_PAUSE_MS;
          }
        });
      };

      const startTimer = window.setTimeout(appendNewItems, elapsed);
      breadcrumbTypeTimers.push(startTimer);
    } else if (trail.length === 0) {
      if (canKeepExistingPrefix && existingChildren.length > 0) {
        const hideTimer = window.setTimeout(() => {
          if (nav.isConnected) {
            nav.hidden = true;
          }
        }, elapsed);
        breadcrumbTypeTimers.push(hideTimer);
      } else {
        nav.hidden = true;
      }
    }
  }

  function isOpaqueBackgroundColor(bg) {
    if (!bg || bg === 'transparent') {
      return false;
    }
    const match = bg.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)$/);
    if (!match) {
      return false;
    }
    const alpha = match[4] === undefined ? 1 : parseFloat(match[4]);
    return alpha > 0.5;
  }

  function isOrmaDarkBackgroundColor(bg) {
    if (!bg) {
      return false;
    }
    const match = bg.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)$/);
    if (!match) {
      return false;
    }
    const r = parseInt(match[1], 10);
    const g = parseInt(match[2], 10);
    const b = parseInt(match[3], 10);
    const alpha = match[4] === undefined ? 1 : parseFloat(match[4]);
    return r === 51 && g === 51 && b === 51 && alpha > 0.5;
  }

  function updateBreadcrumbContrast() {
    const nav = document.querySelector('.site-breadcrumb');
    if (!nav) {
      return;
    }

    const navRect = nav.getBoundingClientRect();
    const offsetX = Math.min(Math.max(navRect.width / 2, 10), 40);
    const offsetY = Math.max(navRect.height / 2, 6);
    const viewX = Math.min(window.innerWidth - 1, Math.max(0, navRect.left + offsetX));
    const viewY = navRect.top + offsetY;
    const darkSelector = '.orma-page-opening, .orma-section--dark, .site-footer';

    let isOnDark = false;

    if (viewY >= 0 && viewY < window.innerHeight) {
      const stack = document.elementsFromPoint(viewX, viewY);
      for (const el of stack) {
        if (
          el === nav ||
          nav.contains(el) ||
          el.closest('.site-header') ||
          el === document.documentElement
        ) {
          continue;
        }
        if (el.matches(darkSelector)) {
          isOnDark = true;
          break;
        }
        const bg = window.getComputedStyle(el).backgroundColor;
        if (isOrmaDarkBackgroundColor(bg)) {
          isOnDark = true;
          break;
        }
        if (isOpaqueBackgroundColor(bg)) {
          isOnDark = false;
          break;
        }
      }
    } else {
      const docX = navRect.left + window.scrollX + offsetX;
      const docY = navRect.top + window.scrollY + offsetY;
      const darkElements = document.querySelectorAll(darkSelector);
      for (const el of darkElements) {
        const rect = el.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) {
          continue;
        }
        const top = rect.top + window.scrollY;
        const bottom = rect.bottom + window.scrollY;
        const left = rect.left + window.scrollX;
        const right = rect.right + window.scrollX;
        if (docY >= top && docY <= bottom && docX >= left && docX <= right) {
          isOnDark = true;
          break;
        }
      }
    }

    nav.dataset.contrastReady = '1';
    nav.classList.toggle('is-on-dark', isOnDark);
  }

  function initBreadcrumb() {
    const currentUrl = new URL(window.location.href);
    navTrail = getTrailFromDoc(document, currentUrl);
    renderBreadcrumb(navTrail, { animateFromIndex: navTrail.length - 1 });
    updateBreadcrumbContrast();

    try {
      window.history.replaceState(
        { ...(window.history.state || {}), url: currentUrl.href },
        '',
        currentUrl.href
      );
    } catch {
      // ignore history errors
    }
  }

  initBreadcrumb();
  window.addEventListener('resize', updateBreadcrumbContrast, { passive: true });
  window.addEventListener('load', updateBreadcrumbContrast, { passive: true });

  function syncHeaderFromDoc(doc) {
    const currentLogo = document.querySelector('.site-logo');
    const nextLogo = doc.querySelector('.site-logo');
    if (currentLogo && nextLogo) {
      const isHome = nextLogo.classList.contains('is-home');
      currentLogo.classList.toggle('is-home', isHome);
      if (isHome) {
        currentLogo.setAttribute('aria-current', 'page');
      } else {
        currentLogo.removeAttribute('aria-current');
      }
    }

    const nextActivePaths = new Set();
    doc.querySelectorAll('.site-menu a.is-active').forEach((link) => {
      try {
        nextActivePaths.add(normalizePath(new URL(link.href, window.location.origin)));
      } catch {
        // ignore invalid href
      }
    });

    document.querySelectorAll('.site-menu a').forEach((link) => {
      try {
        const path = normalizePath(new URL(link.href, window.location.origin));
        const isActive = nextActivePaths.has(path);
        link.classList.toggle('is-active', isActive);
        if (isActive) {
          link.setAttribute('aria-current', 'page');
        } else {
          link.removeAttribute('aria-current');
        }
      } catch {
        // ignore invalid href
      }
    });
  }

  function optimisticHeaderUpdate(targetUrl) {
    const targetPath = normalizePath(targetUrl);
    const logo = document.querySelector('.site-logo');

    if (logo) {
      const logoPath = normalizePath(new URL(logo.href, window.location.origin));
      const isHome = targetPath === logoPath;
      logo.classList.toggle('is-home', isHome);
      if (isHome) {
        logo.setAttribute('aria-current', 'page');
      } else {
        logo.removeAttribute('aria-current');
      }
    }

    document.querySelectorAll('.site-menu a').forEach((link) => {
      const linkPath = normalizePath(new URL(link.href, window.location.origin));
      const isActive =
        targetPath === linkPath ||
        (linkPath !== '/' && targetPath.startsWith(`${linkPath}/`));
      link.classList.toggle('is-active', isActive);
      if (isActive) {
        link.setAttribute('aria-current', 'page');
      } else {
        link.removeAttribute('aria-current');
      }
    });
  }

  function maxRadiusFrom(x, y) {
    const dx = Math.max(x, window.innerWidth - x);
    const dy = Math.max(y, window.innerHeight - y);
    return Math.hypot(dx, dy) + 32;
  }

  function animateCircle(el, { fromRadius, toRadius, duration, ease, getCenter }) {
    return new Promise((resolve) => {
      const start = performance.now();

      function step(now) {
        if (!el.isConnected) {
          resolve();
          return;
        }
        const t = Math.min(1, (now - start) / duration);
        const eased = ease(t);
        const radius = fromRadius + (toRadius - fromRadius) * eased;
        const { x, y } = getCenter();
        el.style.clipPath = `circle(${Math.max(0, radius).toFixed(1)}px at ${x.toFixed(1)}px ${y.toFixed(1)}px)`;

        if (t < 1) {
          requestAnimationFrame(step);
        } else {
          resolve();
        }
      }

      requestAnimationFrame(step);
    });
  }

  const easeOutQuart = (t) => 1 - Math.pow(1 - t, 4);
  const easeInOutCubic = (t) =>
    t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;

  async function fetchDocument(url, signal) {
    const response = await fetch(url.href, {
      signal,
      headers: { 'X-Requested-With': 'orma-nav' },
    });

    if (!response.ok) {
      return null;
    }

    const html = await response.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const nextMain = doc.querySelector('main.site-main');
    if (!nextMain) {
      return null;
    }

    return { doc, nextMain };
  }

  function applyDocument(url, { doc, nextMain }, push) {
    const currentMain = document.querySelector('main.site-main');
    if (!currentMain) {
      window.location.href = url.href;
      return false;
    }

    const prevTrail = navTrail;
    navTrail = getTrailFromDoc(doc, url);

    const currentBreadcrumb = document.querySelector('.site-breadcrumb');
    const nextBreadcrumb = doc.querySelector('.site-breadcrumb');
    if (currentBreadcrumb && nextBreadcrumb && nextBreadcrumb.dataset.separator) {
      currentBreadcrumb.dataset.separator = nextBreadcrumb.dataset.separator;
    }

    let commonPrefixLen = 0;
    while (
      commonPrefixLen < prevTrail.length &&
      commonPrefixLen < navTrail.length &&
      prevTrail[commonPrefixLen].path === navTrail[commonPrefixLen].path
    ) {
      commonPrefixLen += 1;
    }
    const shouldErase = prevTrail.length > commonPrefixLen;
    const shouldType = navTrail.length > commonPrefixLen;
    const animateFromIndex = shouldErase || shouldType ? commonPrefixLen : -1;

    currentMain.replaceWith(nextMain);
    document.title = doc.title;
    syncHeaderFromDoc(doc);
    renderBreadcrumb(navTrail, { animateFromIndex, animateErase: shouldErase });
    updateBreadcrumbContrast();
    window.dispatchEvent(new CustomEvent('orma:navigate'));

    if (push) {
      window.history.pushState({ url: url.href }, '', url.href);
    }

    if (url.hash) {
      const target = document.getElementById(url.hash.slice(1));
      if (target) {
        target.scrollIntoView();
        return true;
      }
    }
    window.scrollTo(0, 0);
    return true;
  }

  async function navigate(url, { push = true } = {}) {
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    optimisticHeaderUpdate(url);

    try {
      const result = await fetchDocument(url, activeController.signal);
      if (!result) {
        window.location.href = url.href;
        return;
      }
      applyDocument(url, result, push);
    } catch (error) {
      if (error.name === 'AbortError') {
        return;
      }
      window.location.href = url.href;
    }
  }

  async function navigateWithCtaWipe(url, color, originX, originY) {
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    if (activeWipe && activeWipe.isConnected) {
      activeWipe.remove();
    }

    const wipe = document.createElement('div');
    wipe.className = 'orma-cta-wipe';
    wipe.style.backgroundColor = color;
    wipe.style.clipPath = `circle(0px at ${originX}px ${originY}px)`;
    document.body.appendChild(wipe);
    activeWipe = wipe;

    const expandRadius = maxRadiusFrom(originX, originY);

    const expandPromise = animateCircle(wipe, {
      fromRadius: 0,
      toRadius: expandRadius,
      duration: 520,
      ease: easeOutQuart,
      getCenter: () => ({ x: originX, y: originY }),
    });

    const fetchPromise = fetchDocument(url, activeController.signal).catch((err) => {
      if (err.name === 'AbortError') {
        return 'aborted';
      }
      return null;
    });

    const [, result] = await Promise.all([expandPromise, fetchPromise]);

    if (result === 'aborted') {
      wipe.remove();
      return;
    }

    if (!result) {
      window.location.href = url.href;
      return;
    }

    // Swap the new page underneath the solid color overlay
    applyDocument(url, result, true);

    // Brief hold at full color, then absorb into the live cursor position
    await new Promise((r) => setTimeout(r, 70));

    const shrinkStartRadius = maxRadiusFrom(cursorX, cursorY);
    await animateCircle(wipe, {
      fromRadius: shrinkStartRadius,
      toRadius: 0,
      duration: 560,
      ease: easeInOutCubic,
      getCenter: () => ({ x: cursorX, y: cursorY }),
    });

    wipe.remove();
    if (activeWipe === wipe) {
      activeWipe = null;
    }
  }

  const typewriterTimers = new WeakMap();

  function clearTypewriterTimers(el) {
    const timers = typewriterTimers.get(el);
    if (timers) {
      timers.forEach((id) => window.clearTimeout(id));
      typewriterTimers.delete(el);
    }
  }

  function typewriterSwap(el, nextText, { prop = 'textContent', charDelay = 42, pauseMs = 60 } = {}) {
    if (!el) return;
    clearTypewriterTimers(el);

    const currentText = String(el[prop] || '');
    const targetText = String(nextText || '');
    if (currentText === targetText) {
      return;
    }

    const prefersReducedMotion =
      window.matchMedia &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) {
      el[prop] = targetText;
      return;
    }

    const timers = [];
    const currentChars = Array.from(currentText);
    const targetChars = Array.from(targetText);
    let elapsed = 0;

    for (let len = currentChars.length - 1; len >= 0; len -= 1) {
      const slice = currentChars.slice(0, len).join('');
      elapsed += charDelay;
      timers.push(
        window.setTimeout(() => {
          if (el.isConnected) {
            el[prop] = slice;
          }
        }, elapsed)
      );
    }

    if (currentChars.length > 0 && targetChars.length > 0) {
      elapsed += pauseMs;
    }

    for (let len = 1; len <= targetChars.length; len += 1) {
      const slice = targetChars.slice(0, len).join('');
      elapsed += charDelay;
      timers.push(
        window.setTimeout(() => {
          if (el.isConnected) {
            el[prop] = slice;
          }
        }, elapsed)
      );
    }

    typewriterTimers.set(el, timers);
  }

  let printCollectionSelected = [];

  function syncPrintCollectionUI({ animateLabel = true } = {}) {
    const toolbar = document.querySelector('[data-archive-toolbar]');
    const grid = document.querySelector('.orma-archive-grid');
    if (!toolbar || !grid) {
      return;
    }

    const isActive = toolbar.classList.contains('is-print-mode');
    const actionsEl = toolbar.querySelector('[data-print-collection-actions]');
    const startBtn = document.querySelector('[data-print-collection-start]');
    const toggleBtn = toolbar.querySelector('[data-print-collection-toggle]');
    const cancelBtn = toolbar.querySelector('[data-print-collection-cancel]');
    const labelEl = toolbar.querySelector('[data-print-collection-label]');
    const listEl = toolbar.querySelector('[data-print-collection-list]');
    const count = printCollectionSelected.length;

    if (actionsEl) {
      actionsEl.hidden = !isActive;
    }

    if (startBtn) {
      startBtn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    }

    if (toggleBtn) {
      toggleBtn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
    }

    if (cancelBtn) {
      cancelBtn.hidden = !isActive;
    }

    if (labelEl) {
      if (isActive) {
        const nextLabel = count === 0 ? 'SELEZIONA I PROGETTI' : 'STAMPA RACCOLTA';
        if (labelEl.dataset.targetLabel !== nextLabel) {
          labelEl.dataset.targetLabel = nextLabel;
          if (animateLabel) {
            typewriterSwap(labelEl, nextLabel, { prop: 'textContent', charDelay: 38, pauseMs: 60 });
          } else {
            clearTypewriterTimers(labelEl);
            labelEl.textContent = nextLabel;
          }
        }
      } else {
        clearTypewriterTimers(labelEl);
        delete labelEl.dataset.targetLabel;
        labelEl.textContent = '';
      }
    }

    if (listEl) {
      listEl.textContent = '';
      if (isActive && count > 0) {
        printCollectionSelected.forEach((item, idx) => {
          if (idx > 0) {
            const sep = document.createElement('span');
            sep.className = 'orma-archive-toolbar__selected-sep';
            sep.setAttribute('aria-hidden', 'true');
            sep.textContent = '+';
            listEl.appendChild(sep);
          }
          const name = document.createElement('span');
          name.className = 'orma-archive-toolbar__selected-item';
          name.textContent = item.title;
          listEl.appendChild(name);
        });
        listEl.scrollLeft = listEl.scrollWidth;
      }
    }

    grid.querySelectorAll('.orma-archive-tile').forEach((tile) => {
      const slug = tile.dataset.slug || '';
      const idx = isActive && slug
        ? printCollectionSelected.findIndex((entry) => entry.slug === slug)
        : -1;
      const meta = tile.querySelector('.orma-archive-tile__meta');
      if (idx !== -1) {
        tile.classList.add('is-print-selected');
        if (meta) {
          meta.dataset.printOrder = String(idx + 1).padStart(2, '0');
        }
      } else {
        tile.classList.remove('is-print-selected');
        tile.style.removeProperty('--tile-selected-bg');
        tile.style.removeProperty('--tile-selected-color');
        if (meta) {
          delete meta.dataset.printOrder;
        }
      }
    });
  }

  function exitPrintCollectionMode() {
    printCollectionSelected = [];
    const toolbar = document.querySelector('[data-archive-toolbar]');
    const grid = document.querySelector('.orma-archive-grid');
    if (toolbar) {
      toolbar.classList.remove('is-print-mode');
    }
    if (grid) {
      grid.classList.remove('is-print-mode');
    }
    syncPrintCollectionUI();
  }

  document.addEventListener('click', (event) => {
    const startBtn = event.target.closest('[data-print-collection-start]');
    if (startBtn) {
      event.preventDefault();
      const toolbar = document.querySelector('[data-archive-toolbar]');
      const grid = document.querySelector('.orma-archive-grid');
      if (!toolbar || !grid || toolbar.classList.contains('is-print-mode')) return;

      const startTile = startBtn.closest('.orma-archive-print-tile');
      const barColor =
        (startTile && startTile.style.getPropertyValue('--tile-hover-bg').trim()) ||
        (startTile && startTile.dataset.tileLastColor) ||
        pickCtaColor();
      const barInk = barColor === '#FFE733' ? '#333333' : '#ffffff';
      toolbar.style.setProperty('--print-bar-bg', barColor);
      toolbar.style.setProperty('--print-bar-ink', barInk);
      if (startTile) {
        clearArchiveTileHoverColor(startTile);
      }

      printCollectionSelected = [];
      toolbar.classList.add('is-print-mode');
      grid.classList.add('is-print-mode');
      syncPrintCollectionUI();
      return;
    }

    const toggleBtn = event.target.closest('[data-print-collection-toggle]');
    if (toggleBtn) {
      event.preventDefault();
      const toolbar = document.querySelector('[data-archive-toolbar]');
      const grid = document.querySelector('.orma-archive-grid');
      if (!toolbar || !grid) return;

      const isActive = toolbar.classList.contains('is-print-mode');
      if (!isActive) {
        const barColor =
          toggleBtn.style.getPropertyValue('--print-cta-color').trim() ||
          toggleBtn.dataset.accentLastColor ||
          pickCtaColor();
        const barInk = barColor === '#FFE733' ? '#333333' : '#ffffff';
        toolbar.style.setProperty('--print-bar-bg', barColor);
        toolbar.style.setProperty('--print-bar-ink', barInk);
        clearTextAccentColor(toggleBtn, '--print-cta-color');

        printCollectionSelected = [];
        toolbar.classList.add('is-print-mode');
        grid.classList.add('is-print-mode');
        syncPrintCollectionUI();
        return;
      }

      if (printCollectionSelected.length > 0) {
        const baseUrl = toggleBtn.dataset.printUrl || '/archivio/raccolta-stampata';
        const slugs = printCollectionSelected.map((entry) => entry.slug);
        const targetUrl = `${baseUrl}?progetti=${encodeURIComponent(slugs.join(','))}`;
        window.open(targetUrl, '_blank', 'noopener');
      }
      exitPrintCollectionMode();
      return;
    }

    const cancelBtn = event.target.closest('[data-print-collection-cancel]');
    if (cancelBtn) {
      event.preventDefault();
      exitPrintCollectionMode();
      return;
    }

    const tile = event.target.closest('.orma-archive-grid.is-print-mode .orma-archive-tile');
    if (tile) {
      event.preventDefault();
      event.stopPropagation();
      const slug = tile.dataset.slug || '';
      if (!slug) return;
      const existingIdx = printCollectionSelected.findIndex((entry) => entry.slug === slug);
      if (existingIdx !== -1) {
        printCollectionSelected.splice(existingIdx, 1);
      } else {
        const titleEl = tile.querySelector('.orma-archive-tile__title');
        const title = (titleEl ? titleEl.textContent : slug).trim() || slug;
        const currentBg =
          tile.style.getPropertyValue('--tile-hover-bg').trim() ||
          pickCtaColor(tile.dataset.tileLastColor);
        const currentInk = currentBg === '#FFE733' ? '#333333' : '#ffffff';
        tile.style.setProperty('--tile-selected-bg', currentBg);
        tile.style.setProperty('--tile-selected-color', currentInk);
        printCollectionSelected.push({ slug, title });
      }
      syncPrintCollectionUI();
      return;
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      const toolbar = document.querySelector('[data-archive-toolbar].is-print-mode');
      if (toolbar) {
        event.preventDefault();
        exitPrintCollectionMode();
      }
    }
  });

  window.addEventListener('orma:navigate', exitPrintCollectionMode);

  document.addEventListener('click', (event) => {
    if (
      event.defaultPrevented ||
      event.button !== 0 ||
      event.metaKey ||
      event.ctrlKey ||
      event.shiftKey ||
      event.altKey
    ) {
      return;
    }

    const link = event.target.closest('a[href]');
    if (!link) {
      return;
    }

    if (link.closest('.orma-archive-grid.is-print-mode')) {
      return;
    }

    if (
      link.hasAttribute('download') ||
      (link.target && link.target !== '_self')
    ) {
      return;
    }

    let url;
    try {
      url = new URL(link.href, window.location.origin);
    } catch {
      return;
    }

    if (url.origin !== window.location.origin) {
      return;
    }

    if (url.pathname.startsWith('/panel') || url.pathname.startsWith('/media')) {
      return;
    }

    const samePage =
      normalizePath(url) === normalizePath(window.location) &&
      url.search === window.location.search;

    if (samePage) {
      if (!url.hash) {
        event.preventDefault();
        link.blur();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      return;
    }

    event.preventDefault();
    link.blur();

    if (ENABLE_CTA_OIL_STAIN && link.classList.contains('orma-button')) {
      const rect = link.getBoundingClientRect();
      const hasPointerCoords = event.clientX !== 0 || event.clientY !== 0;
      const originX = hasPointerCoords ? event.clientX : rect.left + rect.width / 2;
      const originY = hasPointerCoords ? event.clientY : rect.top + rect.height / 2;
      cursorX = originX;
      cursorY = originY;
      const color = link.dataset.ctaColor || pickCtaColor();
      navigateWithCtaWipe(url, color, originX, originY);
      return;
    }

    navigate(url, { push: true });
  });

  window.addEventListener('popstate', () => {
    navigate(new URL(window.location.href), { push: false });
  });

  function updateArchiveMenuDocked() {
    const menu = document.querySelector('.orma-archive-menu');
    const footer = document.querySelector('.site-footer');
    if (!menu || !footer) {
      return;
    }

    const menuRect = menu.getBoundingClientRect();
    const footerRect = footer.getBoundingClientRect();
    const isTouchingFooter =
      footerRect.top <= menuRect.bottom + 1 &&
      footerRect.top < window.innerHeight - 0.5;

    menu.classList.toggle('is-docked', isTouchingFooter);
  }

  window.addEventListener('scroll', updateArchiveMenuDocked, { passive: true });
  window.addEventListener('resize', updateArchiveMenuDocked, { passive: true });
  window.addEventListener('orma:navigate', () => {
    requestAnimationFrame(() => {
      restoreArchiveFiltersFromUrl();
      updateArchiveMenuDocked();
      updateBreadcrumbContrast();
    });
  });
  updateArchiveMenuDocked();

  const ARCHIVE_FILTER_KEYS = ['aa', 'anno', 'sezione', 'corso'];

  function normalizeArchiveFilterValue(value, key = '') {
    let norm = String(value || '')
      .trim()
      .replace(/\s+/g, ' ')
      .toLowerCase();

    if (key === 'aa') {
      norm = norm.replace(/^(\d{4})\/20(\d{2})$/, '$1/$2');
    } else if (key === 'sezione') {
      norm = norm.replace(/^([a-z])\1+$/, '$1');
    }

    return norm;
  }

  function tileMatchesArchiveFilter(tileValue, filterValue, key) {
    const target = normalizeArchiveFilterValue(filterValue, key);
    if (!target) {
      return true;
    }
    const candidates = String(tileValue || '')
      .split(',')
      .map((part) => normalizeArchiveFilterValue(part, key))
      .filter(Boolean);
    return candidates.includes(target);
  }

  function normalizeArchiveSearchText(value) {
    return String(value || '')
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .replace(/\s+/g, ' ')
      .trim();
  }

  function getArchiveTileSearchText(tile) {
    if (!tile) return '';
    if (tile.dataset.searchIndex === undefined) {
      const titleEl = tile.querySelector('.orma-archive-tile__title');
      const studentsEl = tile.querySelector('.orma-archive-tile__students');
      const parts = [
        titleEl ? titleEl.textContent : '',
        studentsEl ? studentsEl.textContent : '',
        tile.dataset.aa || '',
        tile.dataset.anno || '',
        tile.dataset.sezione || '',
        tile.dataset.corso || '',
      ];
      tile.dataset.searchIndex = normalizeArchiveSearchText(parts.join(' '));
    }
    return tile.dataset.searchIndex;
  }

  function applyArchiveFilters(menu, { syncUrl = true } = {}) {
    const activeMenu = menu || document.querySelector('.orma-archive-menu');
    const searchInput = document.querySelector('[data-archive-search-input]');
    const searchClear = document.querySelector('[data-archive-search-clear]');
    const rawQuery = searchInput ? searchInput.value : '';
    const normQuery = normalizeArchiveSearchText(rawQuery);
    const queryTokens = normQuery ? normQuery.split(' ') : [];

    if (searchClear) {
      searchClear.hidden = rawQuery.trim() === '';
    }

    const activeFilters = {};
    if (activeMenu) {
      ARCHIVE_FILTER_KEYS.forEach((key) => {
        const trigger = activeMenu.querySelector(
          `.orma-archive-menu__bar .orma-archive-menu__item[data-filter="${key}"]`
        );
        const val = trigger && trigger.dataset.selectedValue ? trigger.dataset.selectedValue : '';
        if (val) {
          activeFilters[key] = val;
        }
      });
    }

    const grids = document.querySelectorAll('.orma-archive-grid');
    grids.forEach((grid) => {
      let visibleCount = 0;
      const tiles = grid.querySelectorAll('.orma-archive-tile');
      tiles.forEach((tile) => {
        const matchesFilters = ARCHIVE_FILTER_KEYS.every((key) => {
          if (!activeFilters[key]) {
            return true;
          }
          return tileMatchesArchiveFilter(tile.dataset[key], activeFilters[key], key);
        });
        const matchesSearch =
          queryTokens.length === 0 ||
          queryTokens.every((token) => getArchiveTileSearchText(tile).includes(token));
        const matches = matchesFilters && matchesSearch;
        tile.hidden = !matches;
        if (matches) {
          visibleCount += 1;
        }
      });

      const emptyMsg = grid.querySelector('.orma-archive-grid__empty');
      if (emptyMsg) {
        emptyMsg.hidden = visibleCount > 0 || tiles.length === 0;
      }
    });

    if (syncUrl) {
      try {
        const url = new URL(window.location.href);
        ARCHIVE_FILTER_KEYS.forEach((key) => {
          if (activeFilters[key]) {
            url.searchParams.set(key, activeFilters[key]);
          } else {
            url.searchParams.delete(key);
          }
        });
        if (rawQuery.trim()) {
          url.searchParams.set('q', rawQuery.trim());
        } else {
          url.searchParams.delete('q');
        }
        window.history.replaceState(window.history.state, '', url.toString());
      } catch (err) {
        // Ignore URL update errors
      }
    }

    requestAnimationFrame(updateArchiveMenuDocked);
  }

  function restoreArchiveFiltersFromUrl() {
    const menu = document.querySelector('.orma-archive-menu');
    const searchInput = document.querySelector('[data-archive-search-input]');
    if (!menu && !searchInput) {
      return;
    }

    const params = new URLSearchParams(window.location.search);
    if (searchInput) {
      const rawQuery = params.get('q') || '';
      searchInput.value = rawQuery;
    }

    if (menu) {
      ARCHIVE_FILTER_KEYS.forEach((key) => {
        const rawParam = params.get(key);
        if (!rawParam) {
          return;
        }
        const list = menu.querySelector(`.orma-archive-menu__sublist[data-submenu="${key}"]`);
        const trigger = menu.querySelector(
          `.orma-archive-menu__bar .orma-archive-menu__item[data-filter="${key}"]`
        );
        if (!list || !trigger) {
          return;
        }
        const targetNorm = normalizeArchiveFilterValue(rawParam, key);
        let matchedBtn = null;
        list.querySelectorAll('.orma-archive-menu__item[data-option]').forEach((btn) => {
          const isMatch = normalizeArchiveFilterValue(btn.dataset.option, key) === targetNorm;
          btn.classList.toggle('is-selected', isMatch);
          if (isMatch) {
            matchedBtn = btn;
          }
        });
        if (matchedBtn) {
          trigger.dataset.selectedValue = matchedBtn.dataset.option;
          trigger.textContent = matchedBtn.dataset.option;
          trigger.classList.add('is-selected');
        }
      });

      syncCorsoByAnno(menu);
    }

    applyArchiveFilters(menu, { syncUrl: false });
  }

  document.addEventListener('input', (event) => {
    const searchInput = event.target.closest('[data-archive-search-input]');
    if (!searchInput) return;
    if (searchInput.value !== '') {
      clearTypewriterTimers(searchInput);
      searchInput.placeholder = '';
    }
    applyArchiveFilters(document.querySelector('.orma-archive-menu'));
  });

  document.addEventListener('focusin', (event) => {
    const searchInput = event.target.closest('[data-archive-search-input]');
    if (!searchInput) return;
    if (searchInput.value === '') {
      typewriterSwap(searchInput, '', { prop: 'placeholder', charDelay: 60, pauseMs: 0 });
    }
  });

  document.addEventListener('focusout', (event) => {
    const searchInput = event.target.closest('[data-archive-search-input]');
    if (!searchInput) return;
    if (searchInput.value === '') {
      typewriterSwap(searchInput, 'CERCA', { prop: 'placeholder', charDelay: 60, pauseMs: 0 });
    }
  });

  document.addEventListener('keydown', (event) => {
    const searchInput = event.target.closest('[data-archive-search-input]');
    if (!searchInput) return;
    if (event.key === 'Escape' && searchInput.value !== '') {
      event.preventDefault();
      searchInput.value = '';
      applyArchiveFilters(document.querySelector('.orma-archive-menu'));
    }
  });

  document.addEventListener('click', (event) => {
    const clearBtn = event.target.closest('[data-archive-search-clear]');
    if (!clearBtn) return;
    const searchInput = document.querySelector('[data-archive-search-input]');
    if (searchInput) {
      searchInput.value = '';
      searchInput.focus();
      applyArchiveFilters(document.querySelector('.orma-archive-menu'));
    }
  });

  let cancelPendingSubmenuSwitch = null;

  function syncCorsoByAnno(menu) {
    const corsoList = menu.querySelector('.orma-archive-menu__sublist--corso');
    if (!corsoList) {
      return;
    }

    const annoTrigger = menu.querySelector('.orma-archive-menu__bar .orma-archive-menu__item[data-filter="anno"]');
    const selectedAnno = (annoTrigger && annoTrigger.dataset.selectedValue) || '';

    const visibleItems = [];
    const visibleOptions = new Set();

    corsoList.querySelectorAll('li[data-year]').forEach((li) => {
      const matches = !selectedAnno || li.dataset.year === selectedAnno;
      const btn = li.querySelector('.orma-archive-menu__item[data-option]');
      if (matches) {
        li.removeAttribute('hidden');
        visibleItems.push(li);
        if (btn && btn.dataset.option) {
          visibleOptions.add(btn.dataset.option);
        }
      } else {
        li.setAttribute('hidden', '');
        li.classList.remove('is-sharing-clear-row');
        li.style.removeProperty('grid-row');
        li.style.removeProperty('grid-column');
        if (btn) {
          btn.classList.remove('is-selected');
          btn.setAttribute('tabindex', '-1');
        }
      }
    });

    const visibleCount = visibleItems.length;
    const rows = Math.max(1, Math.ceil(visibleCount / 3));
    const topRowCount = visibleCount === 0 ? 0 : (visibleCount % 3) || 3;

    visibleItems.forEach((li, index) => {
      let row;
      let colSlot;
      if (index < topRowCount) {
        row = 1;
        colSlot = index;
      } else {
        const offset = index - topRowCount;
        row = 2 + Math.floor(offset / 3);
        colSlot = offset % 3;
      }
      li.style.gridRow = String(row);
      li.style.gridColumn = `${colSlot * 4 + 1} / span 4`;
      li.classList.toggle('is-sharing-clear-row', row === rows && colSlot === 2);
    });

    const heightPx = rows * 60;
    menu.style.setProperty('--corso-rows', String(rows));
    if (!corsoList.hasAttribute('hidden')) {
      syncCorsoHeight(menu, corsoList);
    } else {
      menu.style.setProperty('--corso-height', `${heightPx}px`);
    }

    const corsoTrigger = menu.querySelector('.orma-archive-menu__bar .orma-archive-menu__item[data-filter="corso"]');
    if (corsoTrigger && corsoTrigger.dataset.selectedValue && !visibleOptions.has(corsoTrigger.dataset.selectedValue)) {
      delete corsoTrigger.dataset.selectedValue;
      const defaultLabel = corsoTrigger.dataset.defaultLabel || 'CORSO';
      animateFilterLabelSwap(corsoTrigger, defaultLabel, false);
    }
  }

  function syncCorsoHeight(menu, corsoList) {
    if (!menu || !corsoList || corsoList.hasAttribute('hidden')) {
      return;
    }
    const measured = Math.ceil(corsoList.getBoundingClientRect().height);
    if (measured > 0) {
      menu.style.setProperty('--corso-height', `${measured}px`);
    }
  }

  function freezeCorsoLines(list) {
    if (!list || list.hasAttribute('hidden')) {
      return;
    }
    const isMobile = window.matchMedia('(max-width: 768px)').matches;
    list.querySelectorAll('li:not([hidden]) .orma-archive-menu__item[data-option]').forEach((btn) => {
      const fullText = btn.dataset.option || btn.textContent.trim();
      btn.classList.remove('has-frozen-lines');
      if (isMobile) {
        btn.textContent = fullText;
        return;
      }

      const prevTransition = btn.style.transition;
      const prevWght = btn.style.getPropertyValue('--archive-menu-wght');
      btn.style.transition = 'none';
      btn.style.setProperty('--archive-menu-wght', '400');

      const words = fullText.split(/\s+/).filter(Boolean);
      btn.textContent = '';
      const spans = words.map((word, index) => {
        if (index > 0) {
          btn.appendChild(document.createTextNode(' '));
        }
        const span = document.createElement('span');
        span.textContent = word;
        btn.appendChild(span);
        return span;
      });

      const lines = [];
      let currentLine = [];
      let currentTop = null;

      spans.forEach((span) => {
        const top = Math.round(span.getBoundingClientRect().top);
        if (currentTop === null || Math.abs(top - currentTop) <= 2) {
          currentTop = currentTop === null ? top : currentTop;
          currentLine.push(span.textContent);
        } else {
          lines.push(currentLine.join(' '));
          currentLine = [span.textContent];
          currentTop = top;
        }
      });
      if (currentLine.length) {
        lines.push(currentLine.join(' '));
      }

      btn.textContent = '';
      lines.forEach((lineText) => {
        const lineEl = document.createElement('span');
        lineEl.className = 'orma-corso-line';
        lineEl.textContent = lineText;
        btn.appendChild(lineEl);
      });

      btn.classList.add('has-frozen-lines');
      if (prevWght) {
        btn.style.setProperty('--archive-menu-wght', prevWght);
      } else {
        btn.style.removeProperty('--archive-menu-wght');
      }
      void btn.offsetWidth;
      btn.style.transition = prevTransition;
    });
  }

  window.addEventListener(
    'resize',
    () => {
      const corsoList = document.querySelector(
        '.orma-archive-menu.is-submenu-open .orma-archive-menu__sublist--corso'
      );
      if (corsoList) {
        freezeCorsoLines(corsoList);
        const menu = corsoList.closest('.orma-archive-menu');
        if (menu) {
          syncCorsoHeight(menu, corsoList);
        }
      }
    },
    { passive: true }
  );

  function applyArchiveSubmenuState(menu, filterKey) {
    const drawer = menu.querySelector('.orma-archive-menu__drawer');
    if (!drawer) {
      return;
    }

    const targetList = filterKey
      ? drawer.querySelector(`.orma-archive-menu__sublist[data-submenu="${filterKey}"]`)
      : null;
    const isOpen = Boolean(targetList);

    drawer.querySelectorAll('.orma-archive-menu__sublist').forEach((list) => {
      const show = list === targetList;
      if (show) {
        list.classList.remove('is-selecting');
        list.querySelectorAll('li.is-picked').forEach((li) => li.classList.remove('is-picked'));
        if (list.classList.contains('orma-archive-menu__sublist--corso')) {
          syncCorsoByAnno(menu);
        }
        list.removeAttribute('hidden');
        if (list.classList.contains('orma-archive-menu__sublist--corso')) {
          freezeCorsoLines(list);
          syncCorsoHeight(menu, list);
        }
      } else if (isOpen) {
        list.setAttribute('hidden', '');
      }
      list.querySelectorAll('button').forEach((btn) => {
        const li = btn.closest('li');
        if (show && (!li || !li.hasAttribute('hidden'))) {
          btn.removeAttribute('tabindex');
        } else {
          btn.setAttribute('tabindex', '-1');
        }
      });
    });

    menu.dataset.activeSubmenu = isOpen ? filterKey : '';
    menu.classList.toggle('is-submenu-open', isOpen);
    drawer.setAttribute('aria-hidden', isOpen ? 'false' : 'true');

    menu.querySelectorAll('.orma-archive-menu__bar .orma-archive-menu__item[data-filter]').forEach((btn) => {
      const isCurrent = isOpen && btn.dataset.filter === filterKey;
      btn.classList.toggle('is-active', isCurrent);
      if (btn.hasAttribute('aria-expanded')) {
        btn.setAttribute('aria-expanded', isCurrent ? 'true' : 'false');
      }
    });
  }

  function animateFilterLabelSwap(trigger, label, isSelected) {
    trigger.textContent = label;
    trigger.classList.toggle('is-selected', isSelected);
    trigger.classList.remove('is-swapping');
    void trigger.offsetWidth;
    trigger.classList.add('is-swapping');
    trigger.addEventListener(
      'animationend',
      () => trigger.classList.remove('is-swapping'),
      { once: true }
    );
  }

  function setArchiveSubmenu(menu, filterKey) {
    if (cancelPendingSubmenuSwitch) {
      cancelPendingSubmenuSwitch();
      cancelPendingSubmenuSwitch = null;
    }

    const drawer = menu.querySelector('.orma-archive-menu__drawer');
    const wasOpen = menu.classList.contains('is-submenu-open');
    const prevKey = menu.dataset.activeSubmenu || '';

    if (wasOpen && filterKey && filterKey !== prevKey && drawer) {
      applyArchiveSubmenuState(menu, null);

      let done = false;
      const openNext = () => {
        if (done) {
          return;
        }
        done = true;
        cleanup();
        if (!menu.isConnected) {
          return;
        }
        requestAnimationFrame(() => {
          applyArchiveSubmenuState(menu, filterKey);
        });
      };

      const onTransitionEnd = (event) => {
        if (event.target === drawer && event.propertyName === 'height') {
          openNext();
        }
      };

      const fallbackTimer = window.setTimeout(openNext, 560);
      const cleanup = () => {
        drawer.removeEventListener('transitionend', onTransitionEnd);
        window.clearTimeout(fallbackTimer);
        if (cancelPendingSubmenuSwitch === cancel) {
          cancelPendingSubmenuSwitch = null;
        }
      };
      const cancel = () => {
        done = true;
        cleanup();
      };

      drawer.addEventListener('transitionend', onTransitionEnd);
      cancelPendingSubmenuSwitch = cancel;
      return;
    }

    applyArchiveSubmenuState(menu, filterKey);
  }

  document.addEventListener('click', (event) => {
    const clearBtn = event.target.closest('.orma-archive-menu__clear[data-clear-filter]');
    if (clearBtn) {
      const menu = clearBtn.closest('.orma-archive-menu');
      const key = clearBtn.dataset.clearFilter;
      if (menu && key) {
        const trigger = menu.querySelector(`.orma-archive-menu__bar .orma-archive-menu__item[data-filter="${key}"]`);
        const list = menu.querySelector(`.orma-archive-menu__sublist[data-submenu="${key}"]`);
        if (list) {
          list.querySelectorAll('.orma-archive-menu__item[data-option]').forEach((btn) => {
            btn.classList.remove('is-selected');
          });
        }
        if (trigger && trigger.dataset.selectedValue) {
          delete trigger.dataset.selectedValue;
          const defaultLabel = trigger.dataset.defaultLabel || key.toUpperCase();
          animateFilterLabelSwap(trigger, defaultLabel, false);
        }
        if (key === 'anno') {
          syncCorsoByAnno(menu);
        }
        applyArchiveFilters(menu);
        setArchiveSubmenu(menu, null);
      }
      return;
    }

    const optionBtn = event.target.closest('.orma-archive-menu__sublist .orma-archive-menu__item[data-option]');
    if (optionBtn) {
      const menu = optionBtn.closest('.orma-archive-menu');
      const list = optionBtn.closest('.orma-archive-menu__sublist');
      const key = list ? list.dataset.submenu : '';
      if (menu && list && key) {
        const value = optionBtn.dataset.option;
        const trigger = menu.querySelector(`.orma-archive-menu__bar .orma-archive-menu__item[data-filter="${key}"]`);
        list.querySelectorAll('.orma-archive-menu__item[data-option]').forEach((btn) => {
          btn.classList.toggle('is-selected', btn === optionBtn);
        });
        list.querySelectorAll('li').forEach((li) => {
          li.classList.toggle('is-picked', li.contains(optionBtn));
        });
        list.classList.add('is-selecting');

        if (trigger) {
          trigger.dataset.selectedValue = value;
          animateFilterLabelSwap(trigger, value, true);
        }
        if (key === 'anno') {
          syncCorsoByAnno(menu);
        }

        applyArchiveFilters(menu);
        optionBtn.blur();
        setArchiveSubmenu(menu, null);
      }
      return;
    }

    const trigger = event.target.closest('.orma-archive-menu__bar .orma-archive-menu__item[data-filter]');
    if (trigger) {
      const menu = trigger.closest('.orma-archive-menu');
      if (menu) {
        const key = trigger.dataset.filter;
        const hasSubmenu = Boolean(
          menu.querySelector(`.orma-archive-menu__sublist[data-submenu="${key}"]`)
        );
        if (!hasSubmenu) {
          setArchiveSubmenu(menu, null);
          return;
        }
        const isAlreadyOpen =
          menu.classList.contains('is-submenu-open') &&
          menu.dataset.activeSubmenu === key;
        setArchiveSubmenu(menu, isAlreadyOpen ? null : key);
      }
      return;
    }

    const openMenu = document.querySelector('.orma-archive-menu.is-submenu-open');
    if (openMenu && !openMenu.contains(event.target)) {
      setArchiveSubmenu(openMenu, null);
    }
  });

  // =========================================================================
  // In-site PDF Attachment Viewer Modal
  // =========================================================================
  let pdfModalEl = null;
  let pdfLastFocusedEl = null;

  function ensurePdfModal() {
    if (pdfModalEl && document.body.contains(pdfModalEl)) {
      return pdfModalEl;
    }

    const modal = document.createElement('div');
    modal.className = 'orma-pdf-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.setAttribute('aria-labelledby', 'orma-pdf-modal-title');
    modal.hidden = true;
    modal.innerHTML = `
      <div class="orma-pdf-modal__backdrop" data-pdf-close></div>
      <div class="orma-pdf-modal__dialog">
        <div class="orma-pdf-modal__bar">
          <div class="orma-pdf-modal__title-wrap">
            <span class="orma-pdf-modal__badge">PDF</span>
            <span class="orma-pdf-modal__title" id="orma-pdf-modal-title"></span>
          </div>
          <div class="orma-pdf-modal__actions">
            <a class="orma-pdf-modal__action" data-pdf-download-link href="#" target="_blank" rel="noopener noreferrer">Scarica</a>
            <a class="orma-pdf-modal__action" data-pdf-external-link href="#" target="_blank" rel="noopener noreferrer">Nuova scheda</a>
            <button type="button" class="orma-pdf-modal__close" data-pdf-close aria-label="Chiudi allegato PDF">Chiudi ×</button>
          </div>
        </div>
        <div class="orma-pdf-modal__stage">
          <div class="orma-pdf-modal__loading" data-pdf-loading>Caricamento PDF…</div>
          <iframe class="orma-pdf-modal__frame" data-pdf-frame title="Anteprima PDF" allow="autoplay" allowfullscreen></iframe>
        </div>
      </div>
    `;

    const frame = modal.querySelector('[data-pdf-frame]');
    const loading = modal.querySelector('[data-pdf-loading]');
    if (frame && loading) {
      frame.addEventListener('load', () => {
        loading.hidden = true;
      });
    }

    document.body.appendChild(modal);
    pdfModalEl = modal;
    return modal;
  }

  function openPdfModal({ src, view, download, title }) {
    if (!src) {
      return;
    }
    const modal = ensurePdfModal();
    const titleEl = modal.querySelector('#orma-pdf-modal-title');
    const frame = modal.querySelector('[data-pdf-frame]');
    const loading = modal.querySelector('[data-pdf-loading]');
    const downloadLink = modal.querySelector('[data-pdf-download-link]');
    const externalLink = modal.querySelector('[data-pdf-external-link]');
    const closeBtn = modal.querySelector('.orma-pdf-modal__close');

    pdfLastFocusedEl = document.activeElement instanceof HTMLElement ? document.activeElement : null;

    if (titleEl) {
      titleEl.textContent = title || 'Allegato PDF';
    }
    if (downloadLink) {
      downloadLink.href = download || src;
    }
    if (externalLink) {
      externalLink.href = view || src;
    }
    if (loading) {
      loading.hidden = false;
    }
    if (frame) {
      frame.src = src;
      frame.title = title || 'Anteprima PDF';
    }

    modal.hidden = false;
    requestAnimationFrame(() => {
      modal.classList.add('is-open');
    });
    document.documentElement.classList.add('is-pdf-modal-open');

    if (closeBtn) {
      closeBtn.focus();
    }
  }

  function closePdfModal() {
    if (!pdfModalEl || pdfModalEl.hidden) {
      return;
    }
    const modal = pdfModalEl;
    const frame = modal.querySelector('[data-pdf-frame]');
    modal.classList.remove('is-open');
    modal.hidden = true;
    if (frame) {
      frame.src = 'about:blank';
    }
    document.documentElement.classList.remove('is-pdf-modal-open');

    if (pdfLastFocusedEl && document.contains(pdfLastFocusedEl)) {
      pdfLastFocusedEl.focus();
    }
    pdfLastFocusedEl = null;
  }

  document.addEventListener('click', (event) => {
    const openTrigger = event.target.closest('[data-pdf-open]');
    if (openTrigger) {
      event.preventDefault();
      openPdfModal({
        src: openTrigger.dataset.pdfSrc || '',
        view: openTrigger.dataset.pdfView || '',
        download: openTrigger.dataset.pdfDownload || '',
        title: openTrigger.dataset.pdfTitle || 'Allegato PDF',
      });
      return;
    }

    if (event.target.closest('[data-pdf-close]')) {
      event.preventDefault();
      closePdfModal();
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
      return;
    }
    if (pdfModalEl && !pdfModalEl.hidden) {
      closePdfModal();
      return;
    }
    const openMenu = document.querySelector('.orma-archive-menu.is-submenu-open');
    if (openMenu) {
      setArchiveSubmenu(openMenu, null);
    }
  });

  window.addEventListener('orma:navigate', closePdfModal);

  restoreArchiveFiltersFromUrl();
})();
