(function () {
  'use strict';

  var cfg = window.loeAdmin || null;
  if (!cfg || !cfg.restUrl) {
    return;
  }

  function api(path, options) {
    options = options || {};
    var headers = Object.assign(
      {
        'Content-Type': 'application/json',
        'X-WP-Nonce': cfg.nonce
      },
      options.headers || {}
    );
    return fetch(cfg.restUrl.replace(/\/$/, '') + path, Object.assign({}, options, { headers: headers, credentials: 'same-origin' })).then(function (res) {
      return res.json().then(function (body) {
        if (!res.ok) {
          var msg = (body && (body.message || (body.data && body.data.message))) || 'Request failed';
          var err = new Error(msg);
          err.status = res.status;
          err.body = body;
          throw err;
        }
        return body;
      });
    });
  }

  function apiUpload(path, formData) {
    return fetch(cfg.restUrl.replace(/\/$/, '') + path, {
      method: 'POST',
      headers: { 'X-WP-Nonce': cfg.nonce },
      body: formData,
      credentials: 'same-origin'
    }).then(function (res) {
      return res.json().then(function (body) {
        if (!res.ok) {
          var msg = (body && (body.message || (body.data && body.data.message))) || 'Request failed';
          var err = new Error(msg);
          err.status = res.status;
          err.body = body;
          throw err;
        }
        return body;
      });
    });
  }

  function downloadCsv(filename, csv) {
    var blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = filename || 'export.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  }

  function showAlert(el, message, type) {
    if (!el) return;
    el.className = 'alert alert-' + (type || 'info');
    el.textContent = message;
    el.classList.remove('d-none');
  }

  function hideAlert(el) {
    if (!el) return;
    el.classList.add('d-none');
    el.textContent = '';
  }

  function esc(text) {
    var d = document.createElement('div');
    d.textContent = text == null ? '' : String(text);
    return d.innerHTML;
  }

  function loeVisibilityLabel(value) {
    var key = String(value || 'private').toLowerCase();
    if (key === 'public') return 'Công khai';
    if (key === 'private') return 'Riêng tư';
    return value || 'Riêng tư';
  }

  function loeModerationLabel(value) {
    var key = String(value || '').toLowerCase();
    var map = {
      none: '',
      pending: 'Chờ duyệt',
      approved: 'Đã duyệt',
      rejected: 'Từ chối',
      hidden: 'Đã ẩn'
    };
    return map.hasOwnProperty(key) ? map[key] : value || '';
  }

  function loeShareStatusLabel(visibility, moderation) {
    var vis = loeVisibilityLabel(visibility);
    var mod = loeModerationLabel(moderation);
    if (!mod || String(moderation || '').toLowerCase() === 'none') return vis;
    return vis + '/' + mod;
  }

  function loeLeadStatusLabel(value) {
    var key = String(value || '').toLowerCase();
    var map = {
      pending: 'Chờ duyệt',
      approved: 'Đã duyệt',
      rejected: 'Từ chối'
    };
    return map[key] || value || '';
  }

  /** Colored status / type badges — see AGENTS.md */
  function loeBadge(label, tone, extraClass) {
    var t = tone || 'secondary';
    return (
      '<span class="badge text-bg-' +
      t +
      ' loe-badge' +
      (extraClass ? ' ' + extraClass : '') +
      '">' +
      esc(label == null ? '' : label) +
      '</span>'
    );
  }

  function loeStatusTone(status) {
    var key = String(status || '').toLowerCase();
    var map = {
      active: 'success',
      archived: 'secondary',
      inactive: 'secondary',
      suspended: 'danger',
      draft: 'secondary',
      published: 'success',
      closed: 'warning',
      pending: 'warning',
      approved: 'success',
      rejected: 'danger',
      hidden: 'dark',
      in_progress: 'info',
      submitted: 'primary',
      graded: 'success',
      expired: 'secondary',
      partial: 'warning',
      final: 'success',
      success: 'success',
      failed: 'danger'
    };
    return map[key] || 'secondary';
  }

  function loeVisibilityTone(value) {
    return String(value || 'private').toLowerCase() === 'public' ? 'info' : 'secondary';
  }

  function loeModerationTone(value) {
    var key = String(value || '').toLowerCase();
    if (key === 'approved') return 'success';
    if (key === 'pending') return 'warning';
    if (key === 'rejected') return 'danger';
    if (key === 'hidden') return 'dark';
    return 'secondary';
  }

  function loeTypeTone(type) {
    var key = String(type || '').toLowerCase();
    var map = {
      multiple: 'primary',
      multi: 'info',
      true_false: 'success',
      fill: 'warning',
      essay: 'danger'
    };
    return map[key] || 'secondary';
  }

  function loeTypeLabel(type) {
    var key = String(type || '');
    var map = {
      multiple: 'Trắc nghiệm',
      multi: 'Nhiều đáp án',
      true_false: 'Đúng / Sai',
      fill: 'Điền khuyết',
      essay: 'Tự luận'
    };
    return map[key] || type || '';
  }

  function loeStatusBadge(status, label) {
    var text = label != null ? label : status;
    return loeBadge(text, loeStatusTone(status));
  }

  function loeTypeBadge(type, label) {
    var text = label != null ? label : loeTypeLabel(type);
    return loeBadge(text, loeTypeTone(type));
  }

  function loeShareStatusBadge(visibility, moderation) {
    var html = loeBadge(loeVisibilityLabel(visibility), loeVisibilityTone(visibility));
    var modKey = String(moderation || '').toLowerCase();
    // Teacher list: do not show "Chờ duyệt" — only outcome statuses.
    if (modKey === 'pending' || modKey === 'none' || !modKey) {
      return html;
    }
    var modLabel = loeModerationLabel(moderation);
    if (modLabel) {
      html += ' ' + loeBadge(modLabel, loeModerationTone(moderation));
    }
    return html;
  }

  function loeStt(page, perPage, index) {
    return (Math.max(1, page) - 1) * Math.max(1, perPage) + index + 1;
  }

  function loeActionBtns(opts) {
    opts = opts || {};
    var html = '';
    if (opts.copy !== false) {
      html += '<button type="button" class="btn btn-sm btn-outline-secondary me-1 loe-copy">Copy</button>';
    }
    if (opts.edit !== false) {
      html += '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-edit">Sửa</button>';
    }
    if (opts.del !== false) {
      html += '<button type="button" class="btn btn-sm btn-outline-danger loe-del">Xóa</button>';
    }
    return html;
  }

  function loeInitSortable(table) {
    if (!table || table.getAttribute('data-loe-sort-bound')) return;
    table.setAttribute('data-loe-sort-bound', '1');
    var thead = table.querySelector('thead');
    if (!thead) return;
    thead.addEventListener('click', function (e) {
      var th = e.target.closest('th.loe-sortable');
      if (!th || !table.contains(th)) return;
      var key = th.getAttribute('data-sort') || '';
      if (!key) return;
      var tbody = table.querySelector('tbody');
      if (!tbody) return;
      var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-id]'));
      if (!rows.length) return;
      var asc = !th.classList.contains('is-asc');
      thead.querySelectorAll('.loe-sortable').forEach(function (el) {
        el.classList.remove('is-asc', 'is-desc');
      });
      th.classList.add(asc ? 'is-asc' : 'is-desc');
      var idx = Array.prototype.indexOf.call(th.parentNode.children, th);
      rows.sort(function (a, b) {
        var av = (a.children[idx] && (a.children[idx].getAttribute('data-sort-value') || a.children[idx].textContent)) || '';
        var bv = (b.children[idx] && (b.children[idx].getAttribute('data-sort-value') || b.children[idx].textContent)) || '';
        av = String(av).trim().toLowerCase();
        bv = String(bv).trim().toLowerCase();
        var an = parseFloat(av.replace(/,/g, ''));
        var bn = parseFloat(bv.replace(/,/g, ''));
        var cmp;
        if (!isNaN(an) && !isNaN(bn) && /^-?\d/.test(av) && /^-?\d/.test(bv)) {
          cmp = an - bn;
        } else {
          cmp = av.localeCompare(bv, 'vi', { numeric: true, sensitivity: 'base' });
        }
        return asc ? cmp : -cmp;
      });
      rows.forEach(function (row) {
        tbody.appendChild(row);
      });
      // Refresh STT after sort within page
      var sttIdx = 0;
      Array.prototype.forEach.call(tbody.querySelectorAll('tr[data-id]'), function (row) {
        var cell = row.querySelector('td.loe-grid-stt');
        if (cell) {
          var base = parseInt(table.getAttribute('data-loe-stt-base') || '1', 10) || 1;
          cell.textContent = String(base + sttIdx);
          sttIdx += 1;
        }
      });
    });
  }

  function loeMirrorToolbar(root) {
    if (!root) return;
    var top = root.querySelector('.loe-list-toolbar--top');
    var bottom = root.querySelector('.loe-list-toolbar--bottom');
    if (!top || !bottom) return;
    bottom.innerHTML = top.innerHTML;
    Array.prototype.forEach.call(bottom.querySelectorAll('[id]'), function (el) {
      el.removeAttribute('id');
    });
    bottom.querySelectorAll('button, a.btn').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        var label = (btn.textContent || '').trim();
        var match = Array.prototype.find.call(top.querySelectorAll('button, a.btn'), function (t) {
          return (t.textContent || '').trim() === label;
        });
        if (match) {
          e.preventDefault();
          match.click();
        }
      });
    });
  }

  function initClasses(root) {
    var state = { page: 1, perPage: 20, search: '', status: '', total: 0 };
    var rows = root.querySelector('#loe-class-rows');
    var table = root.querySelector('#loe-class-table');
    var meta = root.querySelector('#loe-class-meta');
    var alertEl = root.querySelector('#loe-alert');
    var modalEl = root.querySelector('#loe-class-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    loeInitSortable(table);
    loeMirrorToolbar(root);

    function load() {
      hideAlert(alertEl);
      var q =
        '/classes?page=' +
        state.page +
        '&per_page=' +
        state.perPage +
        '&search=' +
        encodeURIComponent(state.search) +
        '&status=' +
        encodeURIComponent(state.status);
      api(q)
        .then(function (data) {
          state.total = data.total || 0;
          if (table) table.setAttribute('data-loe-stt-base', String(loeStt(state.page, state.perPage, 0)));
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="7" class="text-muted">Chưa có lớp nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item, index) {
                var statusLabel = item.status === 'archived' ? 'Đã lưu trữ' : 'Đang hoạt động';
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td class="loe-grid-stt">' +
                  loeStt(state.page, state.perPage, index) +
                  '</td>' +
                  '<td class="loe-grid-clip" data-sort-value="' +
                  esc(item.name) +
                  '">' +
                  esc(item.name) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.code || '') +
                  '">' +
                  esc(item.code || '—') +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.academic_year || '') +
                  '">' +
                  esc(item.academic_year || '—') +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.student_count) +
                  '">' +
                  esc(item.student_count) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(statusLabel) +
                  '">' +
                  loeStatusBadge(item.status === 'archived' ? 'archived' : 'active', statusLabel) +
                  '</td>' +
                  '<td class="text-end">' +
                  loeActionBtns() +
                  '</td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-class-prev').disabled = state.page <= 1;
          root.querySelector('#loe-class-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function openForm(item) {
      root.querySelector('#loe-class-id').value = item ? item.id : '';
      root.querySelector('#loe-class-name').value = item ? item.name : '';
      root.querySelector('#loe-class-code').value = item && item.code ? item.code : '';
      root.querySelector('#loe-class-year').value = item && item.academic_year ? item.academic_year : '';
      root.querySelector('#loe-class-form-status').value = item ? item.status : 'active';
      root.querySelector('#loe-class-modal-title').textContent = item ? 'Sửa lớp' : 'Thêm lớp';
      if (modal) modal.show();
    }

    root.querySelector('#loe-class-new').addEventListener('click', function () {
      openForm(null);
    });

    root.querySelector('#loe-class-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-class-search').value.trim();
      state.status = root.querySelector('#loe-class-status').value;
      state.page = 1;
      load();
    });

    root.querySelector('#loe-class-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-class-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });

    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var tr = btn.closest('tr');
      var id = tr && tr.getAttribute('data-id');
      if (!id) return;
      if (btn.classList.contains('loe-edit')) {
        api('/classes/' + id).then(openForm).catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
      }
      if (btn.classList.contains('loe-copy')) {
        api('/classes/' + id)
          .then(function (item) {
            var payload = {
              name: (item.name || 'Lớp') + ' (copy)',
              code: item.code ? String(item.code) + '-copy' : '',
              academic_year: item.academic_year || '',
              status: item.status || 'active'
            };
            return api('/classes', { method: 'POST', body: JSON.stringify(payload) });
          })
          .then(function () {
            showAlert(alertEl, 'Đã copy lớp.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-del')) {
        if (!window.confirm('Xóa lớp #' + id + '?')) return;
        api('/classes/' + id, { method: 'DELETE' })
          .then(function () {
            showAlert(alertEl, 'Đã xóa lớp.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });

    root.querySelector('#loe-class-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var id = root.querySelector('#loe-class-id').value;
      var payload = {
        name: root.querySelector('#loe-class-name').value.trim(),
        code: root.querySelector('#loe-class-code').value.trim(),
        academic_year: root.querySelector('#loe-class-year').value.trim(),
        status: root.querySelector('#loe-class-form-status').value
      };
      var req = id
        ? api('/classes/' + id, { method: 'PATCH', body: JSON.stringify(payload) })
        : api('/classes', { method: 'POST', body: JSON.stringify(payload) });
      req
        .then(function () {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã lưu lớp.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    load();
  }

  function initStudents(root) {
    var state = { page: 1, perPage: 20, search: '', classId: '', total: 0, classes: [] };
    var rows = root.querySelector('#loe-student-rows');
    var table = root.querySelector('#loe-student-table');
    var meta = root.querySelector('#loe-student-meta');
    var alertEl = root.querySelector('#loe-alert');
    var modalEl = root.querySelector('#loe-student-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    var filterSelect = root.querySelector('#loe-student-class-filter');
    var formSelect = root.querySelector('#loe-student-class');
    loeInitSortable(table);
    loeMirrorToolbar(root);

    function className(id) {
      var found = state.classes.find(function (c) {
        return String(c.id) === String(id);
      });
      return found ? found.name : '#' + id;
    }

    function fillClassSelects() {
      var opts = '<option value="">Tất cả lớp</option>';
      var formOpts = '<option value="">— Không gán —</option>';
      state.classes.forEach(function (c) {
        opts += '<option value="' + c.id + '">' + esc(c.name) + '</option>';
        formOpts += '<option value="' + c.id + '">' + esc(c.name) + '</option>';
      });
      filterSelect.innerHTML = opts;
      formSelect.innerHTML = formOpts;
      filterSelect.value = state.classId;
    }

    function loadClasses() {
      return api('/classes?per_page=100').then(function (data) {
        state.classes = data.items || [];
        fillClassSelects();
      });
    }

    function load() {
      hideAlert(alertEl);
      var q =
        '/students?page=' +
        state.page +
        '&per_page=' +
        state.perPage +
        '&search=' +
        encodeURIComponent(state.search);
      if (state.classId) q += '&class_id=' + encodeURIComponent(state.classId);
      api(q)
        .then(function (data) {
          state.total = data.total || 0;
          if (table) table.setAttribute('data-loe-stt-base', String(loeStt(state.page, state.perPage, 0)));
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="7" class="text-muted">Chưa có học sinh nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item, index) {
                var classesLabel = (item.class_ids || [])
                  .map(function (cid) {
                    return esc(className(cid));
                  })
                  .join(', ');
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td class="loe-grid-stt">' +
                  loeStt(state.page, state.perPage, index) +
                  '</td>' +
                  '<td class="loe-grid-clip" data-sort-value="' +
                  esc(item.full_name) +
                  '">' +
                  esc(item.full_name) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.student_code || '') +
                  '">' +
                  esc(item.student_code || '—') +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.email || '') +
                  '">' +
                  esc(item.email || '—') +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.phone || '') +
                  '">' +
                  esc(item.phone || '—') +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(classesLabel || '') +
                  '">' +
                  (classesLabel || '—') +
                  '</td>' +
                  '<td class="text-end">' +
                  loeActionBtns() +
                  '</td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-student-prev').disabled = state.page <= 1;
          root.querySelector('#loe-student-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function openForm(item) {
      root.querySelector('#loe-student-id').value = item ? item.id : '';
      root.querySelector('#loe-student-name').value = item ? item.full_name : '';
      root.querySelector('#loe-student-code').value = item && item.student_code ? item.student_code : '';
      root.querySelector('#loe-student-email').value = item && item.email ? item.email : '';
      root.querySelector('#loe-student-phone').value = item && item.phone ? item.phone : '';
      formSelect.value = item && item.class_ids && item.class_ids[0] ? String(item.class_ids[0]) : '';
      // When editing, class select is for optional additional enroll on save only if empty id path — keep first class as hint.
      if (item) {
        formSelect.value = item.class_ids && item.class_ids.length ? String(item.class_ids[0]) : '';
      }
      root.querySelector('#loe-student-modal-title').textContent = item ? 'Sửa học sinh' : 'Thêm học sinh';
      if (modal) modal.show();
    }

    root.querySelector('#loe-student-new').addEventListener('click', function () {
      openForm(null);
    });

    root.querySelector('#loe-student-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-student-search').value.trim();
      state.classId = filterSelect.value;
      state.page = 1;
      load();
    });

    root.querySelector('#loe-student-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-student-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });

    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var tr = btn.closest('tr');
      var id = tr && tr.getAttribute('data-id');
      if (!id) return;
      if (btn.classList.contains('loe-edit')) {
        api('/students/' + id).then(openForm).catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
      }
      if (btn.classList.contains('loe-copy')) {
        api('/students/' + id)
          .then(function (item) {
            var payload = {
              full_name: (item.full_name || 'Học sinh') + ' (copy)',
              student_code: item.student_code ? String(item.student_code) + '-copy' : '',
              email: item.email || '',
              phone: item.phone || ''
            };
            return api('/students', { method: 'POST', body: JSON.stringify(payload) }).then(function (created) {
              var classId = item.class_ids && item.class_ids[0] ? item.class_ids[0] : null;
              if (!classId || !created || !created.id) return created;
              return api('/classes/' + classId + '/students', {
                method: 'POST',
                body: JSON.stringify({ student_id: Number(created.id) })
              }).then(function () {
                return created;
              });
            });
          })
          .then(function () {
            showAlert(alertEl, 'Đã copy học sinh.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-del')) {
        if (!window.confirm('Xóa học sinh #' + id + '?')) return;
        api('/students/' + id, { method: 'DELETE' })
          .then(function () {
            showAlert(alertEl, 'Đã xóa học sinh.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });

    root.querySelector('#loe-student-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var id = root.querySelector('#loe-student-id').value;
      var payload = {
        full_name: root.querySelector('#loe-student-name').value.trim(),
        student_code: root.querySelector('#loe-student-code').value.trim(),
        email: root.querySelector('#loe-student-email').value.trim(),
        phone: root.querySelector('#loe-student-phone').value.trim()
      };
      var classId = formSelect.value;
      var req;
      if (id) {
        req = api('/students/' + id, { method: 'PATCH', body: JSON.stringify(payload) }).then(function (student) {
          if (!classId) return student;
          var already = (student.class_ids || []).map(String).indexOf(String(classId)) !== -1;
          if (already) return student;
          return api('/classes/' + classId + '/students', {
            method: 'POST',
            body: JSON.stringify({ student_id: Number(id) })
          }).then(function () {
            return student;
          });
        });
      } else {
        if (classId) payload.class_id = Number(classId);
        req = api('/students', { method: 'POST', body: JSON.stringify(payload) });
      }
      req
        .then(function () {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã lưu học sinh.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    loadClasses()
      .then(load)
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function initSubjects(root) {
    var state = {
      subjectPage: 1,
      subjectSearch: '',
      subjects: [],
      selectedSubjectId: null,
      topics: []
    };
    var subjectRows = root.querySelector('#loe-subject-rows');
    var topicRows = root.querySelector('#loe-topic-rows');
    var alertEl = root.querySelector('#loe-alert');
    var subjectModal = window.bootstrap ? new window.bootstrap.Modal(root.querySelector('#loe-subject-modal')) : null;
    var topicModal = window.bootstrap ? new window.bootstrap.Modal(root.querySelector('#loe-topic-modal')) : null;
    var topicNewBtn = root.querySelector('#loe-topic-new');

    function topicName(id) {
      var found = state.topics.find(function (t) {
        return String(t.id) === String(id);
      });
      return found ? found.name : '#' + id;
    }

    function fillParentSelect(excludeId) {
      var select = root.querySelector('#loe-topic-parent');
      var html = '<option value="">— Không —</option>';
      state.topics.forEach(function (t) {
        if (excludeId && String(t.id) === String(excludeId)) return;
        html += '<option value="' + t.id + '">' + esc(t.name) + '</option>';
      });
      select.innerHTML = html;
    }

    function loadSubjects() {
      hideAlert(alertEl);
      var q =
        '/subjects?page=' +
        state.subjectPage +
        '&per_page=50&search=' +
        encodeURIComponent(state.subjectSearch);
      return api(q).then(function (data) {
        state.subjects = data.items || [];
        root.querySelector('#loe-subject-meta').textContent = 'Tổng ' + (data.total || 0);
        if (!state.subjects.length) {
          subjectRows.innerHTML = '<tr><td colspan="5" class="text-muted">Chưa có môn nào.</td></tr>';
          return;
        }
        subjectRows.innerHTML = state.subjects
          .map(function (item) {
            var active = String(item.id) === String(state.selectedSubjectId) ? ' table-active' : '';
            return (
              '<tr class="loe-subject-row' +
              active +
              '" data-id="' +
              item.id +
              '" style="cursor:pointer">' +
              '<td>' +
              esc(item.name) +
              '</td>' +
              '<td>' +
              esc(item.code || '—') +
              '</td>' +
              '<td>' +
              esc(item.topic_count) +
              '</td>' +
              '<td>' +
              loeStatusBadge(
                item.status === 'archived' ? 'archived' : 'active',
                item.status === 'archived' ? 'Đã lưu trữ' : 'Đang hoạt động'
              ) +
              '</td>' +
              '<td class="text-end">' +
              '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-edit">Sửa</button>' +
              '<button type="button" class="btn btn-sm btn-outline-danger loe-del">Xóa</button>' +
              '</td></tr>'
            );
          })
          .join('');
      });
    }

    function loadTopics() {
      if (!state.selectedSubjectId) {
        topicRows.innerHTML = '<tr><td colspan="3" class="text-muted">Chọn môn để xem chủ đề.</td></tr>';
        root.querySelector('#loe-topic-heading').textContent = 'Chủ đề — chọn một môn';
        root.querySelector('#loe-topic-meta').textContent = '';
        topicNewBtn.disabled = true;
        return Promise.resolve();
      }
      topicNewBtn.disabled = false;
      var subject = state.subjects.find(function (s) {
        return String(s.id) === String(state.selectedSubjectId);
      });
      root.querySelector('#loe-topic-heading').textContent =
        'Chủ đề — ' + (subject ? subject.name : '#' + state.selectedSubjectId);
      return api('/subjects/' + state.selectedSubjectId + '/topics').then(function (data) {
        state.topics = data.items || [];
        root.querySelector('#loe-topic-meta').textContent = 'Tổng ' + state.topics.length;
        if (!state.topics.length) {
          topicRows.innerHTML = '<tr><td colspan="3" class="text-muted">Chưa có chủ đề.</td></tr>';
          return;
        }
        topicRows.innerHTML = state.topics
          .map(function (item) {
            return (
              '<tr data-id="' +
              item.id +
              '">' +
              '<td>' +
              esc(item.name) +
              '</td>' +
              '<td>' +
              esc(item.parent_id ? topicName(item.parent_id) : '—') +
              '</td>' +
              '<td class="text-end">' +
              '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-edit">Sửa</button>' +
              '<button type="button" class="btn btn-sm btn-outline-danger loe-del">Xóa</button>' +
              '</td></tr>'
            );
          })
          .join('');
      });
    }

    function selectSubject(id) {
      state.selectedSubjectId = id;
      return loadSubjects().then(loadTopics);
    }

    root.querySelector('#loe-subject-new').addEventListener('click', function () {
      root.querySelector('#loe-subject-id').value = '';
      root.querySelector('#loe-subject-name').value = '';
      root.querySelector('#loe-subject-code').value = '';
      root.querySelector('#loe-subject-status').value = 'active';
      root.querySelector('#loe-subject-modal-title').textContent = 'Thêm môn';
      if (subjectModal) subjectModal.show();
    });

    root.querySelector('#loe-topic-new').addEventListener('click', function () {
      if (!state.selectedSubjectId) return;
      root.querySelector('#loe-topic-id').value = '';
      root.querySelector('#loe-topic-name').value = '';
      fillParentSelect(null);
      root.querySelector('#loe-topic-parent').value = '';
      root.querySelector('#loe-topic-modal-title').textContent = 'Thêm chủ đề';
      if (topicModal) topicModal.show();
    });

    root.querySelector('#loe-subject-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.subjectSearch = root.querySelector('#loe-subject-search').value.trim();
      state.subjectPage = 1;
      loadSubjects().catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
    });

    subjectRows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      var tr = e.target.closest('tr[data-id]');
      if (!tr) return;
      var id = tr.getAttribute('data-id');
      if (btn && btn.classList.contains('loe-edit')) {
        e.stopPropagation();
        api('/subjects/' + id)
          .then(function (item) {
            root.querySelector('#loe-subject-id').value = item.id;
            root.querySelector('#loe-subject-name').value = item.name;
            root.querySelector('#loe-subject-code').value = item.code || '';
            root.querySelector('#loe-subject-status').value = item.status || 'active';
            root.querySelector('#loe-subject-modal-title').textContent = 'Sửa môn';
            if (subjectModal) subjectModal.show();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
        return;
      }
      if (btn && btn.classList.contains('loe-del')) {
        e.stopPropagation();
        if (!window.confirm('Xóa môn #' + id + ' và toàn bộ chủ đề?')) return;
        api('/subjects/' + id, { method: 'DELETE' })
          .then(function () {
            if (String(state.selectedSubjectId) === String(id)) {
              state.selectedSubjectId = null;
            }
            showAlert(alertEl, 'Đã xóa môn.', 'success');
            return loadSubjects().then(loadTopics);
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
        return;
      }
      selectSubject(id).catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
    });

    topicRows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var tr = btn.closest('tr[data-id]');
      if (!tr) return;
      var id = tr.getAttribute('data-id');
      if (btn.classList.contains('loe-edit')) {
        api('/topics/' + id)
          .then(function (item) {
            root.querySelector('#loe-topic-id').value = item.id;
            root.querySelector('#loe-topic-name').value = item.name;
            fillParentSelect(item.id);
            root.querySelector('#loe-topic-parent').value = item.parent_id || '';
            root.querySelector('#loe-topic-modal-title').textContent = 'Sửa chủ đề';
            if (topicModal) topicModal.show();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-del')) {
        if (!window.confirm('Xóa chủ đề #' + id + '?')) return;
        api('/topics/' + id, { method: 'DELETE' })
          .then(function () {
            showAlert(alertEl, 'Đã xóa chủ đề.', 'success');
            return loadSubjects().then(loadTopics);
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });

    root.querySelector('#loe-subject-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var id = root.querySelector('#loe-subject-id').value;
      var payload = {
        name: root.querySelector('#loe-subject-name').value.trim(),
        code: root.querySelector('#loe-subject-code').value.trim(),
        status: root.querySelector('#loe-subject-status').value
      };
      var req = id
        ? api('/subjects/' + id, { method: 'PATCH', body: JSON.stringify(payload) })
        : api('/subjects', { method: 'POST', body: JSON.stringify(payload) });
      req
        .then(function (item) {
          if (subjectModal) subjectModal.hide();
          showAlert(alertEl, 'Đã lưu môn.', 'success');
          state.selectedSubjectId = item.id;
          return loadSubjects().then(loadTopics);
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelector('#loe-topic-form').addEventListener('submit', function (e) {
      e.preventDefault();
      if (!state.selectedSubjectId) return;
      var id = root.querySelector('#loe-topic-id').value;
      var parent = root.querySelector('#loe-topic-parent').value;
      var payload = {
        name: root.querySelector('#loe-topic-name').value.trim(),
        subject_id: Number(state.selectedSubjectId),
        parent_id: parent ? Number(parent) : null
      };
      var req = id
        ? api('/topics/' + id, { method: 'PATCH', body: JSON.stringify(payload) })
        : api('/topics', { method: 'POST', body: JSON.stringify(payload) });
      req
        .then(function () {
          if (topicModal) topicModal.hide();
          showAlert(alertEl, 'Đã lưu chủ đề.', 'success');
          return loadSubjects().then(loadTopics);
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    loadSubjects().catch(function (err) {
      showAlert(alertEl, err.message, 'danger');
    });
  }

  function initQuestions(root) {
    var state = {
      page: 1,
      perPage: 20,
      search: '',
      type: '',
      subjectId: '',
      total: 0,
      subjects: [],
      topics: []
    };
    var rows = root.querySelector('#loe-question-rows');
    var table = root.querySelector('#loe-question-table');
    var meta = root.querySelector('#loe-question-meta');
    var alertEl = root.querySelector('#loe-alert');
    var modalEl = root.querySelector('#loe-question-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    var subjectFilter = root.querySelector('#loe-question-subject-filter');
    var subjectSelect = root.querySelector('#loe-question-subject');
    var topicSelect = root.querySelector('#loe-question-topic');
    var optionsList = root.querySelector('#loe-options-list');
    var optionsPanel = root.querySelector('#loe-options-panel');
    var fillPanel = root.querySelector('#loe-fill-settings');
    loeInitSortable(table);
    loeMirrorToolbar(root);

    var typeLabels = {
      multiple: 'Trắc nghiệm 1 đáp án',
      multi: 'Nhiều đáp án',
      true_false: 'Đúng / Sai',
      fill: 'Điền khuyết',
      essay: 'Tự luận'
    };

    function subjectName(id) {
      var found = state.subjects.find(function (s) {
        return String(s.id) === String(id);
      });
      return found ? found.name : id ? '#' + id : '—';
    }

    function fillSubjects() {
      var filterHtml = '<option value="">Tất cả môn</option>';
      var formHtml = '<option value="">— Không —</option>';
      state.subjects.forEach(function (s) {
        filterHtml += '<option value="' + s.id + '">' + esc(s.name) + '</option>';
        formHtml += '<option value="' + s.id + '">' + esc(s.name) + '</option>';
      });
      subjectFilter.innerHTML = filterHtml;
      subjectSelect.innerHTML = formHtml;
      subjectFilter.value = state.subjectId;
    }

    function fillTopics(selectedTopicId) {
      var html = '<option value="">— Không —</option>';
      state.topics.forEach(function (t) {
        html += '<option value="' + t.id + '">' + esc(t.name) + '</option>';
      });
      topicSelect.innerHTML = html;
      if (selectedTopicId) topicSelect.value = String(selectedTopicId);
    }

    function loadSubjects() {
      return api('/subjects?per_page=100').then(function (data) {
        state.subjects = data.items || [];
        fillSubjects();
      });
    }

    function loadTopicsForSubject(subjectId, selectedTopicId) {
      if (!subjectId) {
        state.topics = [];
        fillTopics(null);
        return Promise.resolve();
      }
      return api('/subjects/' + subjectId + '/topics').then(function (data) {
        state.topics = data.items || [];
        fillTopics(selectedTopicId || null);
      });
    }

    function optionInputType() {
      var type = root.querySelector('#loe-question-type').value;
      return type === 'multi' ? 'checkbox' : 'radio';
    }

    function nextOptionLabel() {
      var n = optionsList.querySelectorAll('.loe-option-row').length;
      return String.fromCharCode(65 + Math.min(n, 25));
    }

    function syncOptionUi(forceTrueFalseReset) {
      var type = root.querySelector('#loe-question-type').value;
      var needsOptions = type === 'multiple' || type === 'multi' || type === 'true_false';
      optionsPanel.classList.toggle('d-none', !needsOptions);
      fillPanel.classList.toggle('d-none', type !== 'fill');
      root.querySelector('#loe-option-add').classList.toggle('d-none', type === 'true_false');
      var hint = optionsPanel.querySelector('.form-text');
      if (hint) {
        hint.textContent =
          type === 'multi'
            ? 'Có thể chọn nhiều đáp án đúng.'
            : type === 'true_false'
              ? 'Chọn đúng một trong hai lựa chọn Đúng / Sai.'
              : 'Đánh dấu đáp án đúng. Trắc nghiệm 1 đáp án chỉ chọn một.';
      }
      if (type === 'true_false' && (forceTrueFalseReset || optionsList.children.length !== 2)) {
        optionsList.innerHTML = '';
        addOptionRow({ label: 'Đúng', content: 'Đúng', is_correct: true });
        addOptionRow({ label: 'Sai', content: 'Sai', is_correct: false });
      }
      Array.prototype.forEach.call(optionsList.querySelectorAll('input[data-correct]'), function (input) {
        input.type = optionInputType();
        input.name = 'loe-correct';
      });
    }

    function addOptionRow(opt) {
      opt = opt || {};
      var label = opt.label != null && opt.label !== '' ? opt.label : nextOptionLabel();
      var row = document.createElement('div');
      row.className = 'input-group mb-2 loe-option-row';
      row.innerHTML =
        '<span class="input-group-text">' +
        '<input type="' +
        optionInputType() +
        '" name="loe-correct" data-correct ' +
        (opt.is_correct ? 'checked' : '') +
        ' title="Đáp án đúng" />' +
        '</span>' +
        '<input type="text" class="form-control" data-label placeholder="Nhãn" value="' +
        esc(label) +
        '" style="max-width:5rem" />' +
        '<input type="text" class="form-control" data-content placeholder="Nội dung lựa chọn" value="' +
        esc(opt.content || '') +
        '" required />' +
        '<button type="button" class="btn btn-outline-danger loe-option-remove">&times;</button>';
      optionsList.appendChild(row);
    }

    function collectOptions() {
      var opts = [];
      Array.prototype.forEach.call(optionsList.querySelectorAll('.loe-option-row'), function (row) {
        opts.push({
          label: row.querySelector('[data-label]').value.trim(),
          content: row.querySelector('[data-content]').value.trim(),
          is_correct: !!row.querySelector('[data-correct]').checked
        });
      });
      return opts;
    }

    function load() {
      hideAlert(alertEl);
      var q =
        '/questions?page=' +
        state.page +
        '&per_page=' +
        state.perPage +
        '&search=' +
        encodeURIComponent(state.search) +
        '&type=' +
        encodeURIComponent(state.type);
      if (state.subjectId) q += '&subject_id=' + encodeURIComponent(state.subjectId);
      return api(q)
        .then(function (data) {
          state.total = data.total || 0;
          if (table) table.setAttribute('data-loe-stt-base', String(loeStt(state.page, state.perPage, 0)));
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="7" class="text-muted">Chưa có câu hỏi nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item, index) {
                var stem = item.stem.length > 80 ? item.stem.slice(0, 80) + '…' : item.stem;
                var typeLabel = typeLabels[item.type] || item.type;
                var subj = subjectName(item.subject_id);
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td class="loe-grid-stt">' +
                  loeStt(state.page, state.perPage, index) +
                  '</td>' +
                  '<td class="loe-grid-clip" data-sort-value="' +
                  esc(item.stem) +
                  '">' +
                  esc(stem) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(typeLabel) +
                  '">' +
                  loeTypeBadge(item.type, typeLabel) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(subj) +
                  '">' +
                  esc(subj) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.default_score) +
                  '">' +
                  esc(item.default_score) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.option_count) +
                  '">' +
                  esc(item.option_count) +
                  '</td>' +
                  '<td class="text-end text-nowrap">' +
                  '<span class="me-1">' +
                  loeShareStatusBadge(item.visibility, item.moderation_status) +
                  '</span>' +
                  '<button type="button" class="btn btn-sm btn-outline-secondary me-1 loe-share">' +
                  (item.visibility === 'public' ? 'Riêng tư' : 'Công khai') +
                  '</button>' +
                  loeActionBtns() +
                  '</td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-question-prev').disabled = state.page <= 1;
          root.querySelector('#loe-question-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function openForm(item) {
      root.querySelector('#loe-question-id').value = item ? item.id : '';
      root.querySelector('#loe-question-stem').value = item ? item.stem : '';
      root.querySelector('#loe-question-type').value = item ? item.type : 'multiple';
      root.querySelector('#loe-question-score').value = item ? item.default_score : 1;
      root.querySelector('#loe-question-difficulty').value = item && item.difficulty ? item.difficulty : '';
      root.querySelector('#loe-question-status').value = item ? item.status : 'active';
      root.querySelector('#loe-question-explanation').value = item && item.explanation ? item.explanation : '';
      root.querySelector('#loe-question-modal-title').textContent = item ? 'Sửa câu hỏi' : 'Thêm câu hỏi';
      subjectSelect.value = item && item.subject_id ? String(item.subject_id) : '';
      var fillAnswers = '';
      if (item && item.settings && item.settings.accepted_answers) {
        fillAnswers = (item.settings.accepted_answers || []).join('\n');
      }
      root.querySelector('#loe-fill-answers').value = fillAnswers;
      optionsList.innerHTML = '';
      return loadTopicsForSubject(subjectSelect.value, item && item.topic_id ? item.topic_id : null).then(function () {
        if (item && item.options && item.options.length) {
          item.options.forEach(function (opt) {
            addOptionRow(opt);
          });
        } else if (!item) {
          addOptionRow({ label: 'A', content: '', is_correct: true });
          addOptionRow({ label: 'B', content: '', is_correct: false });
        }
        syncOptionUi();
        if (modal) modal.show();
      });
    }

    root.querySelector('#loe-question-new').addEventListener('click', function () {
      openForm(null).catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
    });

    root.querySelector('#loe-question-type').addEventListener('change', function () {
      syncOptionUi(true);
    });
    root.querySelector('#loe-option-add').addEventListener('click', function () {
      addOptionRow({ content: '', is_correct: false });
      syncOptionUi(false);
    });
    optionsList.addEventListener('click', function (e) {
      var btn = e.target.closest('.loe-option-remove');
      if (!btn) return;
      var row = btn.closest('.loe-option-row');
      if (row) row.remove();
    });

    subjectSelect.addEventListener('change', function () {
      loadTopicsForSubject(subjectSelect.value, null).catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
    });

    root.querySelector('#loe-question-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-question-search').value.trim();
      state.type = root.querySelector('#loe-question-type-filter').value;
      state.subjectId = subjectFilter.value;
      state.page = 1;
      load();
    });

    root.querySelector('#loe-question-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-question-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });

    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var tr = btn.closest('tr[data-id]');
      if (!tr) return;
      var id = tr.getAttribute('data-id');
      if (btn.classList.contains('loe-edit')) {
        api('/questions/' + id)
          .then(function (item) {
            return openForm(item);
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-copy')) {
        api('/questions/' + id)
          .then(function (item) {
            var payload = {
              stem: (item.stem || 'Câu hỏi') + ' (copy)',
              type: item.type,
              subject_id: item.subject_id || null,
              topic_id: item.topic_id || null,
              default_score: item.default_score,
              difficulty: item.difficulty || '',
              status: item.status || 'active',
              explanation: item.explanation || '',
              settings: item.settings || {},
              options: (item.options || []).map(function (opt) {
                return {
                  label: opt.label || '',
                  content: opt.content || '',
                  is_correct: !!opt.is_correct
                };
              })
            };
            return api('/questions', { method: 'POST', body: JSON.stringify(payload) });
          })
          .then(function () {
            showAlert(alertEl, 'Đã copy câu hỏi.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-share')) {
        var makePublic = btn.textContent.indexOf('Công khai') !== -1;
        if (!window.confirm(makePublic ? 'Đưa câu hỏi lên thư viện công khai?' : 'Chuyển về riêng tư?')) return;
        api('/questions/' + id + '/visibility', {
          method: 'POST',
          body: JSON.stringify({ visibility: makePublic ? 'public' : 'private' })
        })
          .then(function () {
            showAlert(alertEl, makePublic ? 'Đã gửi công khai / chờ duyệt.' : 'Đã chuyển riêng tư.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-del')) {
        if (!window.confirm('Xóa câu hỏi #' + id + '?')) return;
        api('/questions/' + id, { method: 'DELETE' })
          .then(function () {
            showAlert(alertEl, 'Đã xóa câu hỏi.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });

    root.querySelector('#loe-question-form').addEventListener('submit', function (e) {
      e.preventDefault();
      var id = root.querySelector('#loe-question-id').value;
      var type = root.querySelector('#loe-question-type').value;
      var payload = {
        stem: root.querySelector('#loe-question-stem').value.trim(),
        type: type,
        subject_id: subjectSelect.value ? Number(subjectSelect.value) : null,
        topic_id: topicSelect.value ? Number(topicSelect.value) : null,
        default_score: Number(root.querySelector('#loe-question-score').value || 1),
        difficulty: root.querySelector('#loe-question-difficulty').value.trim(),
        status: root.querySelector('#loe-question-status').value,
        explanation: root.querySelector('#loe-question-explanation').value.trim()
      };
      if (type === 'fill') {
        payload.settings = {
          accepted_answers: root
            .querySelector('#loe-fill-answers')
            .value.split('\n')
            .map(function (line) {
              return line.trim();
            })
            .filter(Boolean)
        };
        payload.options = [];
      } else if (type === 'essay') {
        payload.options = [];
      } else {
        payload.options = collectOptions();
      }
      var req = id
        ? api('/questions/' + id, { method: 'PATCH', body: JSON.stringify(payload) })
        : api('/questions', { method: 'POST', body: JSON.stringify(payload) });
      req
        .then(function () {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã lưu câu hỏi.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    loadSubjects()
      .then(load)
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function initExams(root) {
    var state = {
      page: 1,
      perPage: 20,
      search: '',
      status: '',
      total: 0,
      subjects: [],
      classes: [],
      bank: [],
      selectedIds: []
    };
    var rows = root.querySelector('#loe-exam-rows');
    var table = root.querySelector('#loe-exam-table');
    loeInitSortable(table);
    loeMirrorToolbar(root);
    var meta = root.querySelector('#loe-exam-meta');
    var alertEl = root.querySelector('#loe-alert');
    var modalEl = root.querySelector('#loe-exam-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    var subjectSelect = root.querySelector('#loe-exam-subject');
    var classSelect = root.querySelector('#loe-exam-class');
    var picker = root.querySelector('#loe-exam-question-picker');
    var publishBtn = root.querySelector('#loe-exam-publish');
    var closeBtn = root.querySelector('#loe-exam-close');

    var statusLabels = {
      draft: 'Nháp',
      published: 'Đã xuất bản',
      closed: 'Đã đóng'
    };
    var typeLabels = {
      multiple: 'Trắc nghiệm',
      multi: 'Nhiều đáp án',
      true_false: 'Đúng/Sai',
      fill: 'Điền khuyết',
      essay: 'Tự luận'
    };

    function updateSelectedMeta() {
      root.querySelector('#loe-exam-selected-meta').textContent = state.selectedIds.length + ' câu';
    }

    function renderPicker() {
      if (!state.bank.length) {
        picker.innerHTML = '<div class="text-muted small">Chưa có câu hỏi trong ngân hàng.</div>';
        return;
      }
      picker.innerHTML = state.bank
        .map(function (q) {
          var checked = state.selectedIds.indexOf(q.id) !== -1 ? ' checked' : '';
          var stem = q.stem.length > 90 ? q.stem.slice(0, 90) + '…' : q.stem;
          return (
            '<label class="d-flex gap-2 align-items-start border-bottom py-2 mb-0">' +
            '<input type="checkbox" class="form-check-input mt-1" data-qid="' +
            q.id +
            '"' +
            checked +
            ' />' +
            '<span>' +
            loeTypeBadge(q.type, typeLabels[q.type] || q.type) +
            ' ' +
            esc(stem) +
            ' <span class="text-muted">(' +
            esc(q.default_score) +
            'đ)</span></span></label>'
          );
        })
        .join('');
      updateSelectedMeta();
    }

    function loadLookups() {
      return Promise.all([
        api('/subjects?per_page=100'),
        api('/classes?per_page=100'),
        api('/questions?per_page=100')
      ]).then(function (results) {
        state.subjects = results[0].items || [];
        state.classes = results[1].items || [];
        state.bank = results[2].items || [];
        var sHtml = '<option value="">— Không —</option>';
        state.subjects.forEach(function (s) {
          sHtml += '<option value="' + s.id + '">' + esc(s.name) + '</option>';
        });
        subjectSelect.innerHTML = sHtml;
        var cHtml = '<option value="">— Không —</option>';
        state.classes.forEach(function (c) {
          cHtml += '<option value="' + c.id + '">' + esc(c.name) + '</option>';
        });
        classSelect.innerHTML = cHtml;
        renderPicker();
      });
    }

    function load() {
      hideAlert(alertEl);
      var q =
        '/exams?page=' +
        state.page +
        '&per_page=' +
        state.perPage +
        '&search=' +
        encodeURIComponent(state.search) +
        '&status=' +
        encodeURIComponent(state.status);
      return api(q)
        .then(function (data) {
          state.total = data.total || 0;
          if (table) table.setAttribute('data-loe-stt-base', String(loeStt(state.page, state.perPage, 0)));
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="7" class="text-muted">Chưa có đề thi nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item, index) {
                var statusLabel = statusLabels[item.status] || item.status;
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td class="loe-grid-stt">' +
                  loeStt(state.page, state.perPage, index) +
                  '</td>' +
                  '<td class="loe-grid-clip" data-sort-value="' +
                  esc(item.title) +
                  '">' +
                  esc(item.title) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.public_slug) +
                  '"><code>' +
                  esc(item.public_slug) +
                  '</code><div class="small"><a href="' +
                  esc((window.loeAdmin && loeAdmin.siteUrl ? loeAdmin.siteUrl.replace(/\/$/, '') : '') + '/loe/exam/' + item.public_slug) +
                  '" target="_blank" rel="noopener">Link HS</a></div></td>' +
                  '<td data-sort-value="' +
                  esc(item.question_count) +
                  '">' +
                  esc(item.question_count) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(item.total_score) +
                  '">' +
                  esc(item.total_score) +
                  '</td>' +
                  '<td data-sort-value="' +
                  esc(statusLabel) +
                  '">' +
                  loeStatusBadge(item.status, statusLabel) +
                  '</td>' +
                  '<td class="text-end text-nowrap">' +
                  '<a class="btn btn-sm btn-outline-secondary me-1" href="admin.php?page=lvt-online-exam-grading&amp;exam_id=' +
                  item.id +
                  '">Chấm</a>' +
                  '<a class="btn btn-sm btn-outline-info me-1" href="admin.php?page=lvt-online-exam-analytics&amp;exam_id=' +
                  item.id +
                  '">TK</a>' +
                  '<button type="button" class="btn btn-sm btn-outline-secondary me-1 loe-copy">Copy</button>' +
                  '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-edit">Sửa</button>' +
                  (item.status === 'draft'
                    ? '<button type="button" class="btn btn-sm btn-outline-success me-1 loe-publish">Xuất bản</button>'
                    : '') +
                  (item.status === 'published'
                    ? '<button type="button" class="btn btn-sm btn-outline-warning me-1 loe-close">Đóng</button>'
                    : '') +
                  '<button type="button" class="btn btn-sm btn-outline-danger loe-del">Xóa</button>' +
                  '</td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-exam-prev').disabled = state.page <= 1;
          root.querySelector('#loe-exam-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function openForm(item) {
      root.querySelector('#loe-exam-id').value = item ? item.id : '';
      root.querySelector('#loe-exam-title').value = item ? item.title : '';
      root.querySelector('#loe-exam-description').value = item && item.description ? item.description : '';
      subjectSelect.value = item && item.subject_id ? String(item.subject_id) : '';
      root.querySelector('#loe-exam-duration').value = item && item.duration_minutes ? item.duration_minutes : '';
      root.querySelector('#loe-exam-pass').value = item && item.pass_score != null ? item.pass_score : '';
      root.querySelector('#loe-exam-shuffle-q').checked = !!(item && item.shuffle_questions);
      root.querySelector('#loe-exam-shuffle-o').checked = !!(item && item.shuffle_options);
      classSelect.value = '';
      if (item && item.assignments && item.assignments.length) {
        var cls = item.assignments.find(function (a) {
          return a.class_id;
        });
        if (cls) classSelect.value = String(cls.class_id);
      }
      state.selectedIds = item && item.questions
        ? item.questions.map(function (q) {
            return q.question_id;
          })
        : [];
      root.querySelector('#loe-exam-modal-title').textContent = item ? 'Sửa đề thi' : 'Thêm đề thi';
      publishBtn.classList.toggle('d-none', !(item && item.status === 'draft'));
      closeBtn.classList.toggle('d-none', !(item && item.status === 'published'));
      renderPicker();
      if (modal) modal.show();
    }

    picker.addEventListener('change', function (e) {
      var input = e.target.closest('input[data-qid]');
      if (!input) return;
      var qid = Number(input.getAttribute('data-qid'));
      var idx = state.selectedIds.indexOf(qid);
      if (input.checked && idx === -1) state.selectedIds.push(qid);
      if (!input.checked && idx !== -1) state.selectedIds.splice(idx, 1);
      updateSelectedMeta();
    });

    root.querySelector('#loe-exam-new').addEventListener('click', function () {
      openForm(null);
    });

    root.querySelector('#loe-exam-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-exam-search').value.trim();
      state.status = root.querySelector('#loe-exam-status-filter').value;
      state.page = 1;
      load();
    });

    root.querySelector('#loe-exam-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-exam-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });

    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var tr = btn.closest('tr[data-id]');
      if (!tr) return;
      var id = tr.getAttribute('data-id');
      if (btn.classList.contains('loe-edit')) {
        api('/exams/' + id)
          .then(openForm)
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-copy')) {
        api('/exams/' + id)
          .then(function (item) {
            var payload = {
              title: (item.title || 'Đề thi') + ' (copy)',
              description: item.description || '',
              subject_id: item.subject_id || null,
              duration_minutes: item.duration_minutes || null,
              pass_score: item.pass_score,
              shuffle_questions: !!item.shuffle_questions,
              shuffle_options: !!item.shuffle_options,
              question_ids: (item.questions || []).map(function (q) {
                return q.question_id;
              })
            };
            var classId =
              item.assignments && item.assignments.length && item.assignments[0].class_id
                ? item.assignments[0].class_id
                : null;
            return api('/exams', { method: 'POST', body: JSON.stringify(payload) }).then(function (exam) {
              if (!classId || !exam || !exam.id) return exam;
              return api('/exams/' + exam.id + '/assignments', {
                method: 'POST',
                body: JSON.stringify({ class_id: Number(classId) })
              }).then(function () {
                return exam;
              });
            });
          })
          .then(function () {
            showAlert(alertEl, 'Đã copy đề thi.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-publish')) {
        api('/exams/' + id + '/publish', { method: 'POST', body: '{}' })
          .then(function () {
            showAlert(alertEl, 'Đã xuất bản đề thi.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-close')) {
        api('/exams/' + id + '/close', { method: 'POST', body: '{}' })
          .then(function () {
            showAlert(alertEl, 'Đã đóng đề thi.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-del')) {
        if (!window.confirm('Xóa đề thi #' + id + '?')) return;
        api('/exams/' + id, { method: 'DELETE' })
          .then(function () {
            showAlert(alertEl, 'Đã xóa đề thi.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });

    function saveExam(thenPublish) {
      var id = root.querySelector('#loe-exam-id').value;
      var payload = {
        title: root.querySelector('#loe-exam-title').value.trim(),
        description: root.querySelector('#loe-exam-description').value.trim(),
        subject_id: subjectSelect.value ? Number(subjectSelect.value) : null,
        duration_minutes: root.querySelector('#loe-exam-duration').value
          ? Number(root.querySelector('#loe-exam-duration').value)
          : null,
        pass_score: root.querySelector('#loe-exam-pass').value
          ? Number(root.querySelector('#loe-exam-pass').value)
          : null,
        shuffle_questions: root.querySelector('#loe-exam-shuffle-q').checked,
        shuffle_options: root.querySelector('#loe-exam-shuffle-o').checked,
        question_ids: state.selectedIds.slice()
      };
      var req = id
        ? api('/exams/' + id, { method: 'PATCH', body: JSON.stringify(payload) })
        : api('/exams', { method: 'POST', body: JSON.stringify(payload) });
      return req
        .then(function (exam) {
          var classId = classSelect.value;
          if (!classId) return exam;
          var already =
            exam.assignments &&
            exam.assignments.some(function (a) {
              return String(a.class_id) === String(classId);
            });
          if (already) return exam;
          return api('/exams/' + exam.id + '/assignments', {
            method: 'POST',
            body: JSON.stringify({ class_id: Number(classId) })
          }).then(function () {
            return exam;
          });
        })
        .then(function (exam) {
          if (!thenPublish) return exam;
          return api('/exams/' + exam.id + '/publish', { method: 'POST', body: '{}' });
        });
    }

    root.querySelector('#loe-exam-form').addEventListener('submit', function (e) {
      e.preventDefault();
      saveExam(false)
        .then(function () {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã lưu đề thi.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    publishBtn.addEventListener('click', function () {
      saveExam(true)
        .then(function () {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã xuất bản đề thi.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    closeBtn.addEventListener('click', function () {
      var id = root.querySelector('#loe-exam-id').value;
      if (!id) return;
      api('/exams/' + id + '/close', { method: 'POST', body: '{}' })
        .then(function () {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã đóng đề thi.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    loadLookups()
      .then(load)
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function initGrading(root) {
    var state = { page: 1, perPage: 20, total: 0, examId: '' };
    var rows = root.querySelector('#loe-grade-rows');
    var meta = root.querySelector('#loe-grade-meta');
    var alertEl = root.querySelector('#loe-alert');
    var examSelect = root.querySelector('#loe-grade-exam');
    var detailEl = root.querySelector('#loe-grade-detail');
    var modalEl = root.querySelector('#loe-grade-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    var statusLabels = {
      in_progress: 'Đang làm',
      submitted: 'Đã nộp',
      graded: 'Đã chấm',
      expired: 'Hết hạn'
    };
    var resultLabels = {
      partial: 'Tạm thời',
      final: 'Chính thức'
    };
    var typeLabels = {
      multiple: 'TN',
      multi: 'Nhiều ĐA',
      true_false: 'Đ/S',
      fill: 'Điền',
      essay: 'Tự luận'
    };

    var params = new URLSearchParams(window.location.search);
    var presetExam = params.get('exam_id') || '';

    function loadExams() {
      return api('/exams?per_page=100').then(function (data) {
        var html = '<option value="">— Chọn đề —</option>';
        (data.items || []).forEach(function (exam) {
          html +=
            '<option value="' +
            exam.id +
            '">' +
            esc(exam.title) +
            ' (' +
            esc(exam.status) +
            ')</option>';
        });
        examSelect.innerHTML = html;
        if (presetExam) {
          examSelect.value = String(presetExam);
          state.examId = String(presetExam);
        }
      });
    }

    function loadAttempts() {
      hideAlert(alertEl);
      if (!state.examId) {
        rows.innerHTML =
          '<tr><td colspan="7" class="text-muted">Chọn đề thi để xem bài làm.</td></tr>';
        meta.textContent = '';
        root.querySelector('#loe-grade-prev').disabled = true;
        root.querySelector('#loe-grade-next').disabled = true;
        return Promise.resolve();
      }
      return api(
        '/exams/' +
          state.examId +
          '/results?page=' +
          state.page +
          '&per_page=' +
          state.perPage
      )
        .then(function (data) {
          state.total = data.total || 0;
          if (!data.items || !data.items.length) {
            rows.innerHTML =
              '<tr><td colspan="7" class="text-muted">Chưa có bài làm nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item) {
                var score = item.result
                  ? item.result.score_total +
                    '/' +
                    item.result.score_max +
                    ' (' +
                    item.result.percent +
                    '%)'
                  : '—';
                var pending = item.pending_essays || 0;
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td>' +
                  esc(item.student_name) +
                  '</td>' +
                  '<td class="small">' +
                  esc(item.student_code || '—') +
                  '<br/>' +
                  esc(item.student_class_label || '—') +
                  '</td>' +
                  '<td>' +
                  loeStatusBadge(item.status, statusLabels[item.status] || item.status) +
                  (item.result
                    ? ' ' +
                      loeStatusBadge(
                        item.result.status,
                        resultLabels[item.result.status] || item.result.status
                      )
                    : '') +
                  '</td>' +
                  '<td>' +
                  esc(score) +
                  '</td>' +
                  '<td>' +
                  (pending
                    ? '<span class="badge text-bg-warning">' + pending + ' chờ</span>'
                    : '0') +
                  '</td>' +
                  '<td class="small">' +
                  esc(item.submitted_at || '—') +
                  '</td>' +
                  '<td class="text-end">' +
                  '<button type="button" class="btn btn-sm btn-outline-primary loe-open">Chi tiết</button>' +
                  '</td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-grade-prev').disabled = state.page <= 1;
          root.querySelector('#loe-grade-next').disabled =
            state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function answerText(q) {
      if (!q.answer) return '<em class="text-muted">Chưa trả lời</em>';
      if (q.type === 'essay' || q.type === 'fill') {
        return esc((q.answer.text || '').toString());
      }
      if (q.type === 'multiple' || q.type === 'true_false') {
        var oid = q.answer.option_id;
        var opt = (q.options || []).find(function (o) {
          return Number(o.id) === Number(oid);
        });
        if (opt) return esc((opt.label ? opt.label + '. ' : '') + opt.content);
        if (typeof q.answer.value !== 'undefined') {
          return esc(q.answer.value ? 'Đúng' : 'Sai');
        }
        return esc(String(oid || ''));
      }
      if (q.type === 'multi') {
        var ids = q.answer.option_ids || [];
        return (q.options || [])
          .filter(function (o) {
            return ids.indexOf(o.id) !== -1 || ids.indexOf(String(o.id)) !== -1;
          })
          .map(function (o) {
            return esc((o.label ? o.label + '. ' : '') + o.content);
          })
          .join('<br/>');
      }
      return esc(JSON.stringify(q.answer));
    }

    function renderDetail(attempt) {
      var result = attempt.result;
      var header =
        '<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">' +
        '<div><strong>' +
        esc(attempt.student_name) +
        '</strong>' +
        '<div class="small text-muted">' +
        esc(attempt.exam_title || '') +
        ' · ' +
        esc(statusLabels[attempt.status] || attempt.status) +
        '</div></div>' +
        '<div class="text-end">' +
        (result
          ? '<div class="fw-semibold">' +
            esc(result.score_total + ' / ' + result.score_max) +
            ' · ' +
            esc(result.percent) +
            '%</div><div class="small">Kết quả: ' +
            esc(resultLabels[result.status] || result.status) +
            '</div>'
          : '') +
        (attempt.pending_essays
          ? '<div class="small text-warning">Còn ' +
            attempt.pending_essays +
            ' câu tự luận chưa chấm</div>'
          : '<div class="small text-success">Đã chấm hết tự luận</div>') +
        '</div></div>';

      var body = (attempt.questions || [])
        .map(function (q, idx) {
          var pending = !!q.pending_essay;
          var scoreLine =
            q.score != null
              ? esc(q.score) + ' / ' + esc(q.score_max)
              : '— / ' + esc(q.score_max);
          var form = '';
          if (q.type === 'essay') {
            form =
              '<form class="row g-2 align-items-end loe-essay-form" data-aq="' +
              q.attempt_question_id +
              '">' +
              '<div class="col-md-3"><label class="form-label">Điểm (tối đa ' +
              esc(q.score_max) +
              ')</label><input type="number" step="0.01" min="0" max="' +
              esc(q.score_max) +
              '" class="form-control loe-essay-score" value="' +
              (q.score != null ? esc(q.score) : '') +
              '" required /></div>' +
              '<div class="col-md-6"><label class="form-label">Nhận xét</label><input type="text" class="form-control loe-essay-feedback" value="' +
              esc(q.feedback || '') +
              '" maxlength="1000" /></div>' +
              '<div class="col-md-3"><button type="submit" class="btn btn-primary w-100">' +
              (pending ? 'Chấm điểm' : 'Cập nhật') +
              '</button></div></form>';
          }
          return (
            '<div class="loe-grade-q' +
            (pending ? ' pending' : '') +
            '">' +
            '<div class="d-flex justify-content-between gap-2 mb-2">' +
            '<div><span class="badge text-bg-secondary me-1">#' +
            (idx + 1) +
            '</span> ' +
            loeTypeBadge(q.type, typeLabels[q.type] || q.type) +
            ' ' +
            (q.auto_graded ? '<span class="badge text-bg-info">Auto</span>' : '') +
            (pending ? ' <span class="badge text-bg-warning">Chờ chấm</span>' : '') +
            '</div><div class="small fw-semibold">' +
            scoreLine +
            '</div></div>' +
            '<div class="mb-2">' +
            esc(q.stem) +
            '</div>' +
            '<div class="small text-muted mb-1">Trả lời</div>' +
            '<div class="loe-grade-answer mb-2">' +
            answerText(q) +
            '</div>' +
            (q.feedback
              ? '<div class="small mb-2"><strong>Nhận xét:</strong> ' + esc(q.feedback) + '</div>'
              : '') +
            form +
            '</div>'
          );
        })
        .join('');

      detailEl.innerHTML =
        '<div id="loe-grade-modal-alert" class="alert d-none" role="alert"></div>' + header + body;
      detailEl.setAttribute('data-attempt-id', String(attempt.id));
      root.querySelector('#loe-grade-modal-title').textContent =
        'Bài #' + attempt.id + ' — ' + (attempt.student_name || '');
    }

    function openAttempt(id) {
      detailEl.innerHTML = '<div class="text-muted">Đang tải…</div>';
      if (modal) modal.show();
      return api('/attempts/' + id)
        .then(function (attempt) {
          renderDetail(attempt);
        })
        .catch(function (err) {
          detailEl.innerHTML = '<div class="alert alert-danger">' + esc(err.message) + '</div>';
        });
    }

    root.querySelector('#loe-grade-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.examId = examSelect.value;
      state.page = 1;
      loadAttempts();
    });

    root.querySelector('#loe-grade-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        loadAttempts();
      }
    });
    root.querySelector('#loe-grade-next').addEventListener('click', function () {
      state.page += 1;
      loadAttempts();
    });

    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button.loe-open');
      if (!btn) return;
      var tr = btn.closest('tr[data-id]');
      if (!tr) return;
      openAttempt(tr.getAttribute('data-id'));
    });

    detailEl.addEventListener('submit', function (e) {
      var form = e.target.closest('form.loe-essay-form');
      if (!form) return;
      e.preventDefault();
      var attemptId = detailEl.getAttribute('data-attempt-id');
      var aq = form.getAttribute('data-aq');
      var score = form.querySelector('.loe-essay-score').value;
      var feedback = form.querySelector('.loe-essay-feedback').value;
      api('/attempts/' + attemptId + '/grade-essay', {
        method: 'POST',
        body: JSON.stringify({
          attempt_question_id: Number(aq),
          score: Number(score),
          feedback: feedback
        })
      })
        .then(function (attempt) {
          renderDetail(attempt);
          var modalAlert = detailEl.querySelector('#loe-grade-modal-alert');
          showAlert(modalAlert, 'Đã lưu điểm tự luận.', 'success');
          showAlert(alertEl, 'Đã chấm câu tự luận.', 'success');
          loadAttempts();
        })
        .catch(function (err) {
          var modalAlert = detailEl.querySelector('#loe-grade-modal-alert');
          showAlert(modalAlert, err.message, 'danger');
          showAlert(alertEl, err.message, 'danger');
        });
    });

    loadExams()
      .then(function () {
        if (state.examId) return loadAttempts();
      })
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function initAnalytics(root) {
    var examSelect = root.querySelector('#loe-analytics-exam');
    var alertEl = root.querySelector('#loe-alert');
    var emptyEl = root.querySelector('#loe-analytics-empty');
    var bodyEl = root.querySelector('#loe-analytics-body');
    var kpisEl = root.querySelector('#loe-analytics-kpis');
    var statusEl = root.querySelector('#loe-analytics-status');
    var bucketsEl = root.querySelector('#loe-analytics-buckets');
    var questionsEl = root.querySelector('#loe-analytics-questions');
    var typeLabels = {
      multiple: 'TN',
      multi: 'Nhiều ĐA',
      true_false: 'Đ/S',
      fill: 'Điền',
      essay: 'Tự luận'
    };
    var params = new URLSearchParams(window.location.search);
    var presetExam = params.get('exam_id') || '';

    function kpi(label, value) {
      return (
        '<div class="col-6 col-md-4 col-xl-2"><div class="loe-kpi"><div class="loe-kpi-value">' +
        esc(value == null ? '—' : value) +
        '</div><div class="loe-kpi-label">' +
        esc(label) +
        '</div></div></div>'
      );
    }

    function barRows(items, soft) {
      var max = 1;
      items.forEach(function (item) {
        if (item.count > max) max = item.count;
      });
      return items
        .map(function (item) {
          var pct = Math.round((item.count / max) * 100);
          return (
            '<div class="loe-bar-row"><div class="small">' +
            esc(item.label) +
            '</div><div class="loe-bar-track"><div class="loe-bar-fill' +
            (soft ? ' soft' : '') +
            '" style="width:' +
            pct +
            '%"></div></div><div class="small text-end">' +
            esc(item.count) +
            '</div></div>'
          );
        })
        .join('');
    }

    function loadExams() {
      return api('/exams?per_page=100').then(function (data) {
        var html = '<option value="">— Chọn đề —</option>';
        (data.items || []).forEach(function (exam) {
          html +=
            '<option value="' +
            exam.id +
            '">' +
            esc(exam.title) +
            ' (' +
            esc(exam.status) +
            ')</option>';
        });
        examSelect.innerHTML = html;
        if (presetExam) examSelect.value = String(presetExam);
      });
    }

    function render(data) {
      var s = data.summary || {};
      emptyEl.classList.add('d-none');
      bodyEl.classList.remove('d-none');
      kpisEl.innerHTML =
        kpi('Tổng bài', s.attempts_total) +
        kpi('Đã chấm', s.attempts_graded) +
        kpi('Chờ TL', s.pending_essays) +
        kpi('TB %', s.avg_percent != null ? s.avg_percent + '%' : '—') +
        kpi('Trung vị', s.median_percent != null ? s.median_percent + '%' : '—') +
        kpi('Đạt', s.pass_rate != null ? s.pass_rate + '%' : '—');

      statusEl.innerHTML = barRows(
        [
          { label: 'Đang làm', count: s.attempts_in_progress || 0 },
          { label: 'Đã nộp', count: s.attempts_submitted || 0 },
          { label: 'Đã chấm', count: s.attempts_graded || 0 },
          { label: 'Hết hạn', count: s.attempts_expired || 0 },
          { label: 'Kết quả tạm', count: s.results_partial || 0 },
          { label: 'Kết quả cuối', count: s.results_final || 0 }
        ],
        true
      );

      bucketsEl.innerHTML = barRows(
        (data.score_buckets || []).map(function (b) {
          return { label: b.label, count: b.count };
        }),
        false
      );

      var questions = data.questions || [];
      if (!questions.length) {
        questionsEl.innerHTML =
          '<tr><td colspan="6" class="text-muted">Chưa có dữ liệu câu hỏi từ bài đã nộp.</td></tr>';
      } else {
        questionsEl.innerHTML = questions
          .map(function (q) {
            var rate = q.correct_rate != null ? q.correct_rate : 0;
            return (
              '<tr><td><div class="fw-semibold small">' +
              esc(q.stem || '—') +
              '</div></td><td>' +
              loeTypeBadge(q.type, typeLabels[q.type] || q.type) +
              '</td><td>' +
              esc(q.attempts) +
              '</td><td>' +
              esc(q.correct) +
              (q.ungraded ? ' <span class="badge text-bg-warning">' + q.ungraded + ' chờ</span>' : '') +
              '</td><td><div class="d-flex align-items-center gap-2"><div class="loe-rate-bar flex-grow-1"><div class="loe-rate-fill" style="width:' +
              rate +
              '%"></div></div><span class="small">' +
              (q.correct_rate != null ? esc(q.correct_rate) + '%' : '—') +
              '</span></div></td><td>' +
              (q.avg_score != null ? esc(q.avg_score) + '/' + esc(q.score_max) : '—') +
              '</td></tr>'
            );
          })
          .join('');
      }
    }

    function syncUrl(id) {
      if (!window.history || !window.history.replaceState) return;
      var url = new URL(window.location.href);
      if (id) url.searchParams.set('exam_id', id);
      else url.searchParams.delete('exam_id');
      window.history.replaceState({}, '', url.toString());
    }

    function load() {
      hideAlert(alertEl);
      var id = examSelect.value;
      syncUrl(id);
      if (!id) {
        emptyEl.classList.remove('d-none');
        bodyEl.classList.add('d-none');
        return Promise.resolve();
      }
      return api('/exams/' + id + '/analytics')
        .then(render)
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    root.querySelector('#loe-analytics-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      load();
    });

    loadExams()
      .then(function () {
        if (examSelect.value) return load();
      })
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function initImportExport(root) {
    var alertEl = root.querySelector('#loe-alert');
    var examSelect = root.querySelector('#loe-export-exam');
    var logsEl = root.querySelector('#loe-import-logs');
    var studentsResult = root.querySelector('#loe-students-result');
    var questionsResult = root.querySelector('#loe-questions-result');
    var statusVi = { success: 'Thành công', partial: 'Một phần', failed: 'Thất bại' };

    function showResult(el, data) {
      el.classList.remove('d-none');
      el.textContent = JSON.stringify(data, null, 2);
    }

    function loadExams() {
      return api('/exams?per_page=100').then(function (data) {
        var html = '<option value="">— Chọn đề —</option>';
        (data.items || []).forEach(function (exam) {
          html += '<option value="' + exam.id + '">' + esc(exam.title) + '</option>';
        });
        examSelect.innerHTML = html;
      });
    }

    function loadLogs() {
      return api('/import/logs?per_page=20')
        .then(function (data) {
          if (!data.items || !data.items.length) {
            logsEl.innerHTML = '<tr><td colspan="5" class="text-muted">Chưa có nhật ký import.</td></tr>';
            return;
          }
          logsEl.innerHTML = data.items
            .map(function (item) {
              var summary = item.summary
                ? 'created=' +
                  (item.summary.created || 0) +
                  ', updated=' +
                  (item.summary.updated || 0) +
                  ', skipped=' +
                  (item.summary.skipped || 0)
                : '—';
              return (
                '<tr><td class="small">' +
                esc(item.created_at) +
                '</td><td>' +
                esc(item.type) +
                '</td><td class="small">' +
                esc(item.filename || '—') +
                '</td><td>' +
                loeStatusBadge(item.status, statusVi[item.status] || item.status) +
                '</td><td class="small">' +
                esc(summary) +
                '</td></tr>'
              );
            })
            .join('');
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    root.querySelector('#loe-dl-students-tpl').addEventListener('click', function () {
      api('/import/templates/students')
        .then(function (data) {
          downloadCsv(data.filename, data.csv);
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelector('#loe-dl-questions-tpl').addEventListener('click', function () {
      api('/import/templates/questions')
        .then(function (data) {
          downloadCsv(data.filename, data.csv);
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelector('#loe-import-students-form').addEventListener('submit', function (e) {
      e.preventDefault();
      hideAlert(alertEl);
      var file = root.querySelector('#loe-students-file').files[0];
      if (!file) return;
      var fd = new FormData();
      fd.append('file', file);
      apiUpload('/students/import', fd)
        .then(function (data) {
          showAlert(
            alertEl,
            'Nhập học sinh: ' +
              (statusVi[data.status] || data.status) +
              ' (tạo ' +
              (data.summary && data.summary.created) +
              ', cập nhật ' +
              (data.summary && data.summary.updated) +
              ')',
            data.status === 'failed' ? 'danger' : 'success'
          );
          showResult(studentsResult, data);
          loadLogs();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelector('#loe-import-questions-form').addEventListener('submit', function (e) {
      e.preventDefault();
      hideAlert(alertEl);
      var file = root.querySelector('#loe-questions-file').files[0];
      if (!file) return;
      var fd = new FormData();
      fd.append('file', file);
      apiUpload('/questions/import', fd)
        .then(function (data) {
          showAlert(
            alertEl,
            'Nhập câu hỏi: ' +
              (statusVi[data.status] || data.status) +
              ' (tạo ' +
              (data.summary && data.summary.created) +
              ')',
            data.status === 'failed' ? 'danger' : 'success'
          );
          showResult(questionsResult, data);
          loadLogs();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelector('#loe-export-form').addEventListener('submit', function (e) {
      e.preventDefault();
      hideAlert(alertEl);
      var id = examSelect.value;
      if (!id) return;
      api('/exams/' + id + '/export')
        .then(function (data) {
          downloadCsv(data.filename, data.csv);
          showAlert(alertEl, 'Đã xuất ' + (data.total || 0) + ' bài làm.', 'success');
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelector('#loe-tab-logs').addEventListener('shown.bs.tab', function () {
      loadLogs();
    });

    Promise.all([loadExams(), loadLogs()]).catch(function (err) {
      showAlert(alertEl, err.message, 'danger');
    });
  }

  function initSaDashboard(root) {
    var alertEl = root.querySelector('#loe-alert');
    var kpis = root.querySelector('#loe-sa-kpis');
    api('/sa/stats')
      .then(function (s) {
        var cards = [
          ['Giáo viên', s.teachers_total],
          ['Đang hoạt động', s.teachers_active],
          ['Bị khóa', s.teachers_suspended],
          ['Câu hỏi', s.questions_total],
          ['Riêng tư', s.questions_private],
          ['Công khai', s.questions_public],
          ['Chờ duyệt', s.questions_pending],
          ['Đề thi', s.exams_total],
          ['Lượt làm', s.attempts_total]
        ];
        kpis.innerHTML = cards
          .map(function (c) {
            return (
              '<div class="col-6 col-md-4 col-xl-3"><div class="loe-kpi"><div class="loe-kpi-value">' +
              esc(c[1]) +
              '</div><div class="loe-kpi-label">' +
              esc(c[0]) +
              '</div></div></div>'
            );
          })
          .join('');
      })
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function loeAccountRoleBadge(role, label) {
    var tone = role === 'tutor' ? 'success' : role === 'parent' ? 'warning' : 'primary';
    return loeBadge(label || role || '—', tone);
  }

  function initSaTeachers(root) {
    var state = { page: 1, perPage: 20, search: '', status: '', role: '', total: 0 };
    var rows = root.querySelector('#loe-sa-teacher-rows');
    var meta = root.querySelector('#loe-sa-teacher-meta');
    var alertEl = root.querySelector('#loe-alert');
    var detail = root.querySelector('#loe-sa-teacher-detail');
    var modalEl = root.querySelector('#loe-sa-teacher-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;

    function load() {
      return api(
        '/sa/teachers?page=' +
          state.page +
          '&per_page=' +
          state.perPage +
          '&search=' +
          encodeURIComponent(state.search) +
          '&status=' +
          encodeURIComponent(state.status) +
          '&role=' +
          encodeURIComponent(state.role)
      )
        .then(function (data) {
          state.total = data.total || 0;
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="8" class="text-muted">Không có tài khoản.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item, idx) {
                var st = item.stats || {};
                return (
                  '<tr data-id="' +
                  item.id +
                  '"><td>' +
                  ((state.page - 1) * state.perPage + idx + 1) +
                  '</td><td>' +
                  esc(item.display_name) +
                  '</td><td>' +
                  esc(item.username) +
                  '</td><td>' +
                  esc(item.email) +
                  '</td><td>' +
                  loeAccountRoleBadge(item.account_role, item.account_role_label) +
                  '</td><td>' +
                  loeStatusBadge(
                    item.status,
                    item.status === 'active' ? 'Đang hoạt động' : item.status === 'suspended' ? 'Đã khóa' : item.status
                  ) +
                  '</td><td class="small">Lớp ' +
                  esc(st.classes) +
                  ' · HS ' +
                  esc(st.students) +
                  ' · CH ' +
                  esc(st.questions) +
                  ' · Đề ' +
                  esc(st.exams) +
                  '</td><td class="text-end text-nowrap">' +
                  '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-view">Chi tiết</button>' +
                  (item.status === 'active'
                    ? '<button type="button" class="btn btn-sm btn-outline-warning me-1 loe-suspend">Khóa</button>'
                    : '<button type="button" class="btn btn-sm btn-outline-success me-1 loe-activate">Mở</button>') +
                  '<button type="button" class="btn btn-sm btn-outline-secondary loe-reset">Reset MK</button>' +
                  '</td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-sa-teacher-prev').disabled = state.page <= 1;
          root.querySelector('#loe-sa-teacher-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    root.querySelector('#loe-sa-teacher-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-sa-teacher-search').value.trim();
      state.status = root.querySelector('#loe-sa-teacher-status').value;
      state.role = root.querySelector('#loe-sa-teacher-role').value;
      state.page = 1;
      load();
    });
    root.querySelector('#loe-sa-teacher-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-sa-teacher-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });
    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var tr = btn.closest('tr[data-id]');
      if (!tr) return;
      var id = tr.getAttribute('data-id');
      if (btn.classList.contains('loe-view')) {
        api('/sa/teachers/' + id).then(function (t) {
          detail.innerHTML =
            '<p><strong>' +
            esc(t.display_name) +
            '</strong> (@' +
            esc(t.username) +
            ')<br/>' +
            esc(t.email) +
            '<br/>Vai trò: ' +
            esc(t.account_role_label || t.account_role || '—') +
            '<br/>Trạng thái: ' +
            esc(t.status) +
            '</p><pre class="loe-io-result">' +
            esc(JSON.stringify({ stats: t.stats, profile: t.profile }, null, 2)) +
            '</pre>';
          if (modal) modal.show();
        });
      }
      if (btn.classList.contains('loe-suspend')) {
        if (!window.confirm('Khóa tài khoản #' + id + '?')) return;
        api('/sa/teachers/' + id + '/status', { method: 'POST', body: JSON.stringify({ status: 'suspended' }) })
          .then(function () {
            showAlert(alertEl, 'Đã khóa tài khoản.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-activate')) {
        api('/sa/teachers/' + id + '/status', { method: 'POST', body: JSON.stringify({ status: 'active' }) })
          .then(function () {
            showAlert(alertEl, 'Đã mở khóa.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (btn.classList.contains('loe-reset')) {
        if (!window.confirm('Gửi email đặt lại mật khẩu?')) return;
        api('/sa/teachers/' + id + '/password-reset', { method: 'POST', body: '{}' })
          .then(function () {
            showAlert(alertEl, 'Đã gửi yêu cầu reset mật khẩu.', 'success');
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });
    load();
  }

  function initSaQuestions(root) {
    var state = { page: 1, perPage: 20, total: 0, search: '', vis: '', mod: '', type: '' };
    var rows = root.querySelector('#loe-sa-q-rows');
    var meta = root.querySelector('#loe-sa-q-meta');
    var alertEl = root.querySelector('#loe-alert');
    function load() {
      var q =
        '/sa/questions?page=' +
        state.page +
        '&per_page=' +
        state.perPage +
        '&search=' +
        encodeURIComponent(state.search) +
        '&visibility=' +
        encodeURIComponent(state.vis) +
        '&moderation_status=' +
        encodeURIComponent(state.mod) +
        '&type=' +
        encodeURIComponent(state.type);
      return api(q)
        .then(function (data) {
          state.total = data.total || 0;
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="6" class="text-muted">Không có câu hỏi.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item) {
                var stem = (item.stem || '').slice(0, 70);
                return (
                  '<tr data-id="' +
                  item.id +
                  '"><td>' +
                  esc(stem) +
                  '</td><td>' +
                  esc(item.teacher_name || item.teacher_id) +
                  '</td><td>' +
                  loeTypeBadge(item.type) +
                  '</td><td>' +
                  loeBadge(loeVisibilityLabel(item.visibility), loeVisibilityTone(item.visibility)) +
                  '</td><td>' +
                  (loeModerationLabel(item.moderation_status)
                    ? loeBadge(
                        loeModerationLabel(item.moderation_status),
                        loeModerationTone(item.moderation_status)
                      )
                    : '—') +
                  '</td><td class="text-end text-nowrap">' +
                  (item.moderation_status === 'pending'
                    ? '<button type="button" class="btn btn-sm btn-success me-1 loe-approve">Duyệt</button><button type="button" class="btn btn-sm btn-outline-danger me-1 loe-reject">Từ chối</button>'
                    : '') +
                  '<button type="button" class="btn btn-sm btn-outline-warning loe-hide">Ẩn</button></td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-sa-q-prev').disabled = state.page <= 1;
          root.querySelector('#loe-sa-q-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }
    root.querySelector('#loe-sa-q-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-sa-q-search').value.trim();
      state.vis = root.querySelector('#loe-sa-q-vis').value;
      state.mod = root.querySelector('#loe-sa-q-mod').value;
      state.type = root.querySelector('#loe-sa-q-type').value;
      state.page = 1;
      load();
    });
    root.querySelector('#loe-sa-q-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-sa-q-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });
    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button');
      if (!btn) return;
      var id = btn.closest('tr[data-id]').getAttribute('data-id');
      var decision = btn.classList.contains('loe-approve')
        ? 'approved'
        : btn.classList.contains('loe-reject')
          ? 'rejected'
          : btn.classList.contains('loe-hide')
            ? 'hidden'
            : '';
      if (!decision) return;
      var decisionLabel =
        decision === 'approved' ? 'duyệt' : decision === 'rejected' ? 'từ chối' : decision === 'hidden' ? 'ẩn' : decision;
      if (!window.confirm('Xác nhận ' + decisionLabel + ' câu #' + id + '?')) return;
      api('/sa/questions/' + id + '/moderate', {
        method: 'POST',
        body: JSON.stringify({ decision: decision })
      })
        .then(function () {
          showAlert(alertEl, 'Đã cập nhật kiểm duyệt.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });
    load();
  }

  function initSaActivity(root) {
    var alertEl = root.querySelector('#loe-alert');
    var rows = root.querySelector('#loe-sa-activity-rows');
    api('/sa/activity?per_page=50')
      .then(function (data) {
        if (!data.items || !data.items.length) {
          rows.innerHTML = '<tr><td colspan="4" class="text-muted">Chưa có nhật ký.</td></tr>';
          return;
        }
        rows.innerHTML = data.items
          .map(function (item) {
            return (
              '<tr><td class="small">' +
              esc(item.created_at) +
              '</td><td>' +
              esc(item.actor_user_id) +
              '</td><td>' +
              esc(item.action) +
              '</td><td class="small"><code>' +
              esc(JSON.stringify(item.context || {})) +
              '</code></td></tr>'
            );
          })
          .join('');
      })
      .catch(function (err) {
        showAlert(alertEl, err.message, 'danger');
      });
  }

  function initSaSettings(root) {
    var alertEl = root.querySelector('#loe-alert');
    var box = root.querySelector('#loe-sa-manual-mod');
    api('/sa/settings').then(function (s) {
      box.checked = !!s.public_library_manual_moderation;
    });
    root.querySelector('#loe-sa-settings-form').addEventListener('submit', function (e) {
      e.preventDefault();
      api('/sa/settings', {
        method: 'POST',
        body: JSON.stringify({ public_library_manual_moderation: box.checked })
      })
        .then(function () {
          showAlert(alertEl, 'Đã lưu cài đặt.', 'success');
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });
  }

  function initLibrary(root) {
    var state = { page: 1, perPage: 20, search: '', type: '', total: 0, currentId: null };
    var rows = root.querySelector('#loe-lib-rows');
    var meta = root.querySelector('#loe-lib-meta');
    var alertEl = root.querySelector('#loe-alert');
    var detail = root.querySelector('#loe-lib-detail');
    var modalEl = root.querySelector('#loe-lib-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;

    function load() {
      return api(
        '/library/questions?page=' +
          state.page +
          '&per_page=' +
          state.perPage +
          '&search=' +
          encodeURIComponent(state.search) +
          '&type=' +
          encodeURIComponent(state.type)
      )
        .then(function (data) {
          state.total = data.total || 0;
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="4" class="text-muted">Chưa có câu hỏi công khai.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item) {
                return (
                  '<tr data-id="' +
                  item.id +
                  '"><td>' +
                  esc((item.stem || '').slice(0, 90)) +
                  '</td><td>' +
                  esc(item.teacher_name || '—') +
                  '</td><td>' +
                  loeTypeBadge(item.type) +
                  '</td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary loe-preview">Xem</button></td></tr>'
                );
              })
              .join('');
          }
          meta.textContent = 'Tổng ' + state.total + ' · trang ' + state.page;
          root.querySelector('#loe-lib-prev').disabled = state.page <= 1;
          root.querySelector('#loe-lib-next').disabled = state.page * state.perPage >= state.total;
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    root.querySelector('#loe-lib-filters').addEventListener('submit', function (e) {
      e.preventDefault();
      state.search = root.querySelector('#loe-lib-search').value.trim();
      state.type = root.querySelector('#loe-lib-type').value;
      state.page = 1;
      load();
    });
    root.querySelector('#loe-lib-prev').addEventListener('click', function () {
      if (state.page > 1) {
        state.page -= 1;
        load();
      }
    });
    root.querySelector('#loe-lib-next').addEventListener('click', function () {
      state.page += 1;
      load();
    });
    rows.addEventListener('click', function (e) {
      var btn = e.target.closest('button.loe-preview');
      if (!btn) return;
      var id = btn.closest('tr[data-id]').getAttribute('data-id');
      state.currentId = id;
      api('/library/questions/' + id).then(function (q) {
        var opts = (q.options || [])
          .map(function (o) {
            return (
              '<li>' +
              esc((o.label ? o.label + '. ' : '') + o.content) +
              (o.is_correct ? ' ✓' : '') +
              '</li>'
            );
          })
          .join('');
        detail.innerHTML =
          '<p><strong>' +
          esc(q.stem) +
          '</strong></p><p class="small text-muted">' +
          esc(q.type) +
          ' · ' +
          esc(q.teacher_name || '') +
          '</p><ul>' +
          opts +
          '</ul>';
        if (modal) modal.show();
      });
    });
    root.querySelector('#loe-lib-copy').addEventListener('click', function () {
      if (!state.currentId) return;
      api('/library/questions/' + state.currentId + '/copy', { method: 'POST', body: '{}' })
        .then(function (q) {
          if (modal) modal.hide();
          showAlert(alertEl, 'Đã sao chép vào ngân hàng riêng (#' + q.id + ').', 'success');
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });
    load();
  }

  document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('.loe-admin[data-loe-page]');
    if (!root) return;
    var page = root.getAttribute('data-loe-page');
    if (page === 'classes') initClasses(root);
    if (page === 'students') initStudents(root);
    if (page === 'subjects') initSubjects(root);
    if (page === 'questions') initQuestions(root);
    if (page === 'exams') initExams(root);
    if (page === 'grading') initGrading(root);
    if (page === 'analytics') initAnalytics(root);
    if (page === 'import-export') initImportExport(root);
    if (page === 'library') initLibrary(root);
    if (page === 'sa-dashboard') initSaDashboard(root);
    if (page === 'sa-teachers') initSaTeachers(root);
    if (page === 'sa-questions') initSaQuestions(root);
    if (page === 'sa-activity') initSaActivity(root);
    if (page === 'sa-settings') initSaSettings(root);
    if (page === 'sa-registrations') initSaRegistrations(root);
    if (page === 'sa-role-changes') initSaRoleChanges(root);
    if (page === 'connections') initConnections(root);
    if (page === 'profile') initProfile(root);
  });

  function initConnections(root) {
    var alertEl = root.querySelector('#loe-conn-alert');
    var state = {
      discover: { page: 1, q: '', total: 0 },
      connected: { page: 1, q: '', total: 0 },
      disconnectId: null
    };
    var perPage = 12;
    var disconnectModalEl = root.querySelector('#loe-conn-disconnect-modal');
    var disconnectModal = disconnectModalEl && window.bootstrap ? new window.bootstrap.Modal(disconnectModalEl) : null;

    function cardHtml(item, actionsHtml) {
      return (
        '<article class="loe-conn-card" data-id="' +
        item.id +
        '">' +
        '<img class="loe-conn-avatar" src="' +
        esc(item.avatar_url || '') +
        '" alt="" />' +
        '<h3>' +
        esc(item.display_name || '') +
        '</h3>' +
        '<div class="meta">@' +
        esc(item.username || '') +
        ' · ' +
        esc(item.role_label || 'Giáo viên') +
        '</div>' +
        '<div class="loe-conn-actions">' +
        actionsHtml +
        '</div></article>'
      );
    }

    function emptyHtml(msg) {
      return '<div class="loe-conn-empty">' + esc(msg) + '</div>';
    }

    function setMeta(el, page, total) {
      if (!el) return;
      var pages = Math.max(1, Math.ceil(total / perPage));
      el.textContent = total ? 'Trang ' + page + '/' + pages + ' · ' + total + ' mục' : '';
    }

    function setTabCount(key, value) {
      var el = root.querySelector('.loe-conn-tab-count[data-count-for="' + key + '"]');
      if (el) el.textContent = '(' + (value || 0) + ')';
    }

    function refreshBadge() {
      return api('/teacher/connections/badge').then(function (data) {
        root.querySelector('#loe-conn-stat-connected').textContent = data.connected || 0;
        root.querySelector('#loe-conn-stat-pending').textContent = data.pending_received || 0;
        setTabCount('discover', data.discover || 0);
        setTabCount('connected', data.connected || 0);
        setTabCount('received', data.pending_received || 0);
        setTabCount('sent', data.pending_sent || 0);
        // Menu badge if present
        var menuBadge = document.querySelector('#adminmenu a[href*="page=lvt-online-exam-connections"] .awaiting-mod');
        if (!menuBadge && data.pending_received > 0) {
          var link = document.querySelector('#adminmenu a[href*="page=lvt-online-exam-connections"]');
          if (link) {
            var span = document.createElement('span');
            span.className = 'awaiting-mod update-plugins count-' + data.pending_received;
            span.innerHTML = '<span class="pending-count" aria-hidden="true">' + data.pending_received + '</span>';
            link.appendChild(span);
          }
        } else if (menuBadge) {
          if (data.pending_received > 0) {
            menuBadge.className = 'awaiting-mod update-plugins count-' + data.pending_received;
            var inner = menuBadge.querySelector('.pending-count');
            if (inner) inner.textContent = data.pending_received;
          } else {
            menuBadge.remove();
          }
        }
      });
    }

    function loadDiscover() {
      var grid = root.querySelector('#loe-conn-discover-grid');
      grid.innerHTML = emptyHtml('Đang tải…');
      var q = encodeURIComponent(state.discover.q || '');
      api('/teacher/connections/discover?page=' + state.discover.page + '&per_page=' + perPage + '&search=' + q)
        .then(function (data) {
          state.discover.total = data.total || 0;
          var items = data.items || [];
          if (!items.length) {
            grid.innerHTML = emptyHtml('Không còn giáo viên phù hợp để kết nối.');
          } else {
            grid.innerHTML = items
              .map(function (item) {
                return cardHtml(
                  item,
                  '<button type="button" class="btn btn-sm btn-primary" data-connect="' + item.id + '">+ Kết bạn</button>'
                );
              })
              .join('');
          }
          setMeta(root.querySelector('#loe-conn-discover-meta'), state.discover.page, state.discover.total);
          root.querySelector('#loe-conn-discover-prev').disabled = state.discover.page <= 1;
          root.querySelector('#loe-conn-discover-next').disabled =
            state.discover.page * perPage >= state.discover.total;
        })
        .catch(function (err) {
          grid.innerHTML = emptyHtml(err.message);
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function loadConnected() {
      var grid = root.querySelector('#loe-conn-connected-grid');
      grid.innerHTML = emptyHtml('Đang tải…');
      var q = encodeURIComponent(state.connected.q || '');
      api('/teacher/connections?page=' + state.connected.page + '&per_page=' + perPage + '&search=' + q)
        .then(function (data) {
          state.connected.total = data.total || 0;
          var items = data.items || [];
          if (!items.length) {
            grid.innerHTML = emptyHtml('Chưa có giáo viên nào trong danh sách kết nối.');
          } else {
            grid.innerHTML = items
              .map(function (item) {
                return cardHtml(
                  item,
                  '<button type="button" class="btn btn-sm btn-outline-danger" data-disconnect="' +
                    item.connection_id +
                    '">Hủy kết nối</button>'
                );
              })
              .join('');
          }
          setMeta(root.querySelector('#loe-conn-connected-meta'), state.connected.page, state.connected.total);
          root.querySelector('#loe-conn-connected-prev').disabled = state.connected.page <= 1;
          root.querySelector('#loe-conn-connected-next').disabled =
            state.connected.page * perPage >= state.connected.total;
        })
        .catch(function (err) {
          grid.innerHTML = emptyHtml(err.message);
          showAlert(alertEl, err.message, 'danger');
        });
    }

    function loadReceived() {
      var grid = root.querySelector('#loe-conn-received-grid');
      grid.innerHTML = emptyHtml('Đang tải…');
      api('/teacher/connection-requests/received?per_page=48')
        .then(function (data) {
          var items = data.items || [];
          if (!items.length) {
            grid.innerHTML = emptyHtml('Không có lời mời nào đang chờ.');
            return;
          }
          grid.innerHTML = items
            .map(function (item) {
              return cardHtml(
                item,
                '<button type="button" class="btn btn-sm btn-success" data-accept="' +
                  item.request_id +
                  '">Chấp nhận</button>' +
                  '<button type="button" class="btn btn-sm btn-outline-secondary" data-reject="' +
                  item.request_id +
                  '">Từ chối</button>'
              );
            })
            .join('');
        })
        .catch(function (err) {
          grid.innerHTML = emptyHtml(err.message);
        });
    }

    function loadSent() {
      var grid = root.querySelector('#loe-conn-sent-grid');
      grid.innerHTML = emptyHtml('Đang tải…');
      api('/teacher/connection-requests/sent?per_page=48')
        .then(function (data) {
          var items = data.items || [];
          if (!items.length) {
            grid.innerHTML = emptyHtml('Bạn chưa gửi lời mời nào đang chờ.');
            return;
          }
          grid.innerHTML = items
            .map(function (item) {
              return cardHtml(
                item,
                '<span class="badge text-bg-warning align-self-center">Đang chờ</span>' +
                  '<button type="button" class="btn btn-sm btn-outline-danger" data-cancel="' +
                  item.request_id +
                  '">Hủy yêu cầu</button>'
              );
            })
            .join('');
        })
        .catch(function (err) {
          grid.innerHTML = emptyHtml(err.message);
        });
    }

    function reloadAll() {
      refreshBadge();
      loadDiscover();
      loadConnected();
      loadReceived();
      loadSent();
    }

    root.querySelector('#loe-conn-discover-form').addEventListener('submit', function (e) {
      e.preventDefault();
      state.discover.q = root.querySelector('#loe-conn-discover-q').value.trim();
      state.discover.page = 1;
      loadDiscover();
    });
    root.querySelector('#loe-conn-connected-form').addEventListener('submit', function (e) {
      e.preventDefault();
      state.connected.q = root.querySelector('#loe-conn-connected-q').value.trim();
      state.connected.page = 1;
      loadConnected();
    });
    root.querySelector('#loe-conn-discover-prev').addEventListener('click', function () {
      if (state.discover.page > 1) {
        state.discover.page -= 1;
        loadDiscover();
      }
    });
    root.querySelector('#loe-conn-discover-next').addEventListener('click', function () {
      if (state.discover.page * perPage < state.discover.total) {
        state.discover.page += 1;
        loadDiscover();
      }
    });
    root.querySelector('#loe-conn-connected-prev').addEventListener('click', function () {
      if (state.connected.page > 1) {
        state.connected.page -= 1;
        loadConnected();
      }
    });
    root.querySelector('#loe-conn-connected-next').addEventListener('click', function () {
      if (state.connected.page * perPage < state.connected.total) {
        state.connected.page += 1;
        loadConnected();
      }
    });

    root.addEventListener('click', function (e) {
      var connect = e.target.closest('[data-connect]');
      var cancel = e.target.closest('[data-cancel]');
      var accept = e.target.closest('[data-accept]');
      var reject = e.target.closest('[data-reject]');
      var disconnect = e.target.closest('[data-disconnect]');
      if (connect) {
        var btn = connect;
        btn.disabled = true;
        api('/teacher/connection-requests', {
          method: 'POST',
          body: JSON.stringify({ receiver_teacher_id: parseInt(btn.getAttribute('data-connect'), 10) })
        })
          .then(function () {
            showAlert(alertEl, 'Đã gửi lời mời kết bạn.', 'success');
            reloadAll();
          })
          .catch(function (err) {
            btn.disabled = false;
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (cancel) {
        if (!window.confirm('Hủy lời mời đã gửi?')) return;
        api('/teacher/connection-requests/' + cancel.getAttribute('data-cancel'), { method: 'DELETE' })
          .then(function () {
            showAlert(alertEl, 'Đã hủy lời mời.', 'success');
            reloadAll();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (accept) {
        api('/teacher/connection-requests/' + accept.getAttribute('data-accept') + '/accept', {
          method: 'POST',
          body: JSON.stringify({})
        })
          .then(function () {
            showAlert(alertEl, 'Đã chấp nhận kết nối.', 'success');
            reloadAll();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (reject) {
        api('/teacher/connection-requests/' + reject.getAttribute('data-reject') + '/reject', {
          method: 'POST',
          body: JSON.stringify({})
        })
          .then(function () {
            showAlert(alertEl, 'Đã từ chối lời mời.', 'success');
            reloadAll();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (disconnect) {
        state.disconnectId = parseInt(disconnect.getAttribute('data-disconnect'), 10);
        if (disconnectModal) disconnectModal.show();
      }
    });

    root.querySelector('#loe-conn-disconnect-confirm').addEventListener('click', function () {
      if (!state.disconnectId) return;
      api('/teacher/connections/' + state.disconnectId, { method: 'DELETE' })
        .then(function () {
          if (disconnectModal) disconnectModal.hide();
          state.disconnectId = null;
          showAlert(alertEl, 'Đã hủy kết nối.', 'success');
          reloadAll();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    root.querySelectorAll('#loe-conn-tabs [data-tab]').forEach(function (btn) {
      btn.addEventListener('shown.bs.tab', function () {
        var tab = btn.getAttribute('data-tab');
        if (tab === 'discover') loadDiscover();
        if (tab === 'connected') loadConnected();
        if (tab === 'received') loadReceived();
        if (tab === 'sent') loadSent();
        refreshBadge();
      });
    });

    reloadAll();
  }

  function initSaRegistrations(root) {
    var rows = root.querySelector('#loe-reg-rows');
    var alertEl = root.querySelector('#loe-reg-alert');
    var filter = root.querySelector('#loe-reg-filter');
    var statusEl = root.querySelector('#loe-reg-status');
    var roleEl = root.querySelector('#loe-reg-role');

    function profilePreview(profile) {
      if (!profile || typeof profile !== 'object') return '—';
      var parts = [];
      Object.keys(profile).forEach(function (k) {
        if (profile[k]) parts.push(k + ': ' + profile[k]);
      });
      return parts.length ? parts.join(' · ') : '—';
    }

    function load() {
      var status = statusEl ? statusEl.value : 'pending';
      var role = roleEl ? roleEl.value : '';
      var q = [];
      if (status) q.push('status=' + encodeURIComponent(status));
      if (role) q.push('role=' + encodeURIComponent(role));
      api('/sa/registrations' + (q.length ? '?' + q.join('&') : ''))
        .then(function (data) {
          var items = (data && data.items) || [];
          if (!items.length) {
            rows.innerHTML = '<tr><td colspan="9" class="text-muted">Không có đăng ký.</td></tr>';
            return;
          }
          rows.innerHTML = items
            .map(function (item) {
              var actions = '';
              if (item.status === 'pending') {
                actions =
                  '<button type="button" class="btn btn-sm btn-success me-1" data-approve="' +
                  item.id +
                  '">Duyệt</button>' +
                  '<button type="button" class="btn btn-sm btn-outline-danger" data-reject="' +
                  item.id +
                  '">Từ chối</button>';
              } else if (item.created_user_id) {
                actions = '<span class="small text-muted">User #' + item.created_user_id + '</span>';
              }
              return (
                '<tr><td>' +
                item.id +
                '</td><td>' +
                esc(item.full_name) +
                '</td><td>' +
                loeAccountRoleBadge(item.requested_role, item.requested_role_label) +
                '</td><td>' +
                esc(item.phone) +
                '</td><td>' +
                esc(item.email || '—') +
                '</td><td class="small">' +
                esc(profilePreview(item.profile)) +
                (item.message ? '<div class="text-muted">' + esc(item.message) + '</div>' : '') +
                '</td><td>' +
                loeStatusBadge(item.status, loeLeadStatusLabel(item.status)) +
                '</td><td class="small">' +
                esc(item.created_at || '') +
                '</td><td class="text-end">' +
                actions +
                '</td></tr>'
              );
            })
            .join('');
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    if (filter) {
      filter.addEventListener('submit', function (e) {
        e.preventDefault();
        load();
      });
    }
    rows.addEventListener('click', function (e) {
      var approve = e.target.closest('[data-approve]');
      var reject = e.target.closest('[data-reject]');
      if (approve) {
        var row = approve.closest('tr');
        var emailCell = row ? row.children[4] : null;
        var existingEmail = emailCell ? String(emailCell.textContent || '').trim() : '';
        if (existingEmail === '—' || existingEmail === '-') existingEmail = '';
        var email = existingEmail;
        if (!email) {
          email = window.prompt('Lead chưa có email. Nhập email để tạo tài khoản:', '') || '';
          email = email.trim();
          if (!email) return;
        }
        if (!window.confirm('Duyệt và tạo tài khoản (SA tạo mật khẩu, gửi email đặt lại MK)?')) return;
        api('/sa/registrations/' + approve.getAttribute('data-approve') + '/approve', {
          method: 'POST',
          body: JSON.stringify({ email: email })
        })
          .then(function () {
            showAlert(alertEl, 'Đã duyệt đăng ký và tạo mật khẩu.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
      if (reject) {
        if (!window.confirm('Từ chối đăng ký này?')) return;
        api('/sa/registrations/' + reject.getAttribute('data-reject') + '/reject', {
          method: 'POST',
          body: JSON.stringify({})
        })
          .then(function () {
            showAlert(alertEl, 'Đã từ chối đăng ký.', 'success');
            load();
          })
          .catch(function (err) {
            showAlert(alertEl, err.message, 'danger');
          });
      }
    });
    load();
  }

  function initProfile(root) {
    var form = root.querySelector('#loe-profile-form');
    var alertEl = root.querySelector('#loe-alert');
    var extra = root.querySelector('#loe-profile-extra');

    function renderExtra(schema, profile) {
      profile = profile || {};
      schema = schema || [];
      extra.innerHTML = schema
        .map(function (field) {
          var val = profile[field.key] != null ? String(profile[field.key]) : '';
          if (field.type === 'teach_mode') {
            return (
              '<div class="mb-3"><label class="form-label" for="loe-pf-' +
              esc(field.key) +
              '">' +
              esc(field.label) +
              '</label><select class="form-select" id="loe-pf-' +
              esc(field.key) +
              '" data-profile-key="' +
              esc(field.key) +
              '"><option value="">— Chọn —</option><option value="online"' +
              (val === 'online' ? ' selected' : '') +
              '>Online</option><option value="offline"' +
              (val === 'offline' ? ' selected' : '') +
              '>Trực tiếp</option><option value="both"' +
              (val === 'both' ? ' selected' : '') +
              '>Cả hai</option></select></div>'
            );
          }
          if (field.type === 'textarea') {
            return (
              '<div class="mb-3"><label class="form-label" for="loe-pf-' +
              esc(field.key) +
              '">' +
              esc(field.label) +
              '</label><textarea class="form-control" rows="3" id="loe-pf-' +
              esc(field.key) +
              '" data-profile-key="' +
              esc(field.key) +
              '" maxlength="2000">' +
              esc(val) +
              '</textarea></div>'
            );
          }
          return (
            '<div class="mb-3"><label class="form-label" for="loe-pf-' +
            esc(field.key) +
            '">' +
            esc(field.label) +
            '</label><input type="text" class="form-control" id="loe-pf-' +
            esc(field.key) +
            '" data-profile-key="' +
            esc(field.key) +
            '" maxlength="191" value="' +
            esc(val) +
            '" /></div>'
          );
        })
        .join('');
    }

    function load() {
      return api('/account/profile')
        .then(function (data) {
          root.querySelector('#loe-profile-name').value = data.display_name || '';
          root.querySelector('#loe-profile-phone').value = data.phone || '';
          root.querySelector('#loe-profile-email').value = data.email || '';
          root.querySelector('#loe-profile-role').value = data.account_role_label || data.account_role || '';
          renderExtra(data.field_schema || [], data.profile || {});
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var profile = {};
      extra.querySelectorAll('[data-profile-key]').forEach(function (el) {
        var key = el.getAttribute('data-profile-key');
        var val = String(el.value || '').trim();
        if (key && val) profile[key] = val;
      });
      api('/account/profile', {
        method: 'POST',
        body: JSON.stringify({
          display_name: root.querySelector('#loe-profile-name').value.trim(),
          phone: root.querySelector('#loe-profile-phone').value.trim(),
          profile: profile
        })
      })
        .then(function () {
          showAlert(alertEl, 'Đã lưu hồ sơ.', 'success');
          return load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });

    load();
  }

  function initSaRoleChanges(root) {
    var rows = root.querySelector('#loe-role-change-rows');
    var alertEl = root.querySelector('#loe-alert');
    var filter = root.querySelector('#loe-role-change-filter');
    var statusEl = root.querySelector('#loe-role-change-status');

    function load() {
      var status = statusEl ? statusEl.value : 'pending';
      var q = status ? '?status=' + encodeURIComponent(status) : '';
      api('/sa/role-change-requests' + q)
        .then(function (data) {
          var items = (data && data.items) || [];
          if (!items.length) {
            rows.innerHTML = '<tr><td colspan="8" class="text-muted">Không có yêu cầu.</td></tr>';
            return;
          }
          rows.innerHTML = items
            .map(function (item) {
              var actions = '';
              if (item.status === 'pending') {
                actions =
                  '<button type="button" class="btn btn-sm btn-success me-1" data-approve="' +
                  item.id +
                  '">Duyệt</button>' +
                  '<button type="button" class="btn btn-sm btn-outline-danger" data-reject="' +
                  item.id +
                  '">Từ chối</button>';
              }
              return (
                '<tr><td>' +
                item.id +
                '</td><td>' +
                esc(item.display_name || '') +
                '<div class="small text-muted">' +
                esc(item.email || '') +
                '</div></td><td>' +
                loeAccountRoleBadge(item.from_role, item.from_role_label) +
                '</td><td>' +
                loeAccountRoleBadge(item.to_role, item.to_role_label) +
                '</td><td class="small">' +
                esc(item.reason || '—') +
                '</td><td>' +
                loeStatusBadge(item.status, loeLeadStatusLabel(item.status)) +
                '</td><td class="small">' +
                esc(item.created_at || '') +
                '</td><td class="text-end">' +
                actions +
                '</td></tr>'
              );
            })
            .join('');
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    }

    if (filter) {
      filter.addEventListener('submit', function (e) {
        e.preventDefault();
        load();
      });
    }
    rows.addEventListener('click', function (e) {
      var approve = e.target.closest('[data-approve]');
      var reject = e.target.closest('[data-reject]');
      var id = approve
        ? approve.getAttribute('data-approve')
        : reject
          ? reject.getAttribute('data-reject')
          : '';
      if (!id) return;
      var decision = approve ? 'approved' : 'rejected';
      if (!window.confirm(decision === 'approved' ? 'Phê duyệt đổi vai trò?' : 'Từ chối yêu cầu?')) return;
      api('/sa/role-change-requests/' + id + '/decide', {
        method: 'POST',
        body: JSON.stringify({ decision: decision })
      })
        .then(function () {
          showAlert(alertEl, decision === 'approved' ? 'Đã đổi vai trò.' : 'Đã từ chối.', 'success');
          load();
        })
        .catch(function (err) {
          showAlert(alertEl, err.message, 'danger');
        });
    });
    load();
  }
})();
