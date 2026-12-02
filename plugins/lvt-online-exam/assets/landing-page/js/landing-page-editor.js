(function () {
  'use strict';

  if (!window.loeAdmin) return;

  var root = document.querySelector('.loe-admin[data-loe-page="sa-landing"]');
  if (!root) return;

  var rest = loeAdmin.restUrl.replace(/\/$/, '');
  var nonce = loeAdmin.nonce;
  var state = { payload: null, meta: null, dirty: false, editingKey: null };
  var alertEl = document.getElementById('loe-lp-alert');
  var rowsEl = document.getElementById('loe-lp-section-rows');
  var metaEl = document.getElementById('loe-lp-meta');
  var generalForm = document.getElementById('loe-lp-general-form');
  var modalEl = document.getElementById('loe-lp-editor-modal');
  var editorBody = document.getElementById('loe-lp-editor-body');
  var editorTitle = document.getElementById('loe-lp-editor-title');
  var modal = modalEl && window.bootstrap ? new bootstrap.Modal(modalEl) : null;

  function headers(json) {
    var h = { 'X-WP-Nonce': nonce };
    if (json) h['Content-Type'] = 'application/json';
    return h;
  }

  function showAlert(msg, type) {
    if (!alertEl) return;
    alertEl.className = 'alert alert-' + (type || 'info');
    alertEl.textContent = msg;
    alertEl.classList.remove('d-none');
  }

  function api(path, opts) {
    opts = opts || {};
    var h = Object.assign({}, headers(!!opts.body), opts.headers || {});
    return fetch(
      rest + path,
      Object.assign({}, opts, { headers: h, credentials: 'same-origin' })
    ).then(function (res) {
      return res.json().then(function (data) {
        if (!res.ok) {
          var err = new Error((data && data.message) || res.statusText || 'Request failed');
          err.data = data;
          throw err;
        }
        return data;
      });
    });
  }

  function markDirty(v) {
    state.dirty = !!v;
  }

  function setLinks(preview, pub) {
    var a = document.getElementById('loe-lp-preview');
    var b = document.getElementById('loe-lp-public');
    if (a && preview) a.href = preview;
    if (b && pub) b.href = pub;
  }

  function fillGeneral(g) {
    if (!generalForm || !g) return;
    Array.prototype.forEach.call(generalForm.elements, function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') {
        el.checked = !!g[el.name];
      } else if (el.type === 'color') {
        el.value = g[el.name] || '#000000';
      } else if (el.tagName === 'SELECT' && el.name === 'container_width') {
        var width = g.container_width != null ? String(g.container_width) : '1280px';
        var has = Array.prototype.some.call(el.options, function (opt) {
          return opt.value === width;
        });
        if (!has) {
          var opt = document.createElement('option');
          opt.value = width;
          opt.textContent = width;
          el.appendChild(opt);
        }
        el.value = width;
      } else {
        el.value = g[el.name] != null ? g[el.name] : '';
      }
    });
    updateMediaPreview('logo_id', g.logo_url || '');
  }

  function readGeneral() {
    var g = Object.assign({}, state.payload.general || {});
    Array.prototype.forEach.call(generalForm.elements, function (el) {
      if (!el.name) return;
      if (el.type === 'checkbox') g[el.name] = el.checked;
      else if (el.type === 'number') g[el.name] = parseInt(el.value || '0', 10) || 0;
      else g[el.name] = el.value;
    });
    return g;
  }

  function updateMediaPreview(field, url) {
    var img = document.querySelector('[data-loe-media-preview="' + field + '"]');
    if (!img) return;
    if (url) {
      img.src = url;
      img.classList.remove('d-none');
    } else {
      img.removeAttribute('src');
      img.classList.add('d-none');
    }
  }

  function renderSections() {
    var sections = (state.payload.sections || []).slice().sort(function (a, b) {
      return (a.order || 0) - (b.order || 0);
    });
    rowsEl.innerHTML = '';
    sections.forEach(function (section, index) {
      var tr = document.createElement('tr');
      tr.draggable = true;
      tr.dataset.key = section.key;
      tr.innerHTML =
        '<td class="text-muted" title="Kéo để sắp xếp">⋮⋮</td>' +
        '<td><strong>' +
        escapeHtml(section.title || section.key) +
        '</strong><div class="small text-muted">' +
        escapeHtml(section.key) +
        '</div></td>' +
        '<td>' +
        (section.required
          ? '<span class="badge text-bg-secondary">Bắt buộc</span>'
          : '<div class="form-check form-switch m-0"><input class="form-check-input loe-lp-toggle" type="checkbox" data-key="' +
            escapeAttr(section.key) +
            '"' +
            (section.enabled ? ' checked' : '') +
            '></div>') +
        '</td>' +
        '<td class="text-end">' +
        '<button type="button" class="btn btn-sm btn-outline-secondary me-1 loe-lp-up" data-key="' +
        escapeAttr(section.key) +
        '"' +
        (index === 0 ? ' disabled' : '') +
        '>↑</button>' +
        '<button type="button" class="btn btn-sm btn-outline-secondary me-1 loe-lp-down" data-key="' +
        escapeAttr(section.key) +
        '"' +
        (index === sections.length - 1 ? ' disabled' : '') +
        '>↓</button>' +
        '<button type="button" class="btn btn-sm btn-primary loe-lp-edit" data-key="' +
        escapeAttr(section.key) +
        '">Chỉnh sửa</button>' +
        '</td>';
      rowsEl.appendChild(tr);
    });
    bindDrag();
  }

  function bindDrag() {
    var dragKey = null;
    Array.prototype.forEach.call(rowsEl.querySelectorAll('tr[data-key]'), function (tr) {
      tr.addEventListener('dragstart', function () {
        dragKey = tr.dataset.key;
        tr.classList.add('table-active');
      });
      tr.addEventListener('dragend', function () {
        tr.classList.remove('table-active');
        dragKey = null;
      });
      tr.addEventListener('dragover', function (e) {
        e.preventDefault();
      });
      tr.addEventListener('drop', function (e) {
        e.preventDefault();
        if (!dragKey || dragKey === tr.dataset.key) return;
        var keys = Array.prototype.map.call(rowsEl.querySelectorAll('tr[data-key]'), function (r) {
          return r.dataset.key;
        });
        var from = keys.indexOf(dragKey);
        var to = keys.indexOf(tr.dataset.key);
        if (from < 0 || to < 0) return;
        keys.splice(to, 0, keys.splice(from, 1)[0]);
        reorder(keys);
      });
    });
  }

  function reorder(keys) {
    api('/sa/landing/reorder', {
      method: 'POST',
      headers: headers(true),
      body: JSON.stringify({ order: keys }),
    })
      .then(function (data) {
        state.payload = data.payload;
        markDirty(false);
        renderSections();
        showAlert('Đã cập nhật thứ tự section.', 'success');
      })
      .catch(function (err) {
        showAlert(err.message, 'danger');
      });
  }

  function escapeHtml(s) {
    return String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
  function escapeAttr(s) {
    return escapeHtml(s).replace(/'/g, '&#39;');
  }

  function field(label, name, value, type) {
    type = type || 'text';
    if (type === 'textarea') {
      return (
        '<div class="mb-3"><label class="form-label">' +
        escapeHtml(label) +
        '</label><textarea class="form-control" name="' +
        escapeAttr(name) +
        '" rows="3">' +
        escapeHtml(value || '') +
        '</textarea></div>'
      );
    }
    if (type === 'media') {
      return (
        '<div class="mb-3"><label class="form-label">' +
        escapeHtml(label) +
        '</label><div class="input-group"><input type="number" class="form-control" name="' +
        escapeAttr(name) +
        '" value="' +
        escapeAttr(value || 0) +
        '" min="0" /><button type="button" class="btn btn-outline-secondary" data-loe-media="' +
        escapeAttr(name) +
        '">Chọn ảnh</button><button type="button" class="btn btn-outline-danger" data-loe-media-clear="' +
        escapeAttr(name) +
        '">Xóa</button></div>' +
        '<img class="img-thumbnail mt-2' +
        (value ? '' : ' d-none') +
        '" data-loe-media-preview="' +
        escapeAttr(name) +
        '" alt="" style="max-height:120px" /></div>'
      );
    }
    if (type === 'color') {
      return (
        '<div class="mb-3"><label class="form-label">' +
        escapeHtml(label) +
        '</label><input type="color" class="form-control form-control-color" name="' +
        escapeAttr(name) +
        '" value="' +
        escapeAttr(value || '#ffffff') +
        '" /></div>'
      );
    }
    if (type === 'select') {
      return '';
    }
    return (
      '<div class="mb-3"><label class="form-label">' +
      escapeHtml(label) +
      '</label><input type="' +
      escapeAttr(type) +
      '" class="form-control" name="' +
      escapeAttr(name) +
      '" value="' +
      escapeAttr(value || '') +
      '" /></div>'
    );
  }

  function itemsEditor(items, kind) {
    items = items || [];
    var html =
      '<div class="d-flex justify-content-between align-items-center mb-2"><strong>Danh sách</strong>' +
      '<button type="button" class="btn btn-sm btn-outline-primary" id="loe-lp-add-item">Thêm</button></div>' +
      '<div id="loe-lp-items">';
    items.forEach(function (item, idx) {
      html +=
        '<div class="border rounded p-2 mb-2 loe-lp-item" data-idx="' +
        idx +
        '">' +
        '<div class="d-flex justify-content-between mb-2"><span class="small text-muted">#' +
        (idx + 1) +
        '</span><button type="button" class="btn btn-sm btn-outline-danger loe-lp-del-item">Xóa</button></div>' +
        field('Tiêu đề', 'title_' + idx, item.title) +
        field('Mô tả', 'desc_' + idx, item.description, 'textarea') +
        field('Icon', 'icon_' + idx, item.icon) +
        (kind === 'features' || kind === 'workflow' ? field('Ảnh (ID)', 'image_id_' + idx, item.image_id || 0, 'media') : '') +
        (kind === 'features' ? field('Link', 'link_' + idx, item.link || '') : '') +
        '<div class="form-check"><input class="form-check-input" type="checkbox" name="enabled_' +
        idx +
        '"' +
        (item.enabled ? ' checked' : '') +
        '><label class="form-check-label">Hiển thị</label></div></div>';
    });
    html += '</div>';
    return html;
  }

  function openEditor(key) {
    var section = (state.payload.sections || []).find(function (s) {
      return s.key === key;
    });
    if (!section) return;
    state.editingKey = key;
    editorTitle.textContent = 'Chỉnh sửa · ' + (section.title || key);
    var c = section.content || {};
    var html = '';
    if (key === 'header') {
      html =
        field('Tên hệ thống', 'site_name', c.site_name) +
        field('Logo', 'logo_id', c.logo_id || 0, 'media') +
        field('Nút đăng nhập', 'login_text', c.login_text) +
        field('URL đăng nhập', 'login_url', c.login_url) +
        field('Nút đăng ký', 'register_text', c.register_text) +
        field('URL đăng ký', 'register_url', c.register_url) +
        field('Màu nền', 'bg_color', c.bg_color || '#ffffff', 'color') +
        field('Màu chữ', 'text_color', c.text_color || '#0B1F33', 'color') +
        '<hr/><strong>Menu</strong>' +
        itemsEditor(
          (c.menu || []).map(function (m, i) {
            return {
              id: 'm' + i,
              title: m.label,
              description: m.href,
              icon: '',
              enabled: m.enabled,
            };
          }),
          'menu'
        );
    } else if (key === 'hero') {
      html =
        field('Badge', 'badge', c.badge) +
        field('Tiêu đề', 'heading', c.heading) +
        field('Mô tả', 'description', c.description, 'textarea') +
        field('CTA 1 text', 'cta1_text', c.cta1_text) +
        field('CTA 1 URL', 'cta1_url', c.cta1_url) +
        field('CTA 2 text', 'cta2_text', c.cta2_text) +
        field('CTA 2 URL', 'cta2_url', c.cta2_url) +
        field('Ảnh chính', 'image_id', c.image_id || 0, 'media') +
        field('Ảnh phụ', 'image_secondary_id', c.image_secondary_id || 0, 'media') +
        field('Background color', 'bg_color', c.bg_color || '#F8FBFF', 'color') +
        field('Background image', 'bg_image_id', c.bg_image_id || 0, 'media') +
        '<div class="mb-3"><label class="form-label">Vị trí nội dung</label><select class="form-select" name="content_position">' +
        ['left', 'center', 'right']
          .map(function (v) {
            return '<option value="' + v + '"' + (c.content_position === v ? ' selected' : '') + '>' + v + '</option>';
          })
          .join('') +
        '</select></div>' +
        '<div class="mb-3"><label class="form-label">Vị trí ảnh</label><select class="form-select" name="image_position">' +
        ['right', 'left', 'none']
          .map(function (v) {
            return '<option value="' + v + '"' + (c.image_position === v ? ' selected' : '') + '>' + v + '</option>';
          })
          .join('') +
        '</select></div>';
    } else if (key === 'benefits' || key === 'features' || key === 'workflow') {
      html = field('Tiêu đề', 'heading', c.heading) + field('Mô tả', 'description', c.description, 'textarea') + itemsEditor(c.items || [], key);
    } else if (key === 'library') {
      html =
        field('Tiêu đề', 'heading', c.heading) +
        field('Mô tả', 'description', c.description, 'textarea') +
        field('Ảnh', 'image_id', c.image_id || 0, 'media') +
        field('CTA text', 'cta_text', c.cta_text) +
        field('CTA URL', 'cta_url', c.cta_url);
    } else if (key === 'cta') {
      html =
        field('Tiêu đề', 'heading', c.heading) +
        field('Mô tả', 'description', c.description, 'textarea') +
        field('Nút', 'button_text', c.button_text) +
        field('Link nút', 'button_url', c.button_url) +
        field('Background color', 'bg_color', c.bg_color || '#0B6BCB', 'color') +
        field('Background image', 'bg_image_id', c.bg_image_id || 0, 'media');
    } else if (key === 'footer') {
      html =
        field('Logo', 'logo_id', c.logo_id || 0, 'media') +
        field('Mô tả', 'description', c.description, 'textarea') +
        field('Email', 'email', c.email) +
        field('Điện thoại', 'phone', c.phone) +
        field('Địa chỉ', 'address', c.address) +
        field('Copyright', 'copyright', c.copyright) +
        '<hr/><strong>Liên kết</strong>' +
        itemsEditor(
          (c.links || []).map(function (m, i) {
            return { id: 'l' + i, title: m.label, description: m.href, icon: '', enabled: m.enabled };
          }),
          'menu'
        );
    }
    editorBody.innerHTML = '<form id="loe-lp-section-form">' + html + '</form>';
    if (c.logo_url) updateMediaPreview('logo_id', c.logo_url);
    if (c.image_url) updateMediaPreview('image_id', c.image_url);
    if (c.image_secondary_url) updateMediaPreview('image_secondary_id', c.image_secondary_url);
    if (c.bg_image_url) updateMediaPreview('bg_image_id', c.bg_image_url);
    bindEditorItemActions(key);
    if (modal) modal.show();
  }

  function bindEditorItemActions(kind) {
    var addBtn = document.getElementById('loe-lp-add-item');
    if (addBtn) {
      addBtn.addEventListener('click', function () {
        var section = (state.payload.sections || []).find(function (s) {
          return s.key === state.editingKey;
        });
        if (!section) return;
        var c = Object.assign({}, section.content || {});
        if (kind === 'header' || kind === 'footer') {
          // handled on save from form fields by reconstructing
        }
        var items = (c.items || []).slice();
        items.push({
          id: 'i' + Date.now(),
          icon: 'check',
          title: 'Mục mới',
          description: '',
          enabled: true,
          image_id: 0,
          link: '',
        });
        c.items = items;
        section.content = c;
        openEditor(state.editingKey);
      });
    }
    editorBody.querySelectorAll('.loe-lp-del-item').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var box = btn.closest('.loe-lp-item');
        if (box) box.remove();
      });
    });
  }

  function collectSectionContent(key) {
    var form = document.getElementById('loe-lp-section-form');
    if (!form) return {};
    var get = function (name) {
      var el = form.elements.namedItem(name);
      return el ? el.value : '';
    };
    var getNum = function (name) {
      return parseInt(get(name) || '0', 10) || 0;
    };
    if (key === 'header') {
      var menu = [];
      form.querySelectorAll('.loe-lp-item').forEach(function (box, idx) {
        menu.push({
          label: get('title_' + idx),
          href: get('desc_' + idx),
          enabled: !!(form.elements.namedItem('enabled_' + idx) && form.elements.namedItem('enabled_' + idx).checked),
        });
      });
      return {
        site_name: get('site_name'),
        logo_id: getNum('logo_id'),
        login_text: get('login_text'),
        login_url: get('login_url'),
        register_text: get('register_text'),
        register_url: get('register_url'),
        bg_color: get('bg_color'),
        text_color: get('text_color'),
        menu: menu,
      };
    }
    if (key === 'hero') {
      return {
        badge: get('badge'),
        heading: get('heading'),
        description: get('description'),
        cta1_text: get('cta1_text'),
        cta1_url: get('cta1_url'),
        cta2_text: get('cta2_text'),
        cta2_url: get('cta2_url'),
        image_id: getNum('image_id'),
        image_secondary_id: getNum('image_secondary_id'),
        bg_color: get('bg_color'),
        bg_image_id: getNum('bg_image_id'),
        content_position: get('content_position') || 'left',
        image_position: get('image_position') || 'right',
      };
    }
    if (key === 'benefits' || key === 'features' || key === 'workflow') {
      var items = [];
      form.querySelectorAll('.loe-lp-item').forEach(function (box, idx) {
        var row = {
          id: 'i' + idx + '-' + Date.now(),
          title: get('title_' + idx),
          description: get('desc_' + idx),
          icon: get('icon_' + idx),
          enabled: !!(form.elements.namedItem('enabled_' + idx) && form.elements.namedItem('enabled_' + idx).checked),
        };
        if (key !== 'benefits') row.image_id = getNum('image_id_' + idx);
        if (key === 'features') row.link = get('link_' + idx);
        items.push(row);
      });
      return { heading: get('heading'), description: get('description'), items: items };
    }
    if (key === 'library') {
      return {
        heading: get('heading'),
        description: get('description'),
        image_id: getNum('image_id'),
        cta_text: get('cta_text'),
        cta_url: get('cta_url'),
        show_featured: false,
        featured_question_ids: [],
      };
    }
    if (key === 'cta') {
      return {
        heading: get('heading'),
        description: get('description'),
        button_text: get('button_text'),
        button_url: get('button_url'),
        bg_color: get('bg_color'),
        bg_image_id: getNum('bg_image_id'),
      };
    }
    if (key === 'footer') {
      var links = [];
      form.querySelectorAll('.loe-lp-item').forEach(function (box, idx) {
        links.push({
          label: get('title_' + idx),
          href: get('desc_' + idx),
          enabled: !!(form.elements.namedItem('enabled_' + idx) && form.elements.namedItem('enabled_' + idx).checked),
        });
      });
      return {
        logo_id: getNum('logo_id'),
        description: get('description'),
        email: get('email'),
        phone: get('phone'),
        address: get('address'),
        copyright: get('copyright'),
        links: links,
        social: (state.payload.sections.find(function (s) {
          return s.key === 'footer';
        }).content.social || []),
      };
    }
    return {};
  }

  function saveSection() {
    var key = state.editingKey;
    if (!key) return;
    var content = collectSectionContent(key);
    var sections = (state.payload.sections || []).map(function (s) {
      if (s.key !== key) return s;
      return Object.assign({}, s, { content: content });
    });
    state.payload.sections = sections;
    state.payload.general = readGeneral();
    persistDraft('Đã lưu section vào bản nháp.');
    if (modal) modal.hide();
  }

  function persistDraft(okMsg) {
    state.payload.general = readGeneral();
    return api('/sa/landing', {
      method: 'POST',
      headers: headers(true),
      body: JSON.stringify({ payload: state.payload }),
    })
      .then(function (data) {
        state.payload = data.payload;
        state.meta = data.meta;
        markDirty(false);
        setLinks(data.preview_url, data.public_url || (state.meta && null));
        renderSections();
        fillGeneral(state.payload.general);
        renderMeta();
        showAlert(okMsg || 'Đã lưu nháp.', 'success');
      })
      .catch(function (err) {
        showAlert(err.message, 'danger');
      });
  }

  function renderMeta() {
    if (!metaEl || !state.meta) return;
    metaEl.textContent =
      'Draft cập nhật: ' +
      (state.meta.draft_updated_at || '—') +
      ' · Published: ' +
      (state.meta.published_at || '—') +
      ' · v' +
      (state.meta.version || 1);
  }

  function openMedia(fieldName, scope) {
    if (!wp || !wp.media) {
      showAlert('Media library không khả dụng.', 'warning');
      return;
    }
    var frame = wp.media({
      title: 'Chọn ảnh Landing Page',
      button: { text: 'Dùng ảnh này' },
      multiple: false,
      library: { type: 'image' },
    });
    frame.on('select', function () {
      var att = frame.state().get('selection').first().toJSON();
      var input =
        (scope || document).querySelector('[name="' + fieldName + '"]') ||
        generalForm.querySelector('[name="' + fieldName + '"]');
      if (input) {
        input.value = att.id;
        markDirty(true);
      }
      updateMediaPreview(fieldName, att.url || '');
      var previewInEditor = editorBody && editorBody.querySelector('[data-loe-media-preview="' + fieldName + '"]');
      if (previewInEditor && att.url) {
        previewInEditor.src = att.url;
        previewInEditor.classList.remove('d-none');
      }
    });
    frame.open();
  }

  document.addEventListener('click', function (e) {
    var mediaBtn = e.target.closest('[data-loe-media]');
    if (mediaBtn) {
      e.preventDefault();
      openMedia(mediaBtn.getAttribute('data-loe-media'), mediaBtn.closest('form') || document);
      return;
    }
    var clearBtn = e.target.closest('[data-loe-media-clear]');
    if (clearBtn) {
      e.preventDefault();
      var field = clearBtn.getAttribute('data-loe-media-clear');
      var input = (clearBtn.closest('form') || document).querySelector('[name="' + field + '"]');
      if (input) input.value = 0;
      updateMediaPreview(field, '');
      markDirty(true);
    }
  });

  rowsEl.addEventListener('click', function (e) {
    var edit = e.target.closest('.loe-lp-edit');
    if (edit) {
      openEditor(edit.getAttribute('data-key'));
      return;
    }
    var up = e.target.closest('.loe-lp-up');
    var down = e.target.closest('.loe-lp-down');
    if (up || down) {
      var key = (up || down).getAttribute('data-key');
      var keys = (state.payload.sections || [])
        .slice()
        .sort(function (a, b) {
          return (a.order || 0) - (b.order || 0);
        })
        .map(function (s) {
          return s.key;
        });
      var idx = keys.indexOf(key);
      if (idx < 0) return;
      var swap = up ? idx - 1 : idx + 1;
      if (swap < 0 || swap >= keys.length) return;
      var tmp = keys[idx];
      keys[idx] = keys[swap];
      keys[swap] = tmp;
      reorder(keys);
    }
  });

  rowsEl.addEventListener('change', function (e) {
    if (!e.target.classList.contains('loe-lp-toggle')) return;
    var key = e.target.getAttribute('data-key');
    api('/sa/landing/sections/' + encodeURIComponent(key), {
      method: 'POST',
      headers: headers(true),
      body: JSON.stringify({ enabled: e.target.checked }),
    })
      .then(function (data) {
        state.payload = data.payload;
        renderSections();
        showAlert(e.target.checked ? 'Đã bật section.' : 'Đã ẩn section.', 'success');
      })
      .catch(function (err) {
        e.target.checked = !e.target.checked;
        showAlert(err.message, 'danger');
      });
  });

  document.getElementById('loe-lp-editor-save').addEventListener('click', saveSection);
  document.getElementById('loe-lp-save').addEventListener('click', function () {
    persistDraft('Đã lưu bản nháp.');
  });
  document.getElementById('loe-lp-publish').addEventListener('click', function () {
    state.payload.general = readGeneral();
    api('/sa/landing', {
      method: 'POST',
      headers: headers(true),
      body: JSON.stringify({ payload: state.payload }),
    })
      .then(function () {
        return api('/sa/landing/publish', { method: 'POST', headers: headers(true), body: '{}' });
      })
      .then(function (data) {
        state.payload = data.payload;
        state.meta = data.meta;
        markDirty(false);
        setLinks(data.preview_url, data.public_url);
        renderSections();
        fillGeneral(state.payload.general);
        renderMeta();
        showAlert('Đã xuất bản Landing Page.', 'success');
      })
      .catch(function (err) {
        showAlert(err.message, 'danger');
      });
  });
  document.getElementById('loe-lp-reset').addEventListener('click', function () {
    if (!window.confirm('Khôi phục nội dung mặc định cho bản nháp?')) return;
    api('/sa/landing/reset', { method: 'POST', headers: headers(true), body: '{}' })
      .then(function (data) {
        state.payload = data.payload;
        state.meta = data.meta;
        renderSections();
        fillGeneral(state.payload.general);
        renderMeta();
        showAlert('Đã khôi phục mặc định (nháp). Hãy Xuất bản nếu muốn áp dụng công khai.', 'warning');
      })
      .catch(function (err) {
        showAlert(err.message, 'danger');
      });
  });

  generalForm.addEventListener('change', function () {
    markDirty(true);
  });

  window.addEventListener('beforeunload', function (e) {
    if (!state.dirty) return;
    e.preventDefault();
    e.returnValue = '';
  });

  api('/sa/landing')
    .then(function (data) {
      state.payload = data.payload;
      state.meta = data.meta;
      setLinks(data.preview_url, data.public_url);
      fillGeneral(state.payload.general);
      renderSections();
      renderMeta();
    })
    .catch(function (err) {
      showAlert(err.message, 'danger');
    });
})();
