#!/usr/bin/env bash
# Start WordPress and activate the LVT Online Exam foundation plugin.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "${ROOT}"
# shellcheck source=docker-daemon.sh
source "${ROOT}/scripts/docker-daemon.sh"

ensure_docker_daemon
sudo docker compose up -d

echo "Waiting for WordPress files..."
ready=0
for _ in $(seq 1 60); do
  if sudo docker compose exec -T wordpress test -f /var/www/html/wp-config.php; then
    ready=1
    break
  fi
  sleep 2
done
if [[ "${ready}" -ne 1 ]]; then
  echo "WordPress did not create wp-config.php" >&2
  sudo docker compose logs --tail 100 wordpress db >&2 || true
  exit 1
fi

wp() {
  sudo docker compose --profile cli run --rm wpcli "$@"
}

echo "Waiting for the database..."
db_ready=0
for _ in $(seq 1 30); do
  if wp db query "SELECT 1" >/dev/null 2>&1; then
    db_ready=1
    break
  fi
  sleep 2
done
if [[ "${db_ready}" -ne 1 ]]; then
  echo "Database did not accept queries" >&2
  sudo docker compose logs --tail 100 db >&2 || true
  exit 1
fi

if ! wp core is-installed >/dev/null 2>&1; then
  wp core install \
    --url="http://127.0.0.1:8080" \
    --title="LVT Thi trực tuyến" \
    --admin_user="demo" \
    --admin_password="demo-lvt-2026" \
    --admin_email="demo@example.com" \
    --skip-email
fi

wp theme activate twentytwentyfive

# Retire demo plugin if it still exists in the volume.
if wp plugin is-installed lvt-exam >/dev/null 2>&1; then
  wp plugin deactivate lvt-exam || true
  wp plugin delete lvt-exam || true
fi
sudo docker compose exec -T wordpress sh -c 'rm -rf /var/www/html/wp-content/plugins/lvt-exam' || true

wp plugin activate lvt-online-exam
wp user update demo --display_name="Demo LVT" >/dev/null || true
wp user meta update 1 first_name Demo >/dev/null || true
wp user meta update 1 last_name LVT >/dev/null || true

wp rewrite structure '/%postname%/' --hard
wp eval-file /seed.php
wp option update timezone_string Asia/Ho_Chi_Minh >/dev/null
wp language core install vi || true
wp site switch-language vi || true

tmp_home="$(mktemp)"
trap 'rm -f "${tmp_home}"' EXIT
for _ in $(seq 1 30); do
  if curl -fsS http://127.0.0.1:8080/ -o "${tmp_home}" \
    && grep -q "LVT Thi trực tuyến" "${tmp_home}"; then
    break
  fi
  sleep 2
done
if ! grep -q "LVT Thi trực tuyến" "${tmp_home}" 2>/dev/null; then
  echo "Homepage did not contain the site title" >&2
  exit 1
fi

health="$(mktemp)"
if ! curl -fsS "http://127.0.0.1:8080/wp-json/loe/v1/health" -o "${health}" \
  || ! grep -q '"ok":true' "${health}"; then
  echo "Foundation health endpoint failed" >&2
  cat "${health}" >&2 || true
  exit 1
fi
rm -f "${health}"

demo_url="$(bash "${ROOT}/scripts/demo-tunnel.sh")"
echo "WordPress + LVT Online Exam foundation ready at ${demo_url}/"
echo "Local agent URL: http://127.0.0.1:8080/"
echo "REST health: http://127.0.0.1:8080/wp-json/loe/v1/health"
