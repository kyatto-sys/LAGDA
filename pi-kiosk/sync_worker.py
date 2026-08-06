#!/usr/bin/env python3
"""
LAGDA Kiosk - background sync worker
(Ang "messenger" ng kiosk — siya ang naglilipat ng data papunta at pauwi ng website)

Tumatakbo sa timer (default: tuwing 30 segundo). Kapag na-reach ang website:
  1. PUSH: i-upload ang lahat ng pending_entries sa POST /api/sync/entries.
  2. PULL: i-download ang mga students/vehicles na nagbago mula noong huling
     sync (GET /api/sync/students?since=...) at i-save sa local cache.

Offline-safety: kung patay ang internet, maghihintay lang ng susunod na tick.
Walang nawawalang data: ang pending entries ay naka-queue hanggang ma-upload.

Run:  python sync_worker.py          (loop hanggang Ctrl+C)
Para sa systemd integration, tingnan ang pi-kiosk/README.md.
"""

import json
import os
import sys
import time

# Siguraduhing ma-import ang mga module sa kapatid na folder (pi-kiosk/)
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)

import local_db          # ang SQLite cache (kung saan nakalagay ang queue)
from client import ApiClient   # ang pang-tawag sa website API

PULL_BATCH = 500    # ilang records ang i-download per request (max)
PUSH_BATCH = 200    # ilang entries ang i-upload per request (max)
CHECK_INTERVAL = 30 # segundong pagitan ng bawat sync attempt


def push_pending(client: ApiClient) -> int:
    """I-upload ang mga queued offline entries sa website.

    Returns: kung ilang entries ang tinanggap (at tinanggal sa queue)."""
    rows = local_db.pending_entries(limit=PUSH_BATCH)  # kunin ang queue (luma muna)
    if not rows:
        return 0  # walang pending — walang gagawin

    # I-format ang entries bilang dictionary (kailangan ito ng JSON format ng API).
    entries = [
        {
            "client_id": r["client_id"],          # unique ID na ginawa sa Pi (para sa dedupe)
            "sr_code": r["sr_code"],              # sino ang pumasok
            "full_name": r["full_name"] or "",
            "department": r["department"] or "",
            "vehicle_type": r["vehicle_type"] or "",
            "sticker_no": r["sticker_no"] or "",
            "sticker_validity": r["sticker_validity"] or "",
            "flag_reason": r["flag_reason"],      # may flag ba (hal. multiple entries)
            "scanned_at": r["scanned_at"],        # kailan na-scan
        }
        for r in rows
    ]

    # Ipadala sa website: POST /api/sync/entries
    resp = client.upload_entries(entries)

    # Ang website ay magbabalik ng listahan ng mga TINANGGAP na client_ids.
    accepted = resp.get("accepted", [])
    if accepted:
        # Tinanggap na lahat — burahin sa queue (hindi na mauulit).
        local_db.remove_pending(accepted)
    return len(accepted)


def pull_students(client: ApiClient) -> int:
    """I-download ang mga bagong/bagong-updated na students+vehicles.

    Returns: kung ilang records ang na-save sa cache.

    Trick: ang `since` timestamp ay ang huling sync time na naka-save sa
    SQLite. Kaya sa tuwing mag-sync, ang mga records lang na NAGBAGO simula
    noong huling pull ang dumarating — mas mabilis kaysa i-download lahat."""
    since = local_db.get_state("last_sync_at")   # watermark ng huling sync
    resp = client.sync_students(since)           # GET /api/sync/students?since=...
    if resp.get("status") != "ok":
        return 0  # may mali — huwag basta-basta i-save

    count = 0
    for s in resp.get("students", []):
        local_db.upsert_student(s)   # i-save (o i-update) ang estudyante
        count += 1
    for v in resp.get("vehicles", []):
        local_db.upsert_vehicle(v)   # i-save (o i-update) ang sasakyan
        count += 1

    # I-save ang server time bilang BAGONG watermark — para sa susunod na pull.
    server_time = resp.get("server_time")
    if server_time:
        local_db.set_state("last_sync_at", server_time)
    return count


def run_once(client: ApiClient, verbose: bool = True) -> None:
    """Isang buong sync cycle: check health -> push -> pull."""
    # Una, i-check kung na-reach ang website (health check).
    try:
        if not client.health():
            return  # hindi online — wag nang ituloy
    except Exception:
        return  # offline; maghintay na lang ng susunod na tick

    # Online — i-push ang mga pending entries, tapos i-pull ang mga updates.
    pushed = push_pending(client)
    pulled = pull_students(client)
    if verbose and (pushed or pulled):
        print(f"[sync] pushed={pushed} pulled={pulled} pending={local_db.pending_count()}")


def main():
    """Tumatakbo forever (loop): sync -> hintay -> sync -> hintay..."""
    client = ApiClient()
    # Pwede i-override ang interval via environment variable (para sa testing).
    interval = float(os.environ.get("LAGDA_SYNC_INTERVAL", CHECK_INTERVAL))
    print(f"LAGDA sync worker started (every {interval}s).")
    while True:
        run_once(client)
        time.sleep(interval)  # magpahinga bago ang susunod na attempt


if __name__ == "__main__":
    main()
