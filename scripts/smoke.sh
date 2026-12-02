#!/usr/bin/env bash
# Exercise the public demo: homepage, one exam post, and a scored submission.
set -euo pipefail

base="${1:-http://127.0.0.1:8080}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

curl -fsSL "$base/" -o "$tmp/home.html"
grep -q "LVT Thi trực tuyến" "$tmp/home.html"
grep -q "Toán lớp 12" "$tmp/home.html"
grep -q "Tiếng Anh B1" "$tmp/home.html"
grep -q "Lịch sử Việt Nam" "$tmp/home.html"
# Default theme chrome is still present.
grep -Eqi "wp-content/themes/twentytwentyfive|wp-block-" "$tmp/home.html"

curl -fsSL "$base/toan-lop-12/" -o "$tmp/exam.html"
nonce="$(python3 -c 'import re,pathlib; html=pathlib.Path("'"$tmp"'/exam.html").read_text(); m=re.search(r"name=\"lvt_quiz_nonce\" value=\"([^\"]+)\"", html); print(m.group(1) if m else "")')"
if [[ -z "${nonce}" ]]; then
  echo "Quiz nonce was not on the exam post" >&2
  exit 1
fi

curl -fsSL "$base/toan-lop-12/" \
  --data-urlencode "lvt_quiz_nonce=${nonce}" \
  --data-urlencode "q[0]=1" \
  --data-urlencode "q[1]=1" \
  --data-urlencode "q[2]=2" \
  -o "$tmp/result.html"
grep -q "3/3" "$tmp/result.html"
echo "Smoke test passed at ${base}"
