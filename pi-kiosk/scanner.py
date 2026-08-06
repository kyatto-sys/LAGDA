#!/usr/bin/env python3
"""
LAGDA Kiosk - QR scanner entry point (eto ang MAIN na program ng kiosk)

Flow (offline-first):
  1. Ang GM67 barcode reader (QR scanner) ay kumokonekta sa Pi via USB.
     Ang gm67_driver.py ang nagbabasa at tumatawag sa on_scan() bawat scan.
  2. Sinusubukan munang i-decrypt ang QR locally (qr_verify.decrypt) —
     gamit ang sariling kopya ng susi (LAGDA_APP_KEY), WALANG internet.
  3. Hahanapin ang student + sasakyan sa local SQLite cache (local_db).
  4. Kung nahanap at valid -> ipakita sa LCD (lcd.py) at i-queue ang entry.
  5. Kung hindi nahanap offline O walang key -> mag-fallback sa website API
     (/api/verify-qr via client.py).

Run:  python scanner.py          (normal kiosk mode)
"""

import os
import sys
import threading
from datetime import datetime

# Eto ang folder ng file na ito (pi-kiosk/) para ma-import ang mga kapatid na module
HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)

import local_db      # SQLite cache + offline queue (ang "mini-notebook" ng Pi)
import qr_verify     # offline QR decryption (ang "lock breaker")
import coding_day    # mirror ng Laravel CodingDay.php (para sa LCD)
from client import ApiClient   # HTTP client papuntang website API
from lcd import LcdDisplay     # 7" DSI display (tkinter)


def photo_file(student: dict, sticker: str = "") -> str:
    """I-download ang profile photo ng estudyante ONCE papuntang photos/ folder
    at ibalik ang local path (o None kung wala).

    Pag may internet: nagsi-save ng kopya dito sa Pi.
    Pag offline na: re-reuse lang ang naka-save na file — hindi na kailangan ng internet."""
    url = (student or {}).get("photo")          # hal. "http://site.com/storage/photos/xx.jpg"
    if not url:
        return None
    sr = (student or {}).get("sr_code") or "unknown"   # gagamitin bilang pangalan ng file
    cache_dir = os.path.join(HERE, "photos")           # pi-kiosk/photos/
    path = os.path.join(cache_dir, f"{sr}.jpg")        # hal. photos/23-64458.jpg

    # May naka-save nang kopya? Reuse na lang (mabilis, offline-friendly).
    if os.path.exists(path) and os.path.getsize(path) > 0:
        return path

    # Wala pa — i-download mula sa website. 5s lang ang max na hintay (timeout).
    try:
        import requests
        resp = requests.get(url, timeout=5)
        if resp.status_code == 200 and resp.content:
            os.makedirs(cache_dir, exist_ok=True)
            with open(path, "wb") as fh:
                fh.write(resp.content)
            return path
    except Exception:
        pass  # offline o patay ang server — walang photo, OK lang, magpakita na lang ng text
    return None


class ScanHandler:
    """Ang utak ng kiosk. Tumutugon sa bawat scan ng QR code."""

    def __init__(self, lcd: LcdDisplay, client: ApiClient):
        self.lcd = lcd        # display para ipakita kung sino ang pumasok
        self.client = client  # pang-tawag sa website (ginagamit lang pag kailangan)
        self.lock = threading.Lock()  # proteksyon kung dalawa ang sabay na scan

    def on_scan(self, raw: str) -> None:
        """Tumatawag dito ang GM67 driver bawat scan. Ang `raw` ay ang
        naka-ENCRYPT na QR payload (hindi pa nababasa)."""
        raw = raw.strip()
        if not raw:
            return  # walang laman — ignore

        local_db.init_db()  # siguraduhin lang na may SQLite database

        # STEP 1: Subukan muna ang LOCAL (offline) verification — mabilis, walang internet.
        student = self._verify_local(raw)
        if student is None:
            # STEP 2: Fallback — tumawag sa website kung hindi na-verify offline.
            student = self._verify_online(raw)

        if student is None:
            # Hindi kilala / invalid — ipakita ang DENIED sa LCD.
            self.lcd.show_error("Invalid QR code")
            return

        # Narecord ang scan — i-download ang photo (kung meron) at ipakita sa LCD.
        student["photo_path"] = photo_file(student.get("student"))
        self.lcd.show_student(student)

        # Guest entries ay na-re-record na ng website mismo (sa apiLookup).
        # Kaya DITO SA PI, students lang ang ilalagay sa offline queue.
        if not student.get("guest"):
            self._queue_entry(student, raw)

    def _verify_local(self, raw: str):
        """LOCAL verification — dito gumagana ang kiosk kahit WALANG internet.

        Hakbang: i-decrypt ang QR -> hanapin sa SQLite -> i-check validity."""
        plain = qr_verify.decrypt(raw)   # buksan ang lockbox gamit ang LAGDA_APP_KEY
        if not plain:
            return None  # walang key o hindi ma-decrypt — hindi natin kaya offline

        # Guest QR format: "guest|SLOT_CODE"
        if plain.startswith("guest|"):
            return self._guest_student(plain.split("|", 1)[1])

        # Student QR format: "sr_code|sticker_number" (hal. "23-64458|S26-001")
        parts = plain.split("|")
        if len(parts) != 2:
            return None  # maling format
        sr_code, sticker = parts[0], parts[1]

        # Hanapin ang estudyante at ang sasakyan sa local cache.
        student = local_db.find_student(sr_code)
        vehicle = local_db.find_vehicle_by_sticker(sticker)
        # Siguraduhin na ang sasakyan ay pagmamay-ari nga ng estudyanteng yan.
        if not student or not vehicle or vehicle["sr_code"] != sr_code:
            return None

        # MIRROR ang checks ng website: dapat ACTIVE ang account...
        if not student["is_active"]:
            return None
        # ...hindi pa expired ang registration...
        if student["expiration_date"] and student["expiration_date"] < datetime.now().date().isoformat():
            return None
        # ...at hindi pa expired ang sticker ng sasakyan.
        if vehicle["valid_until"] and vehicle["valid_until"] < datetime.now().date().isoformat():
            return None

        # Valid! Ibalik ang info + ang coding day (kinakalkula locally para sa LCD).
        return {
            "student": dict(student),
            "vehicle": dict(vehicle),
            "coding_day": coding_day.for_sticker(vehicle["sticker_number"]),
        }

    def _guest_student(self, slot_code: str):
        """Guest slots ay nasa WEBSITE lang — hindi naka-cache sa Pi.
        Kaya offline, hindi natin alam ang pangalan ng bisita.
        Ang online fallback ang bahalang mag-approve ng guest."""
        return None

    def _verify_online(self, raw: str):
        """ONLINE verification — fallback kapag hindi kaya offline.

        Ipadala ang encrypted QR sa website: POST /api/verify-qr
        Sisiperin ng website, at magbabalik ng GRANTED / DENIED."""
        if not self.client:
            return None
        try:
            data = self.client.verify_qr(raw)
        except Exception:
            return None  # patay ang server o offline — huwag i-crash ang kiosk

        if data.get("status") != "GRANTED":
            return None  # DENIED — hindi papasok

        # Guest: ang website na mismo ang nag-record ng guest entry.
        # Dito sa Pi, ipapakita lang natin ang pangalan sa LCD.
        if data.get("type") == "guest":
            return {
                "guest": True,
                "student": {
                    "name": data.get("full_name", "Guest"),
                    "department": "Guest",
                },
            }

        # Student: kunin ang buong info mula sa website response.
        sticker = data.get("sticker_number", "")
        return {
            "student": {
                "sr_code": data.get("sr_code", ""),
                "name": f"{data.get('first_name_mi', '')} {data.get('last_name', '')}".strip(),
                "department": "",
                "photo": data.get("photo"),
                "expiration_date": None,
                "is_active": True,
            },
            "vehicle": {
                "sticker_number": sticker,
                "vehicle_type": "N/A",
            },
            # Ginagamit ng website ang coding_day na binigay nito; kung wala,
            # i-compute na lang dito sa Pi (pareho naman ang logic).
            "coding_day": data.get("coding_day") or coding_day.for_sticker(sticker),
        }

    def _queue_entry(self, info, raw) -> None:
        """I-save ang entry sa LOCAL SQLite queue — ito ang pino-push ng
        sync_worker papuntang website kapag online na ulit."""
        student = info.get("student", {}) or {}
        vehicle = info.get("vehicle", {}) or {}
        local_db.queue_entry({
            "sr_code": student.get("sr_code", ""),
            "full_name": student.get("name", ""),
            "department": student.get("department", ""),
            "vehicle_type": vehicle.get("vehicle_type", ""),
            "sticker_no": vehicle.get("sticker_number", ""),
            "scanned_at": datetime.now().isoformat(),  # oras na ito na-scan
        })


def main():
    """Entry point: set up lahat at maghintay ng mga scan."""
    local_db.init_db()               # buksan ang SQLite database
    lcd = LcdDisplay(auto_black=True)  # buksan ang 7" display (idle screen)
    client = ApiClient()             # handa na ang client papuntang website
    handler = ScanHandler(lcd, client)
    print("LAGDA scanner ready. Scanning via GM67 driver...")
    lcd.show_idle()  # ipakita ang "Please scan your QR code"

    try:
        # Normal mode: gamitin ang GM67 reader driver.
        from gm67_driver import run_reader
        run_reader(handler.on_scan)
    except ImportError:
        # Dev/test mode: walang GM67 (Windows laptop) — magbasa na lang ng
        # text mula sa keyboard/stdin para ma-test ang flow.
        print("GM67 driver not available; reading QR text from stdin instead.")
        while True:
            line = sys.stdin.readline()
            if not line:
                break
            handler.on_scan(line)
        return


if __name__ == "__main__":
    main()  # tatakbo lang ito kapag ang file na ito ang direktang pinatakbo
