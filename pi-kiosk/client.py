#!/usr/bin/env python3
"""
LAGDA Kiosk - HTTP client para sa LAGDA website API.
(Ang "text messenger" ng kiosk — siya ang humahawak sa lahat ng tawag sa website)

Binabasa ang base settings mula sa environment o sa settings.json (sa tabi ng
file na ito):
  BASE_URL   - hal. https://lagda.example.com
  YOLO_TOKEN - ang shared token mula sa website .env (config('app.yolo_api_token'))
"""

import json
import os
import urllib.error
import urllib.parse
import urllib.request   # built-in HTTP library ng Python (walang kailangan i-install)

HERE = os.path.dirname(os.path.abspath(__file__))   # ang pi-kiosk/ folder


def _load_settings():
    """Basahin ang settings.json kung mayroon (hal. base_url, yolo_token).
    Kung wala, magbabalik ng empty dict at gagamitin na lang ang defaults."""
    path = os.path.join(HERE, "settings.json")
    if os.path.exists(path):
        with open(path) as f:
            return json.load(f)
    return {}


class ApiClient:
    """Isang simpleng HTTP client para sa website.

    Lahat ng endpoints ng website ay may method dito: health, verify_qr,
    sync_students, upload_entries, store_log, store_violation, recent_scan."""

    def __init__(self):
        # I-load ang settings (env vars ang mas priority kaysa sa JSON file).
        self.settings = _load_settings()
        self.base_url = (
            os.environ.get("LAGDA_BASE_URL")        # env override (para sa testing)
            or self.settings.get("base_url")        # mula sa settings.json
            or "http://localhost:8000"              # default (laptop dev)
        ).rstrip("/")
        self.token = (
            os.environ.get("LAGDA_YOLO_TOKEN")      # env override
            or self.settings.get("yolo_token")      # mula sa settings.json
            or ""
        )

    def _request(self, method: str, path: str, data=None, files=None, timeout: int = 15):
        """Ang core request function — lahat ng ibang method ay dumadaan dito.

        Args:
          method: "GET" o "POST"
          path:   ang API path (hal. "/api/sync/health")
          data:   dictionary na ipapadala bilang JSON body (o text fields sa multipart)
          files:  dictionary ng files na ipapadala (multipart, para sa evidence)
          timeout: max na segundong maghihintay bago sumuko

        Palaging may token sa URL (?token=...) at Accept: application/json —
        kailangan ito para makapag-respond ang Laravel ng JSON (hindi HTML)."""
        url = self.base_url + path
        sep = "&" if "?" in url else "?"
        url = f"{url}{sep}token={urllib.parse.quote(self.token)}"  # isabit ang token sa URL

        if files is not None:
            # ---- MULTIPART upload (ginagamit para sa violation evidence image) ----
            boundary = "----LAGDA"
            body = b""
            # Una: ang regular na text fields (hal. plate_number, timestamp)
            if data:
                for key, value in data.items():
                    body += (
                        f"--{boundary}\r\n"
                        f'Content-Disposition: form-data; name="{key}"\r\n\r\n'
                        f"{value}\r\n"
                    ).encode()
            # Sunod: ang mga files (hal. ang captured frame image)
            for key, (filename, content) in files.items():
                body += (
                    f"--{boundary}\r\n"
                    f'Content-Disposition: form-data; name="{key}"; filename="{filename}"\r\n'
                    f"Content-Type: image/jpeg\r\n\r\n"
                ).encode()
                body += content + b"\r\n"
            body += f"--{boundary}--\r\n".encode()   # ang closing boundary

            req = urllib.request.Request(url, data=body, method=method)
            req.add_header("Content-Type", f"multipart/form-data; boundary={boundary}")
            req.add_header("Accept", "application/json")

        elif data is not None:
            # ---- JSON POST (hal. verify-qr, sync entries) ----
            req = urllib.request.Request(
                url, data=json.dumps(data).encode(), method=method
            )
            req.add_header("Content-Type", "application/json")
            # Importante: sabihin sa Laravel na JSON ang inaasahan natin,
            # para magbalik ito ng JSON errors (hindi HTML login page).
            req.add_header("Accept", "application/json")

        else:
            # ---- Plain GET ----
            req = urllib.request.Request(url, method=method)
            req.add_header("Accept", "application/json")

        try:
            # Ipadala ang request at hintayin ang response.
            with urllib.request.urlopen(req, timeout=timeout) as resp:
                raw = resp.read().decode("utf-8")
                return json.loads(raw) if raw else {}
        except urllib.error.HTTPError as e:
            # Ang server ay nagbalik ng error status (400, 401, 500, atbp.).
            # Subukang i-parse ang error body bilang JSON para sa message.
            raw = e.read().decode("utf-8", errors="replace")
            try:
                return json.loads(raw)
            except Exception:
                return {"status": "error", "message": f"HTTP {e.code}"}
        except Exception as e:
            # Network-level error (patay ang server, DNS, walang internet, atbp.)
            raise ConnectionError(str(e)) from e

    # ---------- ang mga specific API calls ----------

    def health(self) -> bool:
        """May internet ba? Tumawag sa /api/sync/health.
        Returns True kung nagbalik ang server ng status=ok."""
        try:
            data = self._request("GET", "/api/sync/health", timeout=8)
            return data.get("status") == "ok"
        except Exception:
            return False  # hindi ma-reach — offline

    def verify_qr(self, qr_payload: str):
        """Ipadala ang encrypted QR sa website para i-verify.
        Returns: ang GRANTED/DENIED JSON mula sa server."""
        return self._request(
            "POST", "/api/verify-qr", data={"qr_code": qr_payload}
        )

    def sync_students(self, since: str = ""):
        """I-download ang students/vehicles na nagbago simula sa `since`.
        Empty since = i-download ang LAHAT."""
        path = "/api/sync/students"
        if since:
            path += "?since=" + urllib.parse.quote(since)
        return self._request("GET", path)

    def upload_entries(self, entries: list):
        """I-upload ang mga offline entries (pending queue) sa website."""
        return self._request(
            "POST", "/api/sync/entries", data={"entries": entries}
        )

    def store_log(self, plate_number: str, timestamp: str, student_id: str = ""):
        """I-record ang compliant vehicle pass (ginagamit ng LAGDA-YOLO)."""
        return self._request(
            "POST",
            "/api/student/vehicle-log",
            data={
                "plate_number": plate_number,
                "timestamp": timestamp,
                "student_id": student_id,
            },
        )

    def store_violation(self, plate_number: str, timestamp: str, image_bytes: bytes):
        """I-record ang violation + i-upload ang evidence image (multipart).
        Ito ang tinatawag ng LAGDA-YOLO kapag may sasakyang lumabag."""
        return self._request(
            "POST",
            "/api/student/vehicle-violation",
            data={"plate_number": plate_number, "timestamp": timestamp},
            files={"evidence": ("frame.jpg", image_bytes)},
            timeout=30,  # mas mahabang timeout dahil may image upload
        )

    def recent_scan(self, plate_number: str = ""):
        """Kunin ang pinakabagong QR scan (ginagamit ng LAGDA-YOLO para
        i-match ang kotse sa estudyanteng kakascan lang)."""
        path = "/api/student/recent-scans"
        if plate_number:
            path += "?plate_number=" + urllib.parse.quote(plate_number)
        return self._request("GET", path)
