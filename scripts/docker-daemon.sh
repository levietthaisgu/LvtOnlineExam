#!/usr/bin/env bash
# Start and stop dockerd with the nested-container settings this VM needs.
# Sourced by scripts/cloud-install.sh and scripts/cloud-start.sh.

ensure_docker_daemon() {
  sudo mkdir -p /etc/docker /var/log /var/run
  local desired
  desired="$(mktemp)"
  cat >"$desired" <<'EOF'
{
  "storage-driver": "fuse-overlayfs"
}
EOF
  if ! sudo cmp -s "$desired" /etc/docker/daemon.json 2>/dev/null; then
    sudo cp "$desired" /etc/docker/daemon.json
    sudo chmod 644 /etc/docker/daemon.json
    if sudo docker info >/dev/null 2>&1; then
      stop_docker_daemon
    fi
  fi
  rm -f "$desired"

  if command -v update-alternatives >/dev/null 2>&1; then
    sudo update-alternatives --set iptables /usr/sbin/iptables-legacy >/dev/null 2>&1 || true
    sudo update-alternatives --set ip6tables /usr/sbin/ip6tables-legacy >/dev/null 2>&1 || true
  fi

  if sudo docker info >/dev/null 2>&1; then
    return 0
  fi

  # A previous dockerd may still be exiting and holding the pid file.
  if [[ -f /var/run/docker.pid ]]; then
    local stale
    stale="$(sudo cat /var/run/docker.pid)"
    if [[ -n "${stale}" ]] && ps -p "${stale}" >/dev/null 2>&1; then
      stop_docker_daemon
    else
      sudo rm -f /var/run/docker.pid
    fi
  fi

  sudo sh -c 'nohup dockerd >/var/log/dockerd.log 2>&1 &'
  local _
  for _ in $(seq 1 60); do
    if sudo docker info >/dev/null 2>&1; then
      return 0
    fi
    sleep 1
  done
  echo "dockerd failed to start. Last log lines:" >&2
  sudo tail -n 80 /var/log/dockerd.log >&2 || true
  return 1
}

stop_docker_daemon() {
  if sudo docker info >/dev/null 2>&1; then
    local ids
    ids="$(sudo docker ps -q)"
    if [[ -n "${ids}" ]]; then
      # shellcheck disable=SC2086
      sudo docker stop ${ids}
    fi
  fi

  local pid=""
  if [[ -f /var/run/docker.pid ]]; then
    pid="$(sudo cat /var/run/docker.pid)"
  fi
  if [[ -z "${pid}" ]]; then
    pid="$(ps -C dockerd -o pid= | awk 'NR==1 { print $1 }')"
  fi
  if [[ -n "${pid}" ]]; then
    sudo kill "${pid}" 2>/dev/null || true
  fi

  local _
  for _ in $(seq 1 40); do
    local alive=0
    if [[ -n "${pid}" ]] && ps -p "${pid}" >/dev/null 2>&1; then
      alive=1
    fi
    if [[ "${alive}" -eq 0 ]] && ! sudo docker info >/dev/null 2>&1; then
      sudo rm -f /var/run/docker.pid /var/run/docker.sock
      return 0
    fi
    sleep 1
  done
  echo "dockerd is still running" >&2
  return 1
}
