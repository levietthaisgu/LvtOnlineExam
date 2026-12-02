#!/usr/bin/env bash
# Idempotent install: Docker engine plus the images the demo starts from.
# Does not leave dockerd running. scripts/cloud-start.sh starts the site.
set -euo pipefail
export DEBIAN_FRONTEND=noninteractive

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
# shellcheck source=docker-daemon.sh
source "${ROOT}/docker-daemon.sh"

sudo apt-get update
sudo apt-get install -y \
  -o Dpkg::Options::=--force-confdef \
  -o Dpkg::Options::=--force-confold \
  docker.io \
  docker-compose-v2 \
  fuse-overlayfs \
  fuse3 \
  iptables \
  ca-certificates \
  curl

if ! command -v cloudflared >/dev/null 2>&1; then
  curl -fsSL -o /tmp/cloudflared \
    https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64
  sudo install -m 755 /tmp/cloudflared /usr/local/bin/cloudflared
fi

ensure_docker_daemon

images=(
  mariadb:11.4.14
  wordpress:7.1.5-php8.3-apache
  wordpress:cli-2.12.0-php8.3
)
for image in "${images[@]}"; do
  sudo docker pull "${image}"
done

stop_docker_daemon
echo "Docker images are ready."

