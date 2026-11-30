(() => {
  let activeController = null;

  function normalizePath(url) {
    const path = url.pathname.replace(/\/+$/, '');
    return path || '/';
  }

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

  async function navigate(url, { push = true } = {}) {
    if (activeController) {
      activeController.abort();
    }
    activeController = new AbortController();

    optimisticHeaderUpdate(url);

    try {
      const response = await fetch(url.href, {
        signal: activeController.signal,
        headers: { 'X-Requested-With': 'orma-nav' },
      });

      if (!response.ok) {
        window.location.href = url.href;
        return;
      }

      const html = await response.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const nextMain = doc.querySelector('main.site-main');
      const currentMain = document.querySelector('main.site-main');

      if (!nextMain || !currentMain) {
        window.location.href = url.href;
        return;
      }

      currentMain.replaceWith(nextMain);
      document.title = doc.title;
      syncHeaderFromDoc(doc);
      window.dispatchEvent(new CustomEvent('orma:navigate'));

      if (push) {
        window.history.pushState({ url: url.href }, '', url.href);
      }

      if (url.hash) {
        const target = document.getElementById(url.hash.slice(1));
        if (target) {
          target.scrollIntoView();
          return;
        }
      }
      window.scrollTo(0, 0);
    } catch (error) {
      if (error.name === 'AbortError') {
        return;
      }
      window.location.href = url.href;
    }
  }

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
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
      return;
    }

    event.preventDefault();
    navigate(url, { push: true });
  });

  window.addEventListener('popstate', () => {
    navigate(new URL(window.location.href), { push: false });
  });
})();
