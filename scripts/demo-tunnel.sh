#!/usr/bin/env bash
# Open a public Cloudflare quick tunnel to the WordPress demo (not localhost).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
URL_FILE="${DEMO_URL_FILE:-/tmp/lvt-wordpress-demo.url}"
LOG_FILE="${DEMO_TUNNEL_LOG:-/tmp/lvt-wordpress-demo-tunnel.log}"
PID_FILE="${DEMO_TUNNEL_PID:-/tmp/lvt-wordpress-demo-tunnel.pid}"
TARGET_URL="${DEMO_TARGET_URL:-http://127.0.0.1:8080}"

if ! command -v cloudflared >/dev/null 2>&1; then
  echo "cloudflared is not installed. Run scripts/cloud-install.sh first." >&2
  exit 1
fi

# Reuse a healthy existing tunnel when possible.
if [[ -f "${PID_FILE}" ]] && [[ -f "${URL_FILE}" ]]; then
  old_pid="$(cat "${PID_FILE}" 2>/dev/null || true)"
  old_url="$(tr -d '[:space:]' < "${URL_FILE}" || true)"
  if [[ -n "${old_pid}" ]] && kill -0 "${old_pid}" 2>/dev/null \
    && [[ -n "${old_url}" ]] \
    && curl -fsS -o /dev/null --max-time 15 "${old_url}/"; then
    echo "${old_url}"
    exit 0
  fi
fi

if [[ -f "${PID_FILE}" ]]; then
  old_pid="$(cat "${PID_FILE}" 2>/dev/null || true)"
  if [[ -n "${old_pid}" ]]; then
    kill "${old_pid}" 2>/dev/null || true
  fi
  rm -f "${PID_FILE}"
fi

: > "${LOG_FILE}"
nohup cloudflared tunnel --no-autoupdate --url "${TARGET_URL}" >"${LOG_FILE}" 2>&1 &
echo $! > "${PID_FILE}"

public_url=""
for _ in $(seq 1 60); do
  public_url="$(grep -Eo 'https://[a-zA-Z0-9.-]+\.trycloudflare\.com' "${LOG_FILE}" | tail -n 1 || true)"
  if [[ -n "${public_url}" ]]; then
    break
  fi
  sleep 1
done

if [[ -z "${public_url}" ]]; then
  echo "Could not obtain a public demo URL. Tunnel log:" >&2
  tail -n 80 "${LOG_FILE}" >&2 || true
  exit 1
fi

printf '%s\n' "${public_url}" > "${URL_FILE}"

# Wait until the public URL serves the WordPress homepage.
tmp_home="$(mktemp)"
ok=0
for _ in $(seq 1 60); do
  if curl -fsS --max-time 20 "${public_url}/" -o "${tmp_home}" \
    && grep -q "LVT Thi trực tuyến" "${tmp_home}"; then
    ok=1
    break
  fi
  sleep 2
done
rm -f "${tmp_home}"
if [[ "${ok}" -ne 1 ]]; then
  echo "Public demo URL did not serve the homepage: ${public_url}" >&2
  exit 1
fi

echo "${public_url}"
