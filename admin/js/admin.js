// Admin layout behaviour (sidebar toggle, scroll-to-top button).
// Vanilla JS port of the SB Admin 2 script (MIT, Start Bootstrap) for Bootstrap 5:
// no jQuery or jquery-easing needed. Smooth scrolling to #page-top comes from
// Bootstrap 5's `scroll-behavior: smooth` on :root.
(() => {
  'use strict';

  const body = document.body;
  const sidebar = document.querySelector('.sidebar');
  if (!sidebar) return;

  const hideSidebarCollapses = () => {
    sidebar.querySelectorAll('.collapse.show').forEach((el) => {
      bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide();
    });
  };

  // Toggle the side navigation
  document.querySelectorAll('#sidebarToggle, #sidebarToggleTop').forEach((button) => {
    button.addEventListener('click', () => {
      body.classList.toggle('sidebar-toggled');
      sidebar.classList.toggle('toggled');
      if (sidebar.classList.contains('toggled')) {
        hideSidebarCollapses();
      }
    });
  });

  // Close any open menu accordions when window is resized below 768px,
  // and collapse the side navigation below 480px
  window.addEventListener('resize', () => {
    const width = document.documentElement.clientWidth;
    if (width < 768) {
      hideSidebarCollapses();
    }
    if (width < 480 && !sidebar.classList.contains('toggled')) {
      body.classList.add('sidebar-toggled');
      sidebar.classList.add('toggled');
      hideSidebarCollapses();
    }
  });

  // Show the scroll-to-top button once the page is scrolled
  const scrollToTop = document.querySelector('.scroll-to-top');
  if (scrollToTop) {
    const update = () => scrollToTop.classList.toggle('show', window.scrollY > 100);
    document.addEventListener('scroll', update, { passive: true });
    update();
  }
})();
