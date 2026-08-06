# =============================================================================
# LAGDA-YOLO: LOCAL SCAN PROVIDER — ang "unang tingin" para sa recent scan.
# Bago pa man tumawag sa LARAVEL server (network round-trip), tinitignan muna
# ng YOLO ang LOCAL SQLite cache ng kiosk (lagda.db / pending_entries).
#
# Bakit kailangan:
#   - Kapag ang estudyante ay nag-scan sa GM67 kiosk (nasa Pi mismo), ang
#     scan ay nase-save sa LOCAL queue (pending_entries). Kaya makikita ito
#     kaagad ng YOLO nang WALANG internet — mas mabilis at offline-safe.
#   - Kapag WALANG makitang scan dito, ibabalik ang None at mag-fallback ang
#     YOLO sa SERVER API (GET /api/student/recent-scans). Ito ang sumasagot
#     sa mga scan na galing sa GUARD PANEL (website browser) — source='qr'
#     sa entry_logs. Kaya dalawang pinagmulan ang nasasakop.
#
# Tandaan: ang file na ito ay nag-i-import sa local_db.py ng pi-kiosk (ang
# module na nagmamanage ng lagda.db). Kapag nawawala ang pi-kiosk folder,
# nagfa-fallback na lang ang provider sa server API (walang error).
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

import logging
# Standard logging module for console messages.

import os
# For environment variables (LAGDA_DB) and sys.path setup.

import sys
# Lets us add the sibling pi-kiosk directory to the import path.

from pathlib import Path
# Object-oriented file path handling (Windows `\` vs Linux `/`).

from typing import Optional
# Optional[X] == X | None.

logger = logging.getLogger(__name__)
# Module-level logger.

# Ngayon, ang file directory chain:
#   .../pi-kiosk/LAGDA-YOLO/src/vehicle_pass_detection/local_scan_provider.py
# parents[0]=vehicle_pass_detection, [1]=src, [2]=LAGDA-YOLO, [3]=pi-kiosk
_PI_KIOSK_DIR = Path(__file__).resolve().parents[3]
# Ruta papuntang pi-kiosk/ (na may hawak ng local_db.py at lagda.db).

_LOCAL_DB_AVAILABLE = False
# Flag kung nagtagumpay ang pag-import ng local_db (para iwas crash kapag wala ito).

if str(_PI_KIOSK_DIR) not in sys.path:
    # Idagdag ang pi-kiosk sa import path para ma-import ang local_db module.
    sys.path.insert(0, str(_PI_KIOSK_DIR))

try:
    import local_db  # noqa: E402
    # Ang module na may hawak ng SQLite cache + offline queue.
    _LOCAL_DB_AVAILABLE = True
    # Markahan itong available (para sa fast path).
except ImportError:
    _LOCAL_DB_AVAILABLE = False
    # Walang access sa pi-kiosk (hal. kung naka-standalone ang YOLO folder).
    # Mag-fallback na lang sa LARAVEL server API (walang error).


class LocalScanProvider:
    """Nagbibigay ng 'recent scan' mula sa LOCAL SQLite ng kiosk.

    Ginagamit ng app.py bilang FAST PATH bago ang server API:
      - Kung may kamakailang scan (mula sa GM67), ibalik agad ang impormasyon.
      - Kung wala, ibalik ang None -> mag-fallback ang app.py sa server API.
    """

    def __init__(self, within_seconds: int = 60, db_path: Optional[str] = None) -> None:
        self.within_seconds = within_seconds
        # Gaano katagal ang window (seconds) para tawagin ang isang scan na "recent".
        self.db_path = db_path
        # Optional: ibang lokasyon ng lagda.db (para sa mga automated tests).
        self.available = _LOCAL_DB_AVAILABLE
        # True kung kaya natin i-access ang local database.

        if self.available and self.db_path:
            # Idirekta ang local_db sa alternatibong DB file (kung ibinigay).
            os.environ["LAGDA_DB"] = self.db_path
            # local_db.py reads this env var sa bawat pagbukas ng connection,
            # kaya sapat na ito para i-point sa temp DB para sa pagtest.

    def get_recent_scan(self) -> Optional[dict]:
        """Hanapin ang pinakabagong claimable QR scan sa local DB.

        Returns: dict {"student_id", "full_name", "scanned_at"} o None.
        Ang claim (consumed_at) ay nangyayari dito mismo — para ang isang
        scan ay hindi ma-reuse ng susunod na sasakyan (tulad ng server)."""
        if not self.available:
            # Hindi ma-access ang local DB — wala tayong maibabalik.
            return None

        try:
            scan = local_db.claim_recent_scan(within_seconds=self.within_seconds)
            # Iti-check ang pinakabagong hindi pa consumed na scan sa queue.
            if scan:
                logger.info("Local recent scan found: %s", scan.get("student_id"))
                # Ang estudyante ay nahanap locally (mabilis at offline-first).
            return scan
        except Exception:
            # Huwag ma-crash ng DB error — mag-fallback na lang sa server.
            logger.exception("Local scan lookup failed — falling back to server")
            return None