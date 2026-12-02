(function () {
  'use strict';

  var header = document.getElementById('loe-header');
  var toggle = document.querySelector('[data-loe-lp-nav-toggle]');
  if (header && toggle) {
    toggle.addEventListener('click', function () {
      var open = header.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  function onScroll() {
    if (!header) return;
    header.classList.toggle('is-scrolled', window.scrollY > 8);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  document.querySelectorAll('.loe-lp-nav a[href^="#"]').forEach(function (link) {
    link.addEventListener('click', function () {
      if (header) header.classList.remove('is-open');
      if (toggle) toggle.setAttribute('aria-expanded', 'false');
    });
  });

  var workflow = document.querySelector('[data-loe-workflow]');
  if (workflow) {
    var steps = workflow.querySelectorAll('[data-step]');
    var panels = workflow.querySelectorAll('[data-panel]');
    steps.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var idx = btn.getAttribute('data-step');
        steps.forEach(function (s) {
          var on = s === btn;
          s.classList.toggle('is-active', on);
          s.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(function (p) {
          p.classList.toggle('is-active', p.getAttribute('data-panel') === idx);
        });
      });
    });
  }

  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.16 }
    );
    document.querySelectorAll('[data-loe-reveal]').forEach(function (el) {
      io.observe(el);
    });
  } else {
    document.querySelectorAll('[data-loe-reveal]').forEach(function (el) {
      el.classList.add('is-visible');
    });
  }
})();
