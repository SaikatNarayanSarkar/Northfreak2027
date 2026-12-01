// NorthFreak — public site JS

document.addEventListener('DOMContentLoaded', () => {
  // Mobile nav toggle
  const toggle = document.getElementById('nav-toggle');
  const nav    = document.getElementById('mobile-nav');
  toggle?.addEventListener('click', () => nav?.classList.toggle('hidden'));

  // Header transparent -> solid on scroll (only on home page)
  const header = document.getElementById('site-header');
  if (header && header.classList.contains('bg-transparent')) {
    const onScroll = () => {
      if (window.scrollY > 40) {
        header.classList.add('scrolled');
        header.classList.remove('bg-transparent');
      } else {
        header.classList.remove('scrolled');
        header.classList.add('bg-transparent');
      }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  // Scroll reveal
  const els = document.querySelectorAll('[data-animate]');
  if ('IntersectionObserver' in window && els.length) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in-view'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    els.forEach(el => io.observe(el));
  } else {
    els.forEach(el => el.classList.add('in-view'));
  }

  // Simple flash message auto-hide
  document.querySelectorAll('[data-flash]').forEach(el => {
    setTimeout(() => { el.style.opacity = 0; setTimeout(() => el.remove(), 500); }, 5000);
  });
});
