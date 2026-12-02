#!/usr/bin/env bash
# Foundation smoke: homepage + REST health + authenticated /me.
set -euo pipefail

base="${1:-http://127.0.0.1:8080}"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

curl -fsSL "$base/" -o "$tmp/home.html"
grep -q "LVT Thi trực tuyến" "$tmp/home.html"

curl -fsSL "$base/wp-json/loe/v1/health" -o "$tmp/health.json"
python3 - <<PY
import json, pathlib
data=json.loads(pathlib.Path("$tmp/health.json").read_text())
assert data.get("ok") is True, data
assert data.get("tables_total") == 16, data
assert data.get("tables_ok") == 16, data
assert data.get("plugin") == "lvt-online-exam", data
print("health ok", data["db_version"])
PY

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -o /dev/null "$base/wp-login.php"
curl -sS -c "$tmp/cj" -b "$tmp/cj" -L -o /dev/null \
  --data-urlencode "log=demo" \
  --data-urlencode "pwd=demo-lvt-2026" \
  --data-urlencode "wp-submit=Log In" \
  --data-urlencode "redirect_to=${base}/wp-admin/admin.php?page=lvt-online-exam" \
  --data-urlencode "testcookie=1" \
  -H "Cookie: wordpress_test_cookie=WP Cookie check" \
  "$base/wp-login.php"

curl -fsS -c "$tmp/cj" -b "$tmp/cj" -o "$tmp/page.html" \
  "$base/wp-admin/admin.php?page=lvt-online-exam"
grep -q "Foundation" "$tmp/page.html"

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

echo "Smoke test passed at ${base}"
