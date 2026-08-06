#!/usr/bin/env python3
"""
LAGDA Kiosk - local SQLite cache
(Ang "mini-notebook" ng Pi — dito naka-imbak ang kopya ng data ng website
para gumana ang kiosk kahit walang internet)

Naka-store dito ang:
  - snapshot ng students/vehicles (para ma-verify offline)
  - ang pending entry queue (mga scan na gagawin habang offline)

Ang sync_worker.py ang nagpapanatiling updated nito kapag online.

Tables:
  students        - cache ng online users (para sa offline verification)
  vehicles        - cache ng online vehicles (lookup sa pamamagitan ng sticker/plate)
  pending_entries - queue ng mga scan na ginawa habang offline (+ consumed_at
                    para sa pag-claim ng LAGDA-YOLO)
  sync_state      - bookkeeping: huling successful pull na timestamp

Ang LAGDA-YOLO ay gumagamit ng claim_recent_scan() dito — para malaman kung
may estudyanteng kakascan lang sa GM67 kiosk (fast, offline-friendly) bago
pa man tumawag sa website API.

Python 3 lang, stdlib lang (walang extra pip packages na kailangan).
"""

import os
import sqlite3
import uuid
from datetime import datetime, timedelta, timezone

# Ang default na lokasyon ng database file: pi-kiosk/lagda.db
# (pwede i-override via LAGDA_DB environment variable — especially para sa
# testing, kung saan gusto natin ng temp na DB file.)
def db_path() -> str:
    """Bumalik ang kasalukuyang database file path.

    Re-solve bawat tawag (hindi naka-store sa import time) para ang mga
    automated tests ay pwede mag-rebind ng kung saan nakalagay ang DB file."""
    return os.environ.get("LAGDA_DB", os.path.join(os.path.dirname(os.path.abspath(__file__)), "lagda.db"))

# Ang "blueprint" ng database — ito ang mga table na gagawin sa unang run.
SCHEMA = """
-- Mga estudyante (kopya mula sa website para offline verification)
CREATE TABLE IF NOT EXISTS students (
    sr_code         TEXT PRIMARY KEY,   -- ang SR code (hal. 23-64458)
    name            TEXT NOT NULL,
    email           TEXT,
    department      TEXT,
    photo           TEXT,               -- URL ng profile photo
    expiration_date TEXT,               -- kailan mag-e-expire ang registration
    is_active       INTEGER DEFAULT 1,  -- 1 = active, 0 = deactivated
    updated_at      TEXT                -- ginagamit para sa incremental sync
);

-- Mga sasakyan (kopya mula sa website)
CREATE TABLE IF NOT EXISTS vehicles (
    id             INTEGER PRIMARY KEY,
    sr_code        TEXT NOT NULL,       -- sino ang may-ari
    vehicle_type   TEXT,                -- Car / Motorcycle
    sticker_number TEXT,                -- hal. S26-001
    plate_number   TEXT,
    model          TEXT,
    color          TEXT,
    status         TEXT,                -- approved / pending / etc.
    valid_until    TEXT,                -- kailan mag-e-expire ang sticker
    updated_at     TEXT
);

-- Mga index para mabilis ang paghahanap
CREATE INDEX IF NOT EXISTS idx_vehicles_sr_code   ON vehicles(sr_code);
CREATE INDEX IF NOT EXISTS idx_vehicles_sticker   ON vehicles(sticker_number);
CREATE INDEX IF NOT EXISTS idx_vehicles_plate     ON vehicles(plate_number);

-- Ang offline queue: mga scan na hindi pa na-upload sa website
CREATE TABLE IF NOT EXISTS pending_entries (
    client_id        TEXT PRIMARY KEY,  -- unique ID na gawa ng Pi (para sa dedupe)
    sr_code          TEXT NOT NULL,
    full_name        TEXT,
    department       TEXT,
    vehicle_type     TEXT,
    sticker_no       TEXT,
    sticker_validity TEXT,
    flag_reason      TEXT,
    scanned_at       TEXT NOT NULL,     -- kung anong oras na-scan
    consumed_at      TEXT               -- kailan na-claim ng YOLO (NULL = available pa)
);

-- Simpleng key-value store para sa sync bookkeeping
CREATE TABLE IF NOT EXISTS sync_state (
    key   TEXT PRIMARY KEY,
    value TEXT
);
"""


def get_conn() -> sqlite3.Connection:
    """Bumukas ng koneksyon sa SQLite database.

    Ang row_factory = sqlite3.Row ay nangangahulugang ang bawat row ay
    maa-access ng COLUMN NAME (hal. row["sr_code"]) — hindi lang ng index.
    Ang WAL at NORMAL ay SQLite settings para mas mabilis at mas ligtas."""
    conn = sqlite3.connect(db_path())
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA journal_mode=WAL")   # Write-Ahead Logging = mas mabilis na pagsusulat
    conn.execute("PRAGMA synchronous=NORMAL") # balance sa pagitan ng bilis at kaligtasan
    return conn


def init_db() -> None:
    """Gawin ang database file at ang mga table kung wala pa."""
    os.makedirs(os.path.dirname(os.path.abspath(db_path())), exist_ok=True)
    with get_conn() as conn:
        conn.executescript(SCHEMA)
        _ensure_pending_entries_columns(conn)


def _ensure_pending_entries_columns(conn: sqlite3.Connection) -> None:
    """Migrasi-safe na pagdagdag ng column sa pending_entries.

    Kailangan ito kung ang table ay gawa na NOON pa — bago pa idinagdag
    ang consumed_at (mas lumang lagda.db file). Sa bagong DB, ang CREATE
    TABLE na mismo ang may column — pero para sa mga lumang DB, kailangan
    ng ALTER TABLE ADD COLUMN. Kaya i-check muna natin kung kulang."""
    cols = {row["name"] for row in conn.execute("PRAGMA table_info(pending_entries)")}
    if "consumed_at" not in cols:
        conn.execute("ALTER TABLE pending_entries ADD COLUMN consumed_at TEXT")


def utcnow() -> str:
    """Kasalukuyang oras sa UTC (ISO format) — ginagamit sa timestamps."""
    return datetime.now(timezone.utc).isoformat()


def new_client_id() -> str:
    """Gumawa ng unique ID para sa bawat offline entry.

    Ito ang ginagamit ng website para malaman na "na-receive ko na 'to,
    huwag nang i-upload ulit" (dedupe)."""
    return f"pi-{uuid.uuid4().hex}"


# ---------- students / vehicles (mga cache functions) ----------

def upsert_student(row: dict) -> None:
    """I-save (o i-update) ang isang estudyante sa cache.

    'upsert' = insert + update: kung may estudyante na, i-update lang;
    kung wala pa, gagawa ng bago. (ON CONFLICT DO UPDATE)"""
    with get_conn() as conn:
        conn.execute(
            """INSERT INTO students
               (sr_code, name, email, department, photo,
                expiration_date, is_active, updated_at)
               VALUES (:sr_code, :name, :email, :department, :photo,
                       :expiration_date, :is_active, :updated_at)
               ON CONFLICT(sr_code) DO UPDATE SET
                 name=excluded.name,
                 email=excluded.email,
                 department=excluded.department,
                 photo=excluded.photo,
                 expiration_date=excluded.expiration_date,
                 is_active=excluded.is_active,
                 updated_at=excluded.updated_at""",
            {
                "sr_code": row["sr_code"],
                "name": row.get("name") or "",
                "email": row.get("email"),
                "department": row.get("department"),
                "photo": row.get("photo"),
                "expiration_date": row.get("expiration_date"),
                "is_active": 1 if row.get("is_active") else 0,
                "updated_at": row.get("updated_at"),
            },
        )


def upsert_vehicle(row: dict) -> None:
    """I-save (o i-update) ang isang sasakyan sa cache (parehong upsert logic)."""
    with get_conn() as conn:
        conn.execute(
            """INSERT INTO vehicles
               (id, sr_code, vehicle_type, sticker_number, plate_number,
                model, color, status, valid_until, updated_at)
               VALUES (:id, :sr_code, :vehicle_type, :sticker_number, :plate_number,
                       :model, :color, :status, :valid_until, :updated_at)
               ON CONFLICT(id) DO UPDATE SET
                 sr_code=excluded.sr_code,
                 vehicle_type=excluded.vehicle_type,
                 sticker_number=excluded.sticker_number,
                 plate_number=excluded.plate_number,
                 model=excluded.model,
                 color=excluded.color,
                 status=excluded.status,
                 valid_until=excluded.valid_until,
                 updated_at=excluded.updated_at""",
            {
                "id": row["id"],
                "sr_code": row.get("sr_code"),
                "vehicle_type": row.get("vehicle_type"),
                "sticker_number": row.get("sticker_number"),
                "plate_number": row.get("plate_number"),
                "model": row.get("model"),
                "color": row.get("color"),
                "status": row.get("status"),
                "valid_until": row.get("valid_until"),
                "updated_at": row.get("updated_at"),
            },
        )


def find_student(sr_code: str):
    """Hanapin ang estudyante gamit ang sr_code. Ibinabalik ang row o None."""
    with get_conn() as conn:
        return conn.execute(
            "SELECT * FROM students WHERE sr_code = ?", (sr_code,)
        ).fetchone()


def find_vehicle_by_sticker(sticker: str):
    """Hanapin ang sasakyan gamit ang sticker number (hal. S26-001)."""
    with get_conn() as conn:
        return conn.execute(
            "SELECT * FROM vehicles WHERE sticker_number = ?", (sticker,)
        ).fetchone()


def find_vehicle_by_plate(plate: str):
    """Hanapin ang sasakyan gamit ang plate number (ginagamit ng YOLO)."""
    with get_conn() as conn:
        return conn.execute(
            "SELECT * FROM vehicles WHERE plate_number = ?", (plate,)
        ).fetchone()


# ---------- pending entries (ang offline queue) ----------

def queue_entry(entry: dict) -> str:
    """I-queue ang isang entry na gagawing offline.

    Binibigyan ito ng unique client_id para kapag na-upload na sa website,
    hindi na ito mauulit (dedupe). Ibinabalik ang client_id."""
    client_id = new_client_id()
    with get_conn() as conn:
        conn.execute(
            """INSERT INTO pending_entries
               (client_id, sr_code, full_name, department, vehicle_type,
                sticker_no, sticker_validity, flag_reason, scanned_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)""",
            (
                client_id,
                entry.get("sr_code", ""),
                entry.get("full_name", ""),
                entry.get("department", ""),
                entry.get("vehicle_type", ""),
                entry.get("sticker_no", ""),
                entry.get("sticker_validity", ""),
                entry.get("flag_reason"),
                entry.get("scanned_at", utcnow()),
            ),
        )
    return client_id


def pending_entries(limit: int = 200):
    """Kunin ang mga pending (hindi pa na-upload) na entries, pinakaluma muna."""
    with get_conn() as conn:
        return conn.execute(
            "SELECT * FROM pending_entries ORDER BY scanned_at LIMIT ?", (limit,)
        ).fetchall()


def remove_pending(client_ids: list) -> None:
    """Tanggalin ang mga entries na na-upload na (gamit ang kanilang client_ids).

    Ito ang "pagbubura sa notebook" pagkatapos mailipat ang data sa website."""
    if not client_ids:
        return
    placeholders = ",".join("?" * len(client_ids))
    with get_conn() as conn:
        conn.execute(
            f"DELETE FROM pending_entries WHERE client_id IN ({placeholders})",
            client_ids,
        )


def pending_count() -> int:
    """Ilang pending entries ang meron (para sa LCD sync display)."""
    with get_conn() as conn:
        return conn.execute("SELECT COUNT(*) AS c FROM pending_entries").fetchone()["c"]


# ---------- recent scan lookup (para sa LAGDA-YOLO) ----------

def _parse_scanned_at(value: str):
    """I-parse ang scanned_at bilang LOCAL naive datetime.

    Ang ilang entries ay naka-save bilang UTC-aware (may +00:00),
    ang iba ay local-naive (walang offset). Para maging magkatugma
    ang pag-compare, i-convert natin lahat sa local time na walang tz."""
    try:
        dt = datetime.fromisoformat(value)
    except ValueError:
        return None
    if dt.tzinfo is not None:
        dt = dt.astimezone().replace(tzinfo=None)
    return dt


def claim_recent_scan(within_seconds: int = 60, sr_code: str | None = None):
    """Hanapin at i-CLAIM ang pinakabagong QR scan mula sa local queue.

    Ito ang LOCAL na katumbas ng server's GET /api/student/recent-scans:
      - kukunin ang pinakabagong entry na HINDI pa consumed (consumed_at IS NULL)
      - na na-scan sa loob ng huling `within_seconds` segundo (default 60)
      - mina-markahan ito agad na CONSUMED — para ang ISANG scan ay magagamit
        lang ng ISANG sasakyan (hindi na ma-reuse ng susunod na kotse)

    Returns: dict {"student_id", "full_name", "scanned_at"} o None kung wala.
    """
    with get_conn() as conn:
        # Kunin ang pinakabagong hindi pa nagagamit na entries (top 10 lang).
        if sr_code:
            rows = conn.execute(
                """SELECT * FROM pending_entries
                   WHERE consumed_at IS NULL AND sr_code = ?
                   ORDER BY scanned_at DESC LIMIT 10""",
                (sr_code,),
            ).fetchall()
        else:
            rows = conn.execute(
                """SELECT * FROM pending_entries
                   WHERE consumed_at IS NULL
                   ORDER BY scanned_at DESC LIMIT 10""",
            ).fetchall()

        now = datetime.now()
        for row in rows:
            scanned = _parse_scanned_at(row["scanned_at"])
            if scanned is None:
                continue  # hindi ma-parse — i-skip
            if (now - scanned).total_seconds() > within_seconds:
                break  # luma na — sunod-sunod ang rows (newest first), kaya stop
            # CLAIM: markahan na ginagamit na para hindi ma-ulit.
            conn.execute(
                "UPDATE pending_entries SET consumed_at = ? WHERE client_id = ?",
                (utcnow(), row["client_id"]),
            )
            return {
                "student_id": row["sr_code"],
                "full_name": row["full_name"],
                "scanned_at": row["scanned_at"],
            }
        return None  # walang recent scan na available


# ---------- sync state (para sa incremental pull) ----------

def get_state(key: str, default: str = "") -> str:
    """Kunin ang naka-save na state (hal. huling successful sync time)."""
    with get_conn() as conn:
        row = conn.execute(
            "SELECT value FROM sync_state WHERE key = ?", (key,)
        ).fetchone()
    return row["value"] if row else default


def set_state(key: str, value: str) -> None:
    """I-save ang state (upsert din — overwrite kung may existing na)."""
    with get_conn() as conn:
        conn.execute(
            """INSERT INTO sync_state (key, value) VALUES (?, ?)
               ON CONFLICT(key) DO UPDATE SET value=excluded.value""",
            (key, value),
        )
