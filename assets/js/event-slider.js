(() => {
  const sliders = document.querySelectorAll('[data-event-slider]');
  if (!sliders.length) return;

  sliders.forEach((slider) => {
    const track = slider.querySelector('[data-event-slider-track]');
    const slides = slider.querySelectorAll('[data-event-slider-slide]');
    const prevBtn = slider.querySelector('[data-event-slider-prev]');
    const nextBtn = slider.querySelector('[data-event-slider-next]');
    if (!track || slides.length === 0) return;

    let currentIndex = 0;

    const update = (nextIndex) => {
      const total = slides.length;
      currentIndex = ((nextIndex % total) + total) % total;
      track.style.transform = `translate3d(-${currentIndex * 100}%, 0, 0)`;
    };

    if (prevBtn) {
      prevBtn.addEventListener('click', (e) => {
        e.preventDefault();
        update(currentIndex - 1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', (e) => {
        e.preventDefault();
        update(currentIndex + 1);
      });
    }

    slider.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        update(currentIndex - 1);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        update(currentIndex + 1);
      }
    });
  });
})();
