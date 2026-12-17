/* ==========================================================================
   TaskMinder — Landing Page Interactions
   Sticky header shadow, mobile menu, interactive hero demo & scroll reveals.
   ========================================================================== */

document.addEventListener('DOMContentLoaded', () => {
  const header = document.getElementById('lp-header');
  const menuToggle = document.getElementById('lp-menu-toggle');
  const mobileDrawer = document.getElementById('lp-mobile-drawer');

  // Sticky header elevation on scroll
  function onScroll() {
    if (!header) return;
    header.classList.toggle('is-scrolled', window.scrollY > 12);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Mobile navigation drawer
  if (menuToggle && mobileDrawer) {
    menuToggle.addEventListener('click', () => {
      const isOpen = mobileDrawer.classList.toggle('is-open');
      menuToggle.setAttribute('aria-expanded', String(isOpen));
      menuToggle.innerHTML = isOpen ? '<i class="ph ph-x"></i>' : '<i class="ph ph-list"></i>';
    });

    mobileDrawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => {
        mobileDrawer.classList.remove('is-open');
        menuToggle.setAttribute('aria-expanded', 'false');
        menuToggle.innerHTML = '<i class="ph ph-list"></i>';
      });
    });
  }

  // Interactive Hero Product Preview filter tabs
  const demoTabs = document.querySelectorAll('[data-demo-filter]');
  const demoTasks = document.querySelectorAll('[data-demo-status]');

  demoTabs.forEach((tab) => {
    tab.addEventListener('click', () => {
      const filter = tab.dataset.demoFilter;
      demoTabs.forEach((t) => t.classList.toggle('is-active', t === tab));
      demoTasks.forEach((task) => {
        const show = filter === 'all' || task.dataset.demoStatus === filter;
        task.classList.toggle('is-hidden', !show);
      });
    });
  });

  // Scroll-triggered reveals with IntersectionObserver
  const revealEls = document.querySelectorAll('.reveal');
  if ('IntersectionObserver' in window && revealEls.length) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.14, rootMargin: '0px 0px -36px 0px' }
    );

    revealEls.forEach((el, index) => {
      el.style.transitionDelay = `${(index % 3) * 60}ms`;
      observer.observe(el);
    });
  } else {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  }
});
