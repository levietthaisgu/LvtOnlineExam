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

  function initClasses(root) {
    var state = { page: 1, perPage: 20, search: '', status: '', total: 0 };
    var rows = root.querySelector('#loe-class-rows');
    var meta = root.querySelector('#loe-class-meta');
    var alertEl = root.querySelector('#loe-alert');
    var modalEl = root.querySelector('#loe-class-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;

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
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="6" class="text-muted">Chưa có lớp nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item) {
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td>' +
                  esc(item.name) +
                  '</td>' +
                  '<td>' +
                  esc(item.code || '—') +
                  '</td>' +
                  '<td>' +
                  esc(item.academic_year || '—') +
                  '</td>' +
                  '<td>' +
                  esc(item.student_count) +
                  '</td>' +
                  '<td><span class="badge text-bg-light border">' +
                  esc(item.status === 'archived' ? 'Đã lưu trữ' : 'Đang hoạt động') +
                  '</span></td>' +
                  '<td class="text-end">' +
                  '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-edit">Sửa</button>' +
                  '<button type="button" class="btn btn-sm btn-outline-danger loe-del">Xóa</button>' +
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
    var meta = root.querySelector('#loe-student-meta');
    var alertEl = root.querySelector('#loe-alert');
    var modalEl = root.querySelector('#loe-student-modal');
    var modal = window.bootstrap ? new window.bootstrap.Modal(modalEl) : null;
    var filterSelect = root.querySelector('#loe-student-class-filter');
    var formSelect = root.querySelector('#loe-student-class');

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
          if (!data.items || !data.items.length) {
            rows.innerHTML = '<tr><td colspan="6" class="text-muted">Chưa có học sinh nào.</td></tr>';
          } else {
            rows.innerHTML = data.items
              .map(function (item) {
                var classesLabel = (item.class_ids || [])
                  .map(function (cid) {
                    return esc(className(cid));
                  })
                  .join(', ');
                return (
                  '<tr data-id="' +
                  item.id +
                  '">' +
                  '<td>' +
                  esc(item.full_name) +
                  '</td>' +
                  '<td>' +
                  esc(item.student_code || '—') +
                  '</td>' +
                  '<td>' +
                  esc(item.email || '—') +
                  '</td>' +
                  '<td>' +
                  esc(item.phone || '—') +
                  '</td>' +
                  '<td>' +
                  (classesLabel || '—') +
                  '</td>' +
                  '<td class="text-end">' +
                  '<button type="button" class="btn btn-sm btn-outline-primary me-1 loe-edit">Sửa</button>' +
                  '<button type="button" class="btn btn-sm btn-outline-danger loe-del">Xóa</button>' +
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
          subjectRows.innerHTML = '<tr><td colspan="4" class="text-muted">Chưa có môn nào.</td></tr>';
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

  document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('.loe-admin[data-loe-page]');
    if (!root) return;
    var page = root.getAttribute('data-loe-page');
    if (page === 'classes') initClasses(root);
    if (page === 'students') initStudents(root);
    if (page === 'subjects') initSubjects(root);
  });
})();
