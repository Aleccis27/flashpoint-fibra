(function () {
  const button = document.querySelector('.nav-toggle');
  const nav = document.querySelector('.primary-nav');
  if (button && nav) {
    button.addEventListener('click', function () {
      const open = button.getAttribute('aria-expanded') === 'true';
      button.setAttribute('aria-expanded', String(!open));
      nav.classList.toggle('is-open', !open);
    });
  }
  window.addEventListener('scroll', function () {
    const header = document.querySelector('.site-header');
    if (header) header.classList.toggle('scrolled', window.scrollY > 12);
  }, { passive: true });

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealItems = document.querySelectorAll('.section-heading, .card, .service-row, .project-card, .process > div, .values > div, .split > *, .metric-panel');
  if (!reduceMotion && 'IntersectionObserver' in window) {
    revealItems.forEach(function (item) { item.classList.add('reveal-ready'); });
    const observer = new IntersectionObserver(function (entries, currentObserver) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('reveal-visible');
          currentObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -45px 0px' });
    revealItems.forEach(function (item) { observer.observe(item); });
  }
}());
