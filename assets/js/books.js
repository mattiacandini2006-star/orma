(() => {
  const toggleBook = (bookEl) => {
    const willOpen = !bookEl.classList.contains('is-open');
    if (willOpen) {
      const container = bookEl.closest('.orma-books') || document;
      container.querySelectorAll('.orma-book.is-open').forEach((otherBook) => {
        if (otherBook !== bookEl) {
          otherBook.classList.remove('is-open');
          otherBook.setAttribute('aria-expanded', 'false');
        }
      });
    }
    bookEl.classList.toggle('is-open', willOpen);
    bookEl.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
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
