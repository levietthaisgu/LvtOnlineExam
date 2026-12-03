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

  var form = document.getElementById('loe-lp-register-form');
  var alertBox = document.getElementById('loe-lp-register-alert');

  function selectedRole() {
    if (!form) return 'teacher';
    var checked = form.querySelector('input[name="requested_role"]:checked');
    return checked ? checked.value : 'teacher';
  }

  function syncRolePanels() {
    if (!form) return;
    var role = selectedRole();
    form.querySelectorAll('.loe-lp-role-card').forEach(function (card) {
      var input = card.querySelector('input[name="requested_role"]');
      card.classList.toggle('is-selected', !!(input && input.checked));
    });
    form.querySelectorAll('[data-role-panel]').forEach(function (panel) {
      var on = panel.getAttribute('data-role-panel') === role;
      panel.hidden = !on;
      panel.querySelectorAll('input, select, textarea').forEach(function (el) {
        el.disabled = !on;
      });
    });
  }

  if (form) {
    form.querySelectorAll('input[name="requested_role"]').forEach(function (radio) {
      radio.addEventListener('change', syncRolePanels);
    });
    syncRolePanels();

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var fd = new FormData(form);
      var role = String(fd.get('requested_role') || 'teacher');
      var payload = {
        requested_role: role,
        full_name: String(fd.get('full_name') || '').trim(),
        phone: String(fd.get('phone') || '').trim(),
        email: String(fd.get('email') || '').trim(),
        password: String(fd.get('password') || ''),
        message: String(fd.get('message') || '').trim(),
        company: String(fd.get('company') || '').trim(),
        profile: {},
      };
      form.querySelectorAll('[data-role-panel="' + role + '"] [name]').forEach(function (el) {
        if (el.disabled) return;
        var key = el.getAttribute('name');
        if (!key || key === 'requested_role') return;
        var val = String(el.value || '').trim();
        if (val) payload.profile[key] = val;
      });

      if (!payload.full_name || !payload.phone || !payload.email || !payload.password) {
        showRegAlert('Vui lòng nhập họ tên, email, mật khẩu và số điện thoại.', false);
        return;
      }
      if (payload.password.length < 8) {
        showRegAlert('Mật khẩu cần ít nhất 8 ký tự.', false);
        return;
      }
      var btn = form.querySelector('[type="submit"]');
      if (btn) btn.disabled = true;
      var restBase = (document.body.getAttribute('data-loe-rest') || '/wp-json/loe/v1').replace(/\/$/, '');
      fetch(restBase + '/landing/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
      })
        .then(function (res) {
          return res.json().then(function (data) {
            if (!res.ok) {
              throw new Error((data && data.message) || 'Không gửi được đăng ký.');
            }
            return data;
          });
        })
        .then(function (data) {
          showRegAlert((data && data.message) || 'Đã gửi đăng ký thành công.', true);
          form.reset();
          var teacherRadio = form.querySelector('input[name="requested_role"][value="teacher"]');
          if (teacherRadio) teacherRadio.checked = true;
          syncRolePanels();
        })
        .catch(function (err) {
          showRegAlert(err.message || 'Không gửi được đăng ký.', false);
        })
        .finally(function () {
          if (btn) btn.disabled = false;
        });
    });
  }

  function showRegAlert(msg, ok) {
    if (!alertBox) return;
    alertBox.hidden = false;
    alertBox.textContent = msg;
    alertBox.className = 'loe-lp-register__alert ' + (ok ? 'is-ok' : 'is-err');
  }
})();
