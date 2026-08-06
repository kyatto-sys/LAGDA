#!/usr/bin/env bash
# =============================================================================
# LAGDA kiosk — stop all background services started with `bash run.sh -b`.
#
# PARA SAAN ITO: ang run.sh -b ay nagpatakbo ng mga service sa background
# at nag-save ng kanilang PID sa logs/<service>.pid. Ang script na ito
# ang magpapatay sa lahat ng service na iyon gamit ang mga naka-save na PID.
# =============================================================================
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$ROOT"

for pidfile in logs/*.pid; do
  [[ -f "$pidfile" ]] || continue
  name="$(basename "$pidfile" .pid)"
  pid="$(cat "$pidfile")"
  if kill -0 "$pid" 2>/dev/null; then
    kill "$pid" && echo "[stop] stopped $name (pid $pid)"
  else
    echo "[stop] $name not running (pid $pid stale)"
  fi
  rm -f "$pidfile"
done

echo "[stop] done."
