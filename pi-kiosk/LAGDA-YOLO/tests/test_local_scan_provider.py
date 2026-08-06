# Unit tests for the local recent-scan claim logic (pi-kiosk/local_db.py).
# Ang mga test na ito ay gumagamit ng TEMP database (via LAGDA_DB env) —
# hindi kailanman mahahawakan ang totoong lagda.db ng kiosk.
import os
import sys
import time
from datetime import datetime, timedelta

import pytest

# Ituro ang pi-kiosk folder (kung nasaan ang local_db.py).
PI_KIOSK = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "..", ".."))
sys.path.insert(0, PI_KIOSK)

import local_db  # noqa: E402


@pytest.fixture()
def tmp_db(tmp_path, monkeypatch):
    """Gumawa ng isolated na temp DB para sa bawat test.

    Ang LAGDA_DB env var ay nire-rebind — kaya ang bawat test ay may
    sariling SQLite file at hindi makaka-affect sa ibang test."""
    db_file = tmp_path / "lagda_test.db"
    monkeypatch.setenv("LAGDA_DB", str(db_file))
    local_db.init_db()
    yield db_file


def _queue(tmp_db, sr_code, full_name="Test Student", minutes_ago=0):
    """Insert ng test scan sa pending_entries (recent ang default)."""
    scanned_at = datetime.now().isoformat()
    if minutes_ago:
        scanned_at = (datetime.now() - timedelta(minutes=minutes_ago)).isoformat()
    return local_db.queue_entry({
        "sr_code": sr_code,
        "full_name": full_name,
        "department": "CICS",
        "vehicle_type": "Car",
        "sticker_no": "S26-001",
        "scanned_at": scanned_at,
    })


def test_claim_returns_most_recent_scan(tmp_db):
    _queue(tmp_db, "23-00001", full_name="Juan")
    time.sleep(0.05)
    _queue(tmp_db, "23-00002", full_name="Maria")

    scan = local_db.claim_recent_scan()
    assert scan is not None
    assert scan["student_id"] == "23-00002"
    assert scan["full_name"] == "Maria"


def test_claim_consumes_scan_so_it_cannot_be_reused(tmp_db):
    _queue(tmp_db, "23-00001")
    assert local_db.claim_recent_scan() is not None
    # Pangalawang tawag — dapat WALA nang magagamit (na-consume na).
    assert local_db.claim_recent_scan() is None


def test_claim_ignores_scans_older_than_window(tmp_db):
    _queue(tmp_db, "23-00001", minutes_ago=5)
    assert local_db.claim_recent_scan(within_seconds=60) is None


def test_claim_filters_by_sr_code(tmp_db):
    _queue(tmp_db, "23-00001")
    _queue(tmp_db, "23-00002")
    # I-claim ang pangalawang code lang — dapat ma-skip ang una.
    scan = local_db.claim_recent_scan(sr_code="23-00002")
    assert scan is not None and scan["student_id"] == "23-00002"
    # Ang unang code ay nandiyan pa (hindi na-consume ng claim na ito).
    assert local_db.claim_recent_scan(sr_code="23-00001") is not None


def test_migration_adds_consumed_at_to_old_db(tmp_db):
    # Simulate isang lumang DB: burahin ang consumed_at column manually.
    conn = local_db.get_conn()
    conn.execute("ALTER TABLE pending_entries DROP COLUMN consumed_at")
    conn.commit()
    conn.close()

    # Dapat maibalik ito ng init_db (migration-safe).
    local_db.init_db()
    conn = local_db.get_conn()
    cols = [r["name"] for r in conn.execute("PRAGMA table_info(pending_entries)")]
    conn.close()
    assert "consumed_at" in cols
