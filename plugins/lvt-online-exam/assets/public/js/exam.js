(function () {
  'use strict';

  var app = document.getElementById('loe-exam-app');
  if (!app) return;

  var slug = app.getAttribute('data-slug');
  var rest = (app.getAttribute('data-rest') || '').replace(/\/$/, '');
  var state = {
    token: localStorage.getItem('loe_attempt_' + slug) || '',
    attempt: null,
    timerId: null
  };

  var alertEl = document.getElementById('loe-alert');
  var startPanel = document.getElementById('loe-start-panel');
  var attemptPanel = document.getElementById('loe-attempt-panel');
  var resultPanel = document.getElementById('loe-result-panel');
  var questionsEl = document.getElementById('loe-questions');

  function showAlert(message, type) {
    alertEl.className = 'alert alert-' + (type || 'info');
    alertEl.textContent = message;
    alertEl.classList.remove('d-none');
  }

  function hideAlert() {
    alertEl.classList.add('d-none');
    alertEl.textContent = '';
  }

  function esc(text) {
    var d = document.createElement('div');
    d.textContent = text == null ? '' : String(text);
    return d.innerHTML;
  }

  function api(path, options) {
    options = options || {};
    var headers = Object.assign({ 'Content-Type': 'application/json' }, options.headers || {});
    if (state.token) headers['X-LOE-Attempt-Token'] = state.token;
    return fetch(rest + path, Object.assign({}, options, { headers: headers, credentials: 'same-origin' })).then(function (res) {
      return res.json().then(function (body) {
        if (!res.ok) {
          var msg = (body && body.message) || 'Request failed';
          var err = new Error(msg);
          err.status = res.status;
          throw err;
        }
        return body;
      });
    });
  }

  function setToken(token) {
    state.token = token || '';
    if (token) localStorage.setItem('loe_attempt_' + slug, token);
    else localStorage.removeItem('loe_attempt_' + slug);
  }

  function renderMeta(data) {
    document.getElementById('loe-exam-title').textContent = data.exam_title || data.title || 'Đề thi';
    var bits = [];
    if (data.duration_minutes) bits.push(data.duration_minutes + ' phút');
    if (data.question_count != null) bits.push(data.question_count + ' câu');
    if (data.total_score != null) bits.push('Tối đa ' + data.total_score + ' điểm');
    if (data.expires_at) bits.push('Hết hạn: ' + data.expires_at + ' UTC');
    document.getElementById('loe-exam-meta').textContent = bits.join(' · ');
  }

  function startTimer(expiresAt) {
    var el = document.getElementById('loe-timer');
    if (state.timerId) clearInterval(state.timerId);
    if (!expiresAt) {
      el.textContent = '';
      return;
    }
    function tick() {
      var end = Date.parse(expiresAt.replace(' ', 'T') + 'Z');
      var left = Math.floor((end - Date.now()) / 1000);
      if (isNaN(end)) {
        el.textContent = '';
        return;
      }
      if (left <= 0) {
        el.textContent = 'Hết giờ';
        clearInterval(state.timerId);
        return;
      }
      var m = Math.floor(left / 60);
      var s = left % 60;
      el.textContent = 'Còn lại ' + m + ':' + String(s).padStart(2, '0');
    }
    tick();
    state.timerId = setInterval(tick, 1000);
  }

  function collectAnswers() {
    var answers = [];
    Array.prototype.forEach.call(questionsEl.querySelectorAll('[data-aqid]'), function (card) {
      var aqid = Number(card.getAttribute('data-aqid'));
      var type = card.getAttribute('data-type');
      var answer = null;
      if (type === 'multiple' || type === 'true_false') {
        var checked = card.querySelector('input[type="radio"]:checked');
        if (checked) answer = { option_id: Number(checked.value) };
      } else if (type === 'multi') {
        var ids = Array.prototype.map
          .call(card.querySelectorAll('input[type="checkbox"]:checked'), function (el) {
            return Number(el.value);
          });
        answer = { option_ids: ids };
      } else if (type === 'fill' || type === 'essay') {
        var text = card.querySelector('textarea, input[type="text"]');
        answer = { text: text ? text.value : '' };
      }
      if (answer) answers.push({ attempt_question_id: aqid, answer: answer });
    });
    return answers;
  }

  function renderQuestions(attempt) {
    state.attempt = attempt;
    renderMeta(attempt);
    startTimer(attempt.expires_at);
    startPanel.classList.add('d-none');
    resultPanel.classList.add('d-none');
    attemptPanel.classList.remove('d-none');

    if (attempt.status === 'submitted' || attempt.status === 'graded') {
      showResult(attempt);
      return;
    }

    questionsEl.innerHTML = (attempt.questions || [])
      .map(function (q, idx) {
        var body = '';
        if (q.type === 'multiple' || q.type === 'true_false') {
          body = (q.options || [])
            .map(function (opt) {
              var checked = q.answer && Number(q.answer.option_id) === Number(opt.id) ? ' checked' : '';
              return (
                '<div class="form-check">' +
                '<input class="form-check-input" type="radio" name="q' +
                q.attempt_question_id +
                '" id="o' +
                opt.id +
                '" value="' +
                opt.id +
                '"' +
                checked +
                ' />' +
                '<label class="form-check-label" for="o' +
                opt.id +
                '">' +
                esc((opt.label ? opt.label + '. ' : '') + opt.content) +
                '</label></div>'
              );
            })
            .join('');
        } else if (q.type === 'multi') {
          var selected = (q.answer && q.answer.option_ids) || [];
          body = (q.options || [])
            .map(function (opt) {
              var checked = selected.map(Number).indexOf(Number(opt.id)) !== -1 ? ' checked' : '';
              return (
                '<div class="form-check">' +
                '<input class="form-check-input" type="checkbox" id="o' +
                opt.id +
                '" value="' +
                opt.id +
                '"' +
                checked +
                ' />' +
                '<label class="form-check-label" for="o' +
                opt.id +
                '">' +
                esc((opt.label ? opt.label + '. ' : '') + opt.content) +
                '</label></div>'
              );
            })
            .join('');
        } else if (q.type === 'fill') {
          body =
            '<input type="text" class="form-control" value="' +
            esc((q.answer && q.answer.text) || '') +
            '" />';
        } else {
          body =
            '<textarea class="form-control" rows="4">' +
            esc((q.answer && q.answer.text) || '') +
            '</textarea>';
        }
        return (
          '<article class="loe-q-card" data-aqid="' +
          q.attempt_question_id +
          '" data-type="' +
          esc(q.type) +
          '">' +
          '<div class="loe-q-stem">Câu ' +
          (idx + 1) +
          '. ' +
          esc(q.stem) +
          ' <span class="text-muted fw-normal">(' +
          esc(q.score_max) +
          'đ)</span></div>' +
          body +
          '</article>'
        );
      })
      .join('');
  }

  function showResult(attempt) {
    attemptPanel.classList.add('d-none');
    startPanel.classList.add('d-none');
    resultPanel.classList.remove('d-none');
    if (state.timerId) clearInterval(state.timerId);
    document.getElementById('loe-timer').textContent = '';
    document.getElementById('loe-exam-meta').textContent = attempt.student_name
      ? 'Thí sinh: ' + attempt.student_name
      : '';
    var result = attempt.result;
    if (result) {
      document.getElementById('loe-result-score').textContent =
        result.score_total + ' / ' + result.score_max + ' (' + result.percent + '%)';
      document.getElementById('loe-result-note').textContent =
        result.status === 'partial'
          ? 'Có câu tự luận chưa chấm — điểm tạm thời.'
          : 'Đã chấm tự động.';
    } else {
      document.getElementById('loe-result-score').textContent = 'Đã nộp bài';
      document.getElementById('loe-result-note').textContent = '';
    }
  }

  function loadPublic() {
    return api('/public/exams/' + encodeURIComponent(slug)).then(function (data) {
      renderMeta(data);
    });
  }

  function resumeIfPossible() {
    if (!state.token) return Promise.resolve();
    return api('/attempts/current')
      .then(function (attempt) {
        renderQuestions(attempt);
      })
      .catch(function () {
        setToken('');
      });
  }

  document.getElementById('loe-start-form').addEventListener('submit', function (e) {
    e.preventDefault();
    hideAlert();
    api('/public/exams/' + encodeURIComponent(slug) + '/start', {
      method: 'POST',
      body: JSON.stringify({
        student_name: document.getElementById('loe-student-name').value.trim(),
        student_code: document.getElementById('loe-student-code').value.trim(),
        student_class_label: document.getElementById('loe-student-class').value.trim()
      })
    })
      .then(function (attempt) {
        setToken(attempt.attempt_token);
        renderQuestions(attempt);
      })
      .catch(function (err) {
        showAlert(err.message, 'danger');
      });
  });

  var saveTimer = null;
  questionsEl.addEventListener('change', function () {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(function () {
      api('/attempts/current', {
        method: 'PATCH',
        body: JSON.stringify({ answers: collectAnswers() })
      }).catch(function () {});
    }, 400);
  });

  document.getElementById('loe-submit').addEventListener('click', function () {
    if (!window.confirm('Nộp bài? Bạn sẽ không sửa được nữa.')) return;
    hideAlert();
    api('/attempts/current', {
      method: 'PATCH',
      body: JSON.stringify({ answers: collectAnswers() })
    })
      .then(function () {
        return api('/attempts/submit', { method: 'POST', body: '{}' });
      })
      .then(function (attempt) {
        showResult(attempt);
      })
      .catch(function (err) {
        showAlert(err.message, 'danger');
      });
  });

  loadPublic()
    .then(resumeIfPossible)
    .catch(function (err) {
      showAlert(err.message || 'Không tải được đề thi.', 'danger');
      startPanel.classList.add('d-none');
    });
})();
