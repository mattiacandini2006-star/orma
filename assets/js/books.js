(() => {
  const toggleBook = (bookEl) => {
    const isOpen = bookEl.classList.toggle('is-open');
    bookEl.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  };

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
