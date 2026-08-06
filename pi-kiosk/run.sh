#!/usr/bin/env bash
# =============================================================================
# LAGDA kiosk launcher — starts everything with one command.
#
#   YOLO gate detection   (LAGDA-YOLO, uses its own venv)
#   GM67 QR scanner       (scanner.py)
#   Sync worker           (sync_worker.py)
#   Connectivity manager  (connectivity.py)
#
# Usage:
#   bash run.sh        start all services (foreground; Ctrl+C stops all)
#   bash run.sh -b     start all services in the background (detached)
#   bash stop.sh       stop everything started in background mode
#
# Logs go to ./logs/<service>.log
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"
mkdir -p logs

DETACH=0
if [[ "${1:-}" == "-b" ]]; then
  DETACH=1
fi

# --- service registry -------------------------------------------------------
# name|command (run with cwd = ROOT)
declare -a SERVICES=()

add_service() {
  SERVICES+=("$1|$2")
}

YOLO_PY="${LAGDA_YOLO_PY:-}"
if [[ -z "$YOLO_PY" ]]; then
  if [[ -x "$ROOT/LAGDA-YOLO/venv/bin/python" ]]; then
    YOLO_PY="$ROOT/LAGDA-YOLO/venv/bin/python"
  else
    YOLO_PY="python3"
  fi
fi

# YOLO must run from its own directory so `src.vehicle_pass_detection.app`
# and config.yaml resolve.
add_service "yolo" "cd '$ROOT/LAGDA-YOLO' && PYTHONPATH=. exec '$YOLO_PY' -m src.vehicle_pass_detection.app"
add_service "scanner" "export DISPLAY=\${DISPLAY:-:0}; exec python3 '$ROOT/scanner.py'"
add_service "sync" "exec python3 '$ROOT/sync_worker.py'"
add_service "connectivity" "exec python3 '$ROOT/connectivity.py'"

start_one() {
  local name="$1" cmd="$2"
  local log="$ROOT/logs/$name.log"
  echo "[launcher] starting $name ..."
  # shellcheck disable=SC2086
  ( eval "$cmd" ) >>"$log" 2>&1 &
  echo $! > "$ROOT/logs/$name.pid"
  echo "[launcher] $name up (pid $!, log logs/$name.log)"
}

stop_all() {
  echo "[launcher] stopping services..."
  local pid
  for name in "${SERVICES[@]%%|*}"; do
    if [[ -f "$ROOT/logs/$name.pid" ]]; then
      pid="$(cat "$ROOT/logs/$name.pid")"
      kill "$pid" 2>/dev/null || true
      rm -f "$ROOT/logs/$name.pid"
      echo "[launcher] stopped $name (pid $pid)"
    fi
  done
}

if [[ "$DETACH" == "1" ]]; then
  # Background mode: this script returns; services keep running.
  for entry in "${SERVICES[@]}"; do
    start_one "${entry%%|*}" "${entry#*|}"
  done
  echo "[launcher] all services started in background. Stop with: bash stop.sh"
  exit 0
fi

# Foreground mode: Ctrl+C stops everything.
trap 'stop_all; exit 0' INT TERM

for entry in "${SERVICES[@]}"; do
  start_one "${entry%%|*}" "${entry#*|}"
done

echo "[launcher] kiosk running. Ctrl+C to stop all."
# Wait for any child to exit so the trap works.
while true; do sleep 1; done
