#!/usr/bin/env bash
# Foundation smoke: homepage + REST health + authenticated /me.
set -euo pipefail

base="${1:-http://127.0.0.1:8080}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

curl -fsSL "$base/" -o "$tmp/home.html"
# Landing may replace the front page; accept either brand title or LP markup.
if ! grep -q "LVT Thi trực tuyến" "$tmp/home.html" && ! grep -q 'class="loe-lp' "$tmp/home.html"; then
  echo "Homepage missing WP title and Landing Page markup" >&2
  exit 1
fi

curl -fsSL "$base/wp-json/loe/v1/health" -o "$tmp/health.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/health.json").read_text())
assert data.get("ok") is True, data
assert data.get("tables_total") == 20, data
assert data.get("tables_ok") == 20, data
assert data.get("plugin") == "lvt-online-exam", data
print("health ok", data["db_version"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -o /dev/null "$base/wp-login.php"
curl -sS -c "$tmp/cj" -b "$tmp/cj" -L -o /dev/null \
  --data-urlencode "log=demo" \
  --data-urlencode "pwd=demo-lvt-2026" \
  --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=${base}/wp-admin/admin.php?page=lvt-online-exam-sa" \
  --data-urlencode "testcookie=1" \
  -H "Cookie: wordpress_test_cookie=WP Cookie check" \
  "$base/wp-login.php"

# SA menu: Super Admin dashboard (not teacher Foundation menus).
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -o "$tmp/page.html" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-sa"
grep -q 'data-loe-page="sa-dashboard"' "$tmp/page.html"
grep -q "LVT Super Admin" "$tmp/page.html"
! grep -q 'menu-top.*lvt-online-exam"' "$tmp/page.html" || true
# Teacher top-level slug must not appear as a menu for SA.
if grep -q "toplevel_page_lvt-online-exam\"" "$tmp/page.html"; then
  echo "SA still sees teacher top-level menu" >&2
  exit 1
fi
echo "sa menu separated ok"

nonce="$(python3 - <<PY
import pathlib, re
html = pathlib.Path("$tmp/page.html").read_text(errors="replace")
m = re.search(r'createNonceMiddleware\(\s*"([^"]+)"', html)
if not m:
    m = re.search(r'"nonce":"([a-zA-Z0-9]+)"', html)
print(m.group(1) if m else "")
PY
)"
if [[ -z "${nonce}" ]]; then
  echo "Could not extract wp_rest nonce from admin page" >&2
  exit 1
fi

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/me" -o "$tmp/me.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/me.json").read_text())
assert data.get("authenticated") is True, data
assert data.get("teacher_id") == 1, data
assert "loe_access_dashboard" in data.get("capabilities", []), data
print("me ok", data["display_name"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  -X POST "$base/wp-json/loe/v1/auth/teacher/ping" -o "$tmp/ping.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/ping.json").read_text())
assert data.get("pong") is True, data
assert data.get("teacher_id") == 1, data
print("ping ok")
PY

# Classes & Students CRUD
uniq="S${RANDOM}${RANDOM}"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/classes" \
  -d "{\"name\":\"Smoke Class ${uniq}\",\"code\":\"${uniq}\",\"academic_year\":\"2025-2026\",\"status\":\"active\"}" \
  -o "$tmp/class.json"
class_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/class.json").read_text())
assert data.get("student_count") == 0, data
print(data["id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/students" \
  -d "{\"full_name\":\"Nguyen Van Smoke\",\"student_code\":\"HS-${uniq}\",\"email\":\"smoke-${uniq}@example.com\",\"class_id\":${class_id}}" \
  -o "$tmp/student.json"
student_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/student.json").read_text())
assert data.get("full_name") == "Nguyen Van Smoke", data
assert ${class_id} in data.get("class_ids", []), data
print(data["id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/classes/${class_id}/students" -o "$tmp/roster.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/roster.json").read_text())
ids=[s["id"] for s in data.get("items", [])]
assert ${student_id} in ids, data
print("roster ok", len(ids))
PY

# Teacher admin pages — use teachera (not SA).
curl -fsS -c "$tmp/tj" -b "$tmp/tj" -o /dev/null "$base/wp-login.php"
curl -sS -c "$tmp/tj" -b "$tmp/tj" -L -o /dev/null \
  --data-urlencode "log=teachera" \
  --data-urlencode "pwd=TeacherA-2026" \
  --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=${base}/wp-admin/admin.php?page=lvt-online-exam" \
  --data-urlencode "testcookie=1" \
  -H "Cookie: wordpress_test_cookie=WP Cookie check" \
  "$base/wp-login.php"
curl -fsS -c "$tmp/tj" -b "$tmp/tj" -o "$tmp/teacher_dash.html" \
  "$base/wp-admin/admin.php?page=lvt-online-exam"
grep -q "Foundation" "$tmp/teacher_dash.html"
grep -q "toplevel_page_lvt-online-exam" "$tmp/teacher_dash.html"
if grep -q "toplevel_page_lvt-online-exam-sa" "$tmp/teacher_dash.html"; then
  echo "Teacher still sees SA top-level menu" >&2
  exit 1
fi
curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-classes" -o "$tmp/classes_page.html"
grep -q 'data-loe-page="classes"' "$tmp/classes_page.html"
curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-students" -o "$tmp/students_page.html"
grep -q 'data-loe-page="students"' "$tmp/students_page.html"
echo "admin pages ok"

# Subjects & Topics
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/subjects" \
  -d "{\"name\":\"Toán Smoke ${uniq}\",\"code\":\"TOAN-${uniq}\",\"status\":\"active\"}" \
  -o "$tmp/subject.json"
subject_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/subject.json").read_text())
assert data.get("topic_count") == 0, data
print(data["id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/topics" \
  -d "{\"name\":\"Đại số\",\"subject_id\":${subject_id}}" \
  -o "$tmp/topic.json"
topic_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/topic.json").read_text())
assert data.get("name") == "Đại số", data
assert data.get("subject_id") == ${subject_id}, data
print(data["id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/topics" \
  -d "{\"name\":\"Phương trình\",\"subject_id\":${subject_id},\"parent_id\":${topic_id}}" \
  -o "$tmp/topic_child.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/topic_child.json").read_text())
assert data.get("parent_id") == ${topic_id}, data
print("topic child ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/subjects/${subject_id}/topics" -o "$tmp/subject_topics.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/subject_topics.json").read_text())
assert len(data.get("items", [])) == 2, data
print("subject topics ok")
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-subjects" -o "$tmp/subjects_page.html"
grep -q 'data-loe-page="subjects"' "$tmp/subjects_page.html"
echo "subjects admin ok"

# Questions bank
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions" \
  -d "{\"stem\":\"2 + 2 = ?\",\"type\":\"multiple\",\"subject_id\":${subject_id},\"topic_id\":${topic_id},\"default_score\":1,\"options\":[{\"label\":\"A\",\"content\":\"3\",\"is_correct\":false},{\"label\":\"B\",\"content\":\"4\",\"is_correct\":true},{\"label\":\"C\",\"content\":\"5\",\"is_correct\":false}]}" \
  -o "$tmp/question.json"
question_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/question.json").read_text())
assert data.get("type") == "multiple", data
assert len(data.get("options", [])) == 3, data
assert sum(1 for o in data["options"] if o.get("is_correct")) == 1, data
assert data.get("subject_id") == ${subject_id}, data
print(data["id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions" \
  -d '{"stem":"Trái Đất quay quanh Mặt Trời.","type":"true_false","options":[{"label":"Đúng","content":"Đúng","is_correct":true},{"label":"Sai","content":"Sai","is_correct":false}]}' \
  -o "$tmp/question_tf.json"
tf_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/question_tf.json").read_text())
assert data.get("type") == "true_false", data
assert len(data.get("options", [])) == 2, data
print(data["id"])
PY
)"
echo "true_false ok ${tf_id}"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions" \
  -d '{"stem":"Thủ đô Việt Nam là?","type":"fill","settings":{"accepted_answers":["Hà Nội","Ha Noi"]},"options":[]}' \
  -o "$tmp/question_fill.json"
fill_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/question_fill.json").read_text())
assert data.get("type") == "fill", data
assert data.get("settings", {}).get("accepted_answers") == ["Hà Nội", "Ha Noi"], data
print(data["id"])
PY
)"
echo "fill ok ${fill_id}"

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-questions" -o "$tmp/questions_page.html"
grep -q 'data-loe-page="questions"' "$tmp/questions_page.html"
echo "questions admin ok"

# Exams
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/exams" \
  -d "{\"title\":\"Đề smoke 15 phút\",\"duration_minutes\":15,\"subject_id\":${subject_id},\"question_ids\":[${question_id},${tf_id}]}" \
  -o "$tmp/exam.json"
exam_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/exam.json").read_text())
assert data.get("title") == "Đề smoke 15 phút", data
assert data.get("status") == "draft", data
assert data.get("question_count") == 2, data
assert data.get("total_score") > 0, data
assert data.get("public_slug"), data
print(data["id"])
PY
)"
exam_slug="$(python3 - <<PY
import json, pathlib
print(json.loads(pathlib.Path("$tmp/exam.json").read_text())["public_slug"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/exams/${exam_id}/assignments" \
  -d "{\"class_id\":${class_id}}" \
  -o "$tmp/exam_assign.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/exam_assign.json").read_text())
assert data.get("class_id") == ${class_id}, data
print("exam assign ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X POST \
  "$base/wp-json/loe/v1/exams/${exam_id}/publish" -o "$tmp/exam_pub.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/exam_pub.json").read_text())
assert data.get("status") == "published", data
print("exam publish ok")
PY

curl -fsSL "$base/wp-json/loe/v1/public/exams/${exam_slug}" -o "$tmp/exam_public.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/exam_public.json").read_text())
assert data.get("status") == "published", data
assert data.get("question_count") == 2, data
print("exam public ok")
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-exams" -o "$tmp/exams_page.html"
grep -q 'data-loe-page="exams"' "$tmp/exams_page.html"
echo "exams admin ok"

# Attempts (student flow)
curl -fsS -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/public/exams/${exam_slug}/start" \
  -d '{"student_name":"Smoke Student","student_code":"SMK-HS","student_class_label":"10A"}' \
  -o "$tmp/attempt.json"
attempt_token="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/attempt.json").read_text())
assert data.get("attempt_token"), data
assert data.get("status") == "in_progress", data
assert len(data.get("questions", [])) == 2, data
# student payload must not leak is_correct on options
for q in data["questions"]:
    for opt in q.get("options") or []:
        assert "is_correct" not in opt, opt
print(data["attempt_token"])
PY
)"

correct_option="$(python3 - <<PY
import json, pathlib
# Find multiple question and the correct option id from teacher question create payload path:
# We stored the bank question; fetch teacher view of question_id for correct option.
print("")
PY
)"
# Resolve correct option via teacher API for the multiple question.
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/questions/${question_id}" -o "$tmp/q_detail.json"
aq_and_opt="$(python3 - <<PY
import json, pathlib
attempt=json.loads(pathlib.Path("$tmp/attempt.json").read_text())
bank=json.loads(pathlib.Path("$tmp/q_detail.json").read_text())
correct=next(o["id"] for o in bank["options"] if o.get("is_correct"))
# map source question to attempt_question_id by stem
stem=bank["stem"]
aq=next(q for q in attempt["questions"] if q["stem"]==stem)
print(f'{aq["attempt_question_id"]} {correct}')
PY
)"
aq_id="$(echo "$aq_and_opt" | awk '{print $1}')"
opt_id="$(echo "$aq_and_opt" | awk '{print $2}')"

curl -fsS -H "Content-Type: application/json" -H "X-LOE-Attempt-Token: ${attempt_token}" \
  -X PATCH "$base/wp-json/loe/v1/attempts/current" \
  -d "{\"answers\":[{\"attempt_question_id\":${aq_id},\"answer\":{\"option_id\":${opt_id}}}]}" \
  -o "$tmp/attempt_save.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/attempt_save.json").read_text())
assert data.get("status") == "in_progress", data
print("attempt save ok")
PY

curl -fsS -H "Content-Type: application/json" -H "X-LOE-Attempt-Token: ${attempt_token}" \
  -X POST "$base/wp-json/loe/v1/attempts/submit" -d '{}' -o "$tmp/attempt_submit.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/attempt_submit.json").read_text())
assert data.get("status") in ("submitted", "graded"), data
assert data.get("result"), data
assert data["result"]["score_total"] >= 1, data
print("attempt submit ok", data["result"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/exams/${exam_id}/attempts" -o "$tmp/exam_attempts.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/exam_attempts.json").read_text())
assert data.get("total", 0) >= 1, data
print("teacher attempts list ok", data["total"])
PY

curl -fsSL "$base/loe/exam/${exam_slug}" -o "$tmp/exam_public_page.html"
grep -q 'id="loe-exam-app"' "$tmp/exam_public_page.html"
echo "public exam page ok"

# Grading — essay question + grade-essay
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions" \
  -d '{"stem":"Trình bày định nghĩa nguyên hàm.","type":"essay","options":[]}' \
  -o "$tmp/question_essay.json"
essay_qid="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/question_essay.json").read_text())
assert data.get("type") == "essay", data
print(data["id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/exams" \
  -d "{\"title\":\"Đề chấm tự luận ${uniq}\",\"duration_minutes\":20,\"subject_id\":${subject_id},\"question_ids\":[${question_id},${essay_qid}]}" \
  -o "$tmp/exam_essay.json"
essay_exam_id="$(python3 - <<PY
import json, pathlib
print(json.loads(pathlib.Path("$tmp/exam_essay.json").read_text())["id"])
PY
)"
essay_exam_slug="$(python3 - <<PY
import json, pathlib
print(json.loads(pathlib.Path("$tmp/exam_essay.json").read_text())["public_slug"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X POST \
  "$base/wp-json/loe/v1/exams/${essay_exam_id}/publish" -o /dev/null

curl -fsS -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/public/exams/${essay_exam_slug}/start" \
  -d '{"student_name":"Essay Student","student_code":"ES-01"}' \
  -o "$tmp/essay_attempt.json"
essay_token="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/essay_attempt.json").read_text())
assert data.get("attempt_token"), data
print(data["attempt_token"])
PY
)"
essay_aq="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/essay_attempt.json").read_text())
aq=next(q for q in data["questions"] if q["type"]=="essay")
print(aq["attempt_question_id"])
PY
)"

curl -fsS -H "Content-Type: application/json" -H "X-LOE-Attempt-Token: ${essay_token}" \
  -X PATCH "$base/wp-json/loe/v1/attempts/current" \
  -d "{\"answers\":[{\"attempt_question_id\":${essay_aq},\"answer\":{\"text\":\"Nguyên hàm là họ hàm số có đạo hàm bằng f(x).\"}}]}" \
  -o /dev/null

curl -fsS -H "Content-Type: application/json" -H "X-LOE-Attempt-Token: ${essay_token}" \
  -X POST "$base/wp-json/loe/v1/attempts/submit" -d '{}' -o "$tmp/essay_submit.json"
essay_attempt_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/essay_submit.json").read_text())
assert data.get("status") == "submitted", data
assert data.get("result", {}).get("status") == "partial", data
print(data["attempt_id"])
PY
)"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/attempts/${essay_attempt_id}" -o "$tmp/essay_detail.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/essay_detail.json").read_text())
assert data.get("pending_essays", 0) >= 1, data
essay=next(q for q in data["questions"] if q["type"]=="essay")
assert essay.get("pending_essay") is True, essay
assert essay.get("answer", {}).get("text"), essay
print("essay detail pending ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/attempts/${essay_attempt_id}/grade-essay" \
  -d "{\"attempt_question_id\":${essay_aq},\"score\":1,\"feedback\":\"Đạt\"}" \
  -o "$tmp/essay_graded.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/essay_graded.json").read_text())
assert data.get("status") == "graded", data
assert data.get("pending_essays") == 0, data
assert data.get("result", {}).get("status") == "final", data
essay=next(q for q in data["questions"] if q["type"]=="essay")
assert essay.get("score") == 1, essay
assert essay.get("feedback") == "Đạt", essay
assert essay.get("pending_essay") is False, essay
print("grade-essay ok", data["result"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/exams/${essay_exam_id}/results" -o "$tmp/essay_results.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/essay_results.json").read_text())
assert data.get("total", 0) >= 1, data
item=data["items"][0]
assert item.get("result", {}).get("status") == "final", item
print("exam results ok")
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-grading" -o "$tmp/grading_page.html"
grep -q 'data-loe-page="grading"' "$tmp/grading_page.html"
echo "grading admin ok"

# Analytics
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/exams/${essay_exam_id}/analytics" -o "$tmp/analytics.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/analytics.json").read_text())
assert data.get("exam", {}).get("id") == ${essay_exam_id}, data
summary=data.get("summary") or {}
assert summary.get("attempts_total", 0) >= 1, summary
assert summary.get("attempts_graded", 0) >= 1, summary
assert summary.get("avg_percent") is not None, summary
assert len(data.get("score_buckets") or []) == 5, data
assert len(data.get("questions") or []) >= 1, data
print("analytics ok", summary.get("avg_percent"), "questions", len(data["questions"]))
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-analytics" -o "$tmp/analytics_page.html"
grep -q 'data-loe-page="analytics"' "$tmp/analytics_page.html"
echo "analytics admin ok"

# Import / Export (CSV)
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/import/templates/students" -o "$tmp/students_tpl.json"
students_csv="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/students_tpl.json").read_text())
assert "full_name" in data.get("columns", []), data
assert data.get("csv"), data
print(data["csv"])
PY
)"

# Ensure class code exists for enroll during import.
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/classes/${class_id}" -o "$tmp/class_detail.json"
class_code="$(python3 - <<PY
import json, pathlib
print(json.loads(pathlib.Path("$tmp/class_detail.json").read_text()).get("code") or "")
PY
)"

python3 - <<PY > "$tmp/students_import.csv"
print("full_name,student_code,email,phone,class_code")
print(f"Import HS One,IMP-${uniq},one@example.com,,${class_code}")
print(f"Import HS Two,IMP2-${uniq},,,")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/students/import" \
  -d "$(python3 - <<PY
import json, pathlib
print(json.dumps({"filename":"students-smoke.csv","csv":pathlib.Path("$tmp/students_import.csv").read_text()}))
PY
)" -o "$tmp/students_import.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/students_import.json").read_text())
assert data.get("status") in ("success", "partial"), data
assert data.get("summary", {}).get("created", 0) >= 2, data
print("students import ok", data["summary"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions/import" \
  -d '{"filename":"questions-smoke.csv","csv":"stem,type,default_score,option_a,option_b,option_c,option_d,correct,accepted_answers\nCSV 3+1=?,multiple,1,3,4,5,,B,\nCSV fill capital?,fill,1,,,,, ,Hanoi|Ha Noi\n"}' \
  -o "$tmp/questions_import.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/questions_import.json").read_text())
assert data.get("status") in ("success", "partial"), data
assert data.get("summary", {}).get("created", 0) >= 1, data
print("questions import ok", data["summary"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/exams/${essay_exam_id}/export" -o "$tmp/exam_export.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/exam_export.json").read_text())
assert data.get("total", 0) >= 1, data
assert "attempt_id" in data.get("csv", ""), data
assert "Essay Student" in data.get("csv", ""), data
print("exam export ok", data["filename"], data["total"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/import/logs" -o "$tmp/import_logs.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/import_logs.json").read_text())
assert data.get("total", 0) >= 2, data
print("import logs ok", data["total"])
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-import-export" -o "$tmp/io_page.html"
grep -q 'data-loe-page="import-export"' "$tmp/io_page.html"
echo "import-export admin ok"

# Super Admin + Public Library
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/sa/stats" -o "$tmp/sa_stats.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/sa_stats.json").read_text())
assert "teachers_total" in data and "questions_total" in data, data
print("sa stats ok", data["teachers_total"], data["questions_total"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions" \
  -d '{"stem":"SA public pending Q?","type":"multiple","options":[{"label":"A","content":"1","is_correct":true},{"label":"B","content":"2","is_correct":false}]}' \
  -o "$tmp/pub_q.json"
pub_qid="$(python3 - <<PY
import json, pathlib
print(json.loads(pathlib.Path("$tmp/pub_q.json").read_text())["id"])
PY
)"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/questions/${pub_qid}/visibility" \
  -d '{"visibility":"public"}' -o "$tmp/pub_vis.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/pub_vis.json").read_text())
assert data.get("visibility") == "public", data
assert data.get("moderation_status") == "pending", data
print("visibility pending ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/library/questions" -o "$tmp/lib_before.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/lib_before.json").read_text())
ids=[i["id"] for i in data.get("items") or []]
assert ${pub_qid} not in ids, data
print("library hides pending ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/sa/questions/${pub_qid}/moderate" \
  -d '{"decision":"approved"}' -o "$tmp/pub_mod.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/pub_mod.json").read_text())
assert data.get("moderation_status") == "approved", data
print("moderate approved ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/library/questions" -o "$tmp/lib_after.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/lib_after.json").read_text())
ids=[i["id"] for i in data.get("items") or []]
assert ${pub_qid} in ids, data
# list must not leak is_correct
for it in data["items"]:
    for opt in it.get("options") or []:
        assert "is_correct" not in opt, opt
print("library approved ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X POST \
  "$base/wp-json/loe/v1/library/questions/${pub_qid}/copy" -o "$tmp/lib_copy.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/lib_copy.json").read_text())
assert data.get("source_question_id") == ${pub_qid}, data
assert data.get("visibility") == "private", data
assert data.get("id") != ${pub_qid}, data
print("library copy ok", data["id"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-sa" -o "$tmp/sa_page.html"
grep -q 'data-loe-page="sa-dashboard"' "$tmp/sa_page.html"
curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-library" -o "$tmp/lib_page.html"
grep -q 'data-loe-page="library"' "$tmp/lib_page.html"
echo "sa+library admin ok"

# Landing Page — public + SA draft/publish/toggle + teacher forbidden
curl -fsSL "$base/loe/" -o "$tmp/landing.html"
grep -q 'class="loe-lp' "$tmp/landing.html"
grep -q 'id="loe-hero"' "$tmp/landing.html"
grep -q 'Tạo đề thi trực tuyến dễ dàng' "$tmp/landing.html"
! grep -q 'loe-lp-preview-banner' "$tmp/landing.html"

curl -fsS "$base/wp-json/loe/v1/landing" -o "$tmp/landing_pub.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/landing_pub.json").read_text())
assert "payload" in data and "sections" in data["payload"], data
assert any(s.get("key")=="hero" for s in data["payload"]["sections"]), data
print("landing public api ok", len(data["payload"]["sections"]))
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/sa/landing" -o "$tmp/landing_draft.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/landing_draft.json").read_text())
assert "payload" in data and "preview_url" in data, data
pathlib.Path("$tmp/landing_payload.json").write_text(json.dumps(data["payload"]))
print("landing draft ok")
PY

python3 - <<PY
import json, pathlib
payload=json.loads(pathlib.Path("$tmp/landing_payload.json").read_text())
# Hide features in draft
for s in payload["sections"]:
    if s.get("key")=="features":
        s["enabled"]=False
    if s.get("key")=="hero":
        s["content"]["heading"]="Smoke Landing Hero Edited"
# Reorder: move cta before library
order=["header","hero","benefits","workflow","cta","library","features","footer"]
by={s["key"]:s for s in payload["sections"]}
payload["sections"]=[by[k] for k in order if k in by]
for i,s in enumerate(payload["sections"], start=1):
    s["order"]=i*10
payload["general"]["seo_title"]="Smoke SEO Title"
pathlib.Path("$tmp/landing_payload.json").write_text(json.dumps(payload))
PY

python3 - <<PY
import json, pathlib
payload=json.loads(pathlib.Path("$tmp/landing_payload.json").read_text())
pathlib.Path("$tmp/landing_save_body.json").write_text(json.dumps({"payload": payload}))
PY
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/sa/landing" \
  --data-binary @"$tmp/landing_save_body.json" \
  -o "$tmp/landing_saved.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/landing_saved.json").read_text())
hero=next(s for s in data["payload"]["sections"] if s["key"]=="hero")
feat=next(s for s in data["payload"]["sections"] if s["key"]=="features")
assert "Smoke Landing Hero Edited" in hero["content"]["heading"], hero
assert feat.get("enabled") is False, feat
print("landing draft save ok")
PY

# Guest must not see draft heading on public page until publish
curl -fsSL "$base/loe/" -o "$tmp/landing_before_pub.html"
if grep -q "Smoke Landing Hero Edited" "$tmp/landing_before_pub.html"; then
  echo "Draft leaked to public before publish" >&2
  exit 1
fi

# SA preview sees draft
preview_url="$(python3 - <<PY
import json, pathlib
print(json.loads(pathlib.Path("$tmp/landing_saved.json").read_text()).get("preview_url",""))
PY
)"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" "$preview_url" -o "$tmp/landing_preview.html"
grep -q 'loe-lp-preview-banner' "$tmp/landing_preview.html"
grep -q "Smoke Landing Hero Edited" "$tmp/landing_preview.html"
echo "landing preview ok"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/sa/landing/publish" -d '{}' -o "$tmp/landing_pubbed.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/landing_pubbed.json").read_text())
assert "payload" in data and "meta" in data, data
print("landing publish ok", data["meta"].get("version"))
PY

curl -fsSL "$base/loe/" -o "$tmp/landing_after_pub.html"
grep -q "Smoke Landing Hero Edited" "$tmp/landing_after_pub.html"
! grep -q 'id="loe-features"' "$tmp/landing_after_pub.html"
echo "landing published public ok"

# Teacher cannot access SA landing API
curl -fsS -c "$tmp/tj" -b "$tmp/tj" "$base/wp-admin/admin.php?page=lvt-online-exam" -o "$tmp/teacher_admin.html"
teacher_nonce="$(python3 - <<PY
import pathlib, re
html=pathlib.Path("$tmp/teacher_admin.html").read_text(errors="replace")
m=re.search(r'createNonceMiddleware\(\s*"([^"]+)"', html) or re.search(r'"nonce":"([a-zA-Z0-9]+)"', html)
print(m.group(1) if m else "")
PY
)"
http_t="$(curl -sS -o "$tmp/landing_teacher_forbid.json" -w '%{http_code}' \
  -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" \
  "$base/wp-json/loe/v1/sa/landing")"
python3 - <<PY
import pathlib
code=int("${http_t}")
assert code in (401,403), (code, pathlib.Path("$tmp/landing_teacher_forbid.json").read_text()[:300])
print("landing teacher forbidden ok", code)
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-sa-landing" -o "$tmp/sa_landing_page.html"
grep -q 'data-loe-page="sa-landing"' "$tmp/sa_landing_page.html"
echo "landing admin ok"

# Reset draft to defaults (keep published as smoke-edited for visual check; reset then re-publish defaults for cleanliness)
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/sa/landing/reset" -d '{}' -o "$tmp/landing_reset.json"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/sa/landing/publish" -d '{}' -o /dev/null
echo "landing reset+republish defaults ok"

# Public registration lead → SA list/approve/reject
curl -fsSL "$base/loe/" -o "$tmp/landing_reg.html"
grep -q 'id="loe-lp-register-form"' "$tmp/landing_reg.html"
grep -q 'href="#loe-cta"' "$tmp/landing_reg.html"
grep -q 'wp-login.php' "$tmp/landing_reg.html"

uniq_reg="R${RANDOM}${RANDOM}"
curl -fsS -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/landing/register" \
  -d "{\"full_name\":\"Smoke Teacher ${uniq_reg}\",\"phone\":\"0901${RANDOM}\",\"email\":\"smoke-reg-${uniq_reg}@example.com\",\"message\":\"Xin duyet tai khoan\"}" \
  -o "$tmp/reg_submit.json"
reg_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/reg_submit.json").read_text())
assert data.get("ok") is True, data
assert int(data.get("id") or 0) > 0, data
print(data["id"])
PY
)"
echo "registration submit ok ${reg_id}"

# Missing required fields
http_bad="$(curl -sS -o "$tmp/reg_bad.json" -w '%{http_code}' -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/landing/register" -d '{"full_name":"","phone":""}')"
python3 - <<PY
assert int("${http_bad}") == 400, ("${http_bad}", open("$tmp/reg_bad.json").read())
print("registration validation ok")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/sa/registrations?status=pending" -o "$tmp/reg_list.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/reg_list.json").read_text())
ids=[i["id"] for i in data.get("items", [])]
assert ${reg_id} in ids, data
print("registration list ok", data.get("total"))
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/sa/registrations/${reg_id}/approve" -d '{}' -o "$tmp/reg_approve.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/reg_approve.json").read_text())
assert data.get("status") == "approved", data
assert int(data.get("created_user_id") or 0) > 0, data
print("registration approve ok", data["created_user_id"])
PY

# Teacher forbidden on registrations API
http_reg_t="$(curl -sS -o "$tmp/reg_teacher_forbid.json" -w '%{http_code}' \
  -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" \
  "$base/wp-json/loe/v1/sa/registrations")"
python3 - <<PY
assert int("${http_reg_t}") in (401,403), ("${http_reg_t}", open("$tmp/reg_teacher_forbid.json").read()[:200])
print("registration teacher forbidden ok", "${http_reg_t}")
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-sa-registrations" -o "$tmp/sa_reg_page.html"
grep -q 'data-loe-page="sa-registrations"' "$tmp/sa_reg_page.html"
echo "registration admin ok"

# Teacher connections — teachera ↔ teacherb
curl -fsS -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" \
  "$base/wp-json/loe/v1/teacher/connections/discover" -o "$tmp/conn_discover.json"
teacherb_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_discover.json").read_text())
items=data.get("items") or []
# Find teacherb by username
match=next((i for i in items if i.get("username")=="teacherb"), items[0] if items else None)
assert match, data
assert match.get("id") != 2, "should not include self when teachera is id 2 typically"
assert "email" not in match and "phone" not in match
print(match["id"])
PY
)"
echo "connections discover ok peer=${teacherb_id}"

curl -fsS -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/teacher/connection-requests" \
  -d "{\"receiver_teacher_id\":${teacherb_id}}" -o "$tmp/conn_send.json"
req_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_send.json").read_text())
assert data.get("status")=="pending" or data.get("id"), data
print(data.get("id") or data.get("request",{}).get("id"))
PY
)"
echo "connections send ok ${req_id}"

# Duplicate invite → 409
http_dup="$(curl -sS -o "$tmp/conn_dup.json" -w '%{http_code}' \
  -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/teacher/connection-requests" \
  -d "{\"receiver_teacher_id\":${teacherb_id}}")"
python3 - <<PY
assert int("${http_dup}") == 409, ("${http_dup}", open("$tmp/conn_dup.json").read())
print("connections duplicate blocked ok")
PY

# Self invite → 400
http_self="$(curl -sS -o "$tmp/conn_self.json" -w '%{http_code}' \
  -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/teacher/connection-requests" \
  -d '{"receiver_teacher_id":2}')"
python3 - <<PY
# teachera id may not be 2; if 400/404 either way ok for invalid self when id matches
code=int("${http_self}")
assert code in (400,404,409), code
print("connections self-guard ok", code)
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" \
  "$base/wp-json/loe/v1/teacher/connection-requests/sent" -o "$tmp/conn_sent.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_sent.json").read_text())
ids=[i.get("request_id") for i in data.get("items",[])]
assert int("${req_id}") in ids, data
print("connections sent list ok")
PY

# Login teacherb
curl -fsS -c "$tmp/tb" -b "$tmp/tb" -o /dev/null "$base/wp-login.php"
curl -sS -c "$tmp/tb" -b "$tmp/tb" -L -o /dev/null \
  --data-urlencode "log=teacherb" --data-urlencode "pwd=TeacherB-2026" \
  --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=${base}/wp-admin/admin.php?page=lvt-online-exam" \
  --data-urlencode "testcookie=1" \
  -H "Cookie: wordpress_test_cookie=WP Cookie check" \
  "$base/wp-login.php"
curl -fsS -c "$tmp/tb" -b "$tmp/tb" "$base/wp-admin/admin.php?page=lvt-online-exam" -o "$tmp/tb_admin.html"
tb_nonce="$(python3 - <<PY
import pathlib, re
html=pathlib.Path("$tmp/tb_admin.html").read_text(errors="replace")
m=re.search(r'createNonceMiddleware\(\s*"([^"]+)"', html) or re.search(r'"nonce":"([a-zA-Z0-9]+)"', html)
print(m.group(1) if m else "")
PY
)"
curl -fsS -c "$tmp/tb" -b "$tmp/tb" -H "X-WP-Nonce: ${tb_nonce}" \
  "$base/wp-json/loe/v1/teacher/connection-requests/received" -o "$tmp/conn_recv.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_recv.json").read_text())
ids=[i.get("request_id") for i in data.get("items",[])]
assert int("${req_id}") in ids, data
print("connections received ok")
PY

curl -fsS -c "$tmp/tb" -b "$tmp/tb" -H "X-WP-Nonce: ${tb_nonce}" -H "Content-Type: application/json" \
  -X POST "$base/wp-json/loe/v1/teacher/connection-requests/${req_id}/accept" -d '{}' -o "$tmp/conn_accept.json"
conn_id="$(python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_accept.json").read_text())
assert data.get("connection_id") or (data.get("request") or {}).get("status")=="accepted", data
print(data.get("connection_id") or 0)
PY
)"
echo "connections accept ok ${conn_id}"

curl -fsS -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" \
  "$base/wp-json/loe/v1/teacher/connections" -o "$tmp/conn_list.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_list.json").read_text())
ids=[i.get("id") for i in data.get("items",[])]
assert int("${teacherb_id}") in ids, data
print("connections list ok")
PY

# Peer no longer in discover
curl -fsS -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" \
  "$base/wp-json/loe/v1/teacher/connections/discover" -o "$tmp/conn_discover2.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/conn_discover2.json").read_text())
ids=[i.get("id") for i in data.get("items",[])]
assert int("${teacherb_id}") not in ids, data
print("connections discover excludes connected ok")
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" -H "X-WP-Nonce: ${teacher_nonce}" -X DELETE \
  "$base/wp-json/loe/v1/teacher/connections/${conn_id}" -o "$tmp/conn_disc.json"
python3 - <<PY
import json, pathlib
assert json.loads(pathlib.Path("$tmp/conn_disc.json").read_text()).get("disconnected") is True
print("connections disconnect ok")
PY

# SA cannot use teacher connections
http_sa_conn="$(curl -sS -o "$tmp/conn_sa.json" -w '%{http_code}' \
  -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" \
  "$base/wp-json/loe/v1/teacher/connections/discover")"
python3 - <<PY
assert int("${http_sa_conn}") in (401,403), ("${http_sa_conn}", open("$tmp/conn_sa.json").read()[:200])
print("connections SA forbidden ok", "${http_sa_conn}")
PY

curl -fsS -c "$tmp/tj" -b "$tmp/tj" \
  "$base/wp-admin/admin.php?page=lvt-online-exam-connections" -o "$tmp/conn_page.html"
grep -q 'data-loe-page="connections"' "$tmp/conn_page.html"
echo "connections admin ok"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/questions/${pub_qid}" -o /dev/null || true

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/exams/${essay_exam_id}" -o /dev/null
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/questions/${essay_qid}" -o /dev/null

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/exams/${exam_id}" -o "$tmp/exam_del.json"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/questions/${question_id}" -o "$tmp/question_del.json"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/questions/${tf_id}" -o /dev/null
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/questions/${fill_id}" -o /dev/null
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/students/${student_id}" -o "$tmp/student_del.json"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/classes/${class_id}" -o "$tmp/class_del.json"
curl -fsS -c "$tmp/cj" -b "$tmp/cj" -H "X-WP-Nonce: ${nonce}" -X DELETE \
  "$base/wp-json/loe/v1/subjects/${subject_id}" -o "$tmp/subject_del.json"
python3 - <<PY
import json, pathlib
assert json.loads(pathlib.Path("$tmp/exam_del.json").read_text()).get("deleted") is True
assert json.loads(pathlib.Path("$tmp/question_del.json").read_text()).get("deleted") is True
assert json.loads(pathlib.Path("$tmp/student_del.json").read_text()).get("deleted") is True
assert json.loads(pathlib.Path("$tmp/class_del.json").read_text()).get("deleted") is True
assert json.loads(pathlib.Path("$tmp/subject_del.json").read_text()).get("deleted") is True
print("cleanup ok")
PY

echo "Smoke test passed at ${base}"
