#!/usr/bin/env bash
# Exercise the public demo: homepage, one exam, and a scored submission.
set -euo pipefail

base="${1:-http://127.0.0.1:8080}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

home="$(curl -fsSL "$base/")"
printf '%s' "$home" | grep -q "LVT Thi trực tuyến"
printf '%s' "$home" | grep -q "Toán lớp 12"
printf '%s' "$home" | grep -q "Tiếng Anh B1"
printf '%s' "$home" | grep -q "Lịch sử Việt Nam"

exam="$(curl -fsSL "$base/de-thi/toan-lop-12/")"
nonce="$(printf '%s' "$exam" | python3 -c 'import re,sys; html=sys.stdin.read(); m=re.search(r"name=\"lvt_quiz_nonce\" value=\"([^\"]+)\"", html); print(m.group(1) if m else "")')"
if [[ -z "${nonce}" ]]; then
  echo "Quiz nonce was not on the exam page" >&2
  exit 1
fi

result="$(curl -fsSL "$base/de-thi/toan-lop-12/" \
  --data-urlencode "lvt_quiz_nonce=${nonce}" \
  --data-urlencode "q[0]=1" \
  --data-urlencode "q[1]=1" \
  --data-urlencode "q[2]=2")"
printf '%s' "$result" | grep -q "3/3"
echo "Smoke test passed at ${base}"
