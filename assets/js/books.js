(() => {
  const clearInlineHeight = (bookEl) => {
    bookEl.style.height = '';
    bookEl.style.willChange = '';
    bookEl.classList.remove('is-closing', 'is-entering');
  };

  const nextFrames = (callback) => {
    requestAnimationFrame(() => {
      requestAnimationFrame(callback);
    });
  };

  const openBook = (bookEl) => {
    if (bookEl.classList.contains('is-open')) return;

    const startHeight = bookEl.getBoundingClientRect().height;
    bookEl.classList.remove('is-closing');
    bookEl.classList.add('is-open', 'is-entering');
    bookEl.setAttribute('aria-expanded', 'true');

    bookEl.style.height = '';
    const endHeight = bookEl.getBoundingClientRect().height;

    bookEl.style.willChange = 'height';
    bookEl.style.height = `${startHeight}px`;
    bookEl.offsetHeight;

    nextFrames(() => {
      bookEl.classList.remove('is-entering');
      bookEl.style.height = `${endHeight}px`;
    });
  };

  const closeBook = (bookEl) => {
    if (!bookEl.classList.contains('is-open')) return;

    const startHeight = bookEl.getBoundingClientRect().height;
    bookEl.classList.remove('is-open', 'is-entering', 'is-closing');
    bookEl.setAttribute('aria-expanded', 'false');

    bookEl.style.height = '';
    const endHeight = bookEl.getBoundingClientRect().height;

    bookEl.classList.add('is-closing');
    bookEl.style.willChange = 'height';
    bookEl.style.height = `${startHeight}px`;
    bookEl.offsetHeight;

    nextFrames(() => {
      bookEl.style.height = `${endHeight}px`;
    });
  };

  const toggleBook = (bookEl) => {
    const willOpen = !bookEl.classList.contains('is-open');
    if (willOpen) {
      const container = bookEl.closest('.orma-books') || document;
      container.querySelectorAll('.orma-book.is-open').forEach((otherBook) => {
        if (otherBook !== bookEl) {
          closeBook(otherBook);
        }
      });
      openBook(bookEl);
    } else {
      closeBook(bookEl);
    }
  };

  document.addEventListener('transitionend', (event) => {
    if (event.propertyName !== 'height') return;
    const bookEl = event.target;
    if (!bookEl || !bookEl.classList || !bookEl.classList.contains('orma-book')) return;
    clearInlineHeight(bookEl);
  });

  document.addEventListener('click', (event) => {
    const bookEl = event.target.closest('.orma-book');
    if (!bookEl) return;

    if (event.target.closest('a')) return;

    const selection = window.getSelection();
    if (selection && selection.toString().trim().length > 0) return;

    toggleBook(bookEl);
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    const bookEl = event.target.closest('.orma-book');
    if (!bookEl || event.target !== bookEl) return;

    event.preventDefault();
    toggleBook(bookEl);
  });
})();
