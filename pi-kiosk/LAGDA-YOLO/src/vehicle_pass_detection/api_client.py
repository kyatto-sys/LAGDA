# =============================================================================
# LAGDA-YOLO: API CLIENT — ang "telepono" ng YOLO papunta sa LARAVEL server.
# Dito tumatawag ang YOLO sa tatlong endpoints ng API:
#   - recent-scans  : tatanungin kung may QR scan na nangyari kamakailan
#   - vehicle-log   : itatala ang sasakyang pumasok nang maayos (COMPLIANT)
#   - vehicle-violation : itatala ang sasakyang walang valid QR (VIOLATION)
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions (annotations are not evaluated).

import logging
# Standard logging module for console messages.

from pathlib import Path
# Cross-platform file path handling (Windows `\` vs Linux `/`).

from typing import Any
# `Any` for values whose exact type is dynamic (e.g. parsed JSON).

import requests
# HTTP library used to call the Laravel API.

logger = logging.getLogger(__name__)
# Module-level logger for this file's messages.


class VehicleApiClient:
    """HTTP client for the LAGDA Laravel API.

    Three endpoints are consumed:
    - ``GET /api/student/recent-scans`` – polled on entry to check for a
      QR scan within the last minute.
    - ``POST /api/student/vehicle-log`` – called on compliant exit to
      record the entry.
    - ``POST /api/student/vehicle-violation`` – called on violation exit
      to flag the event and upload the evidence image.
    """

    def __init__(self, base_url: str, attendance_path: str, violation_path: str,
                 scan_path: str | None = None, timeout_seconds: int = 10,
                 token: str | None = None) -> None:
        self.base_url = base_url.rstrip("/")
        # Remove any trailing slash so URL joins never produce "//".
        self.attendance_path = attendance_path
        # Relative path for logging compliant vehicle passes.
        self.violation_path = violation_path
        # Relative path for reporting violations.
        self.scan_path = scan_path or "/api/student/recent-scans"
        # Relative path for the recent-scan check. Falls back to a default.
        self.timeout_seconds = timeout_seconds
        # How long to wait before aborting an HTTP request.
        self._session = requests.Session()
        # A persistent session reuses TCP connections (faster repeated calls).
        if token:
            # Only attach the auth header when a token is configured.
            self._session.headers.update({"Authorization": f"Bearer {token}"})
            # Laravel's `yolo.token` middleware expects the token as a bearer
            # token (or `?token=` query param). Without it, calls return 401.

    def ping(self) -> int | None:
        url = f"{self.base_url}{self.scan_path}"
        try:
            response = self._session.get(url, params={}, timeout=max(3, self.timeout_seconds // 2))
            return response.status_code
        except requests.RequestException:
            return None

    def get_recent_scan(self, student_id: str | None = None) -> dict[str, Any] | None:
        url = f"{self.base_url}{self.scan_path}"
        # Build the full URL: base + scan path.
        params = {}
        # Empty query params dict by default.
        if student_id:
            params["student_id"] = student_id
            # Optionally narrow the query to one student.
        try:
            response = self._session.get(url, params=params, timeout=self.timeout_seconds)
            # Perform the GET request.
            if response.status_code == 200:
                data = response.json()
                # Parse the JSON body into a dict.
                return data if data.get("scanned") else None
                # Return the data only if the API says a scan happened.
            logger.warning("Recent scan check returned %s", response.status_code)
            # Non-200 response -> warn and treat as "no scan".
            return None
        except requests.RequestException as exc:
            logger.error("Failed to check recent scan: %s", exc)
            # Network/HTTP error -> log and treat as "no scan".
            return None

    def post_attendance(self, plate_number: str, timestamp: str,
                        student_id: str | None = None) -> requests.Response | None:
        url = f"{self.base_url}{self.attendance_path}"
        # Build the full attendance URL.
        payload = {"plate_number": plate_number, "timestamp": timestamp}
        # Base JSON body.
        if student_id:
            payload["student_id"] = student_id
            # Attach the student id when we know it (links the record to a student).
        logger.info("Posting attendance to %s for plate %s student %s",
                     url, plate_number, student_id or "UNKNOWN")
        # Log the outgoing request for traceability.
        try:
            response = self._session.post(url, json=payload, timeout=self.timeout_seconds)
            # POST the JSON payload to the API.
            response.raise_for_status()
            # Raise an exception for 4xx/5xx status codes.
            logger.info("Attendance logged: %s", response.json())
            # Confirm success and print the server's response.
            return response
            # Return the response for the caller if needed.
        except requests.RequestException as exc:
            logger.error("Failed to post attendance for plate %s: %s", plate_number, exc)
            # Log the failure; the app keeps running without crashing.
            return None

    def post_violation(self, plate_number: str, timestamp: str, evidence_path: str | Path,
                       student_id: str | None = None) -> requests.Response | None:
        url = f"{self.base_url}{self.violation_path}"
        # Build the full violation URL.
        logger.info("Posting violation to %s for plate %s student %s",
                     url, plate_number, student_id or "UNKNOWN")
        # Log the outgoing request.
        try:
            with open(evidence_path, "rb") as handle:
                # Open the evidence JPEG in binary-read mode.
                files = {"evidence": ("evidence.jpg", handle, "image/jpeg")}
                # Multipart file field: name, filename, and MIME type.
                data = {"plate_number": plate_number, "timestamp": timestamp}
                # Form fields alongside the file.
                if student_id:
                    data["student_id"] = student_id
                    # Include student id when available for linking.
                response = self._session.post(url, data=data, files=files, timeout=self.timeout_seconds)
                # POST multipart/form-data (fields + image) to the API.
            response.raise_for_status()
            # Raise for non-2xx status codes.
            logger.info("Violation logged: %s", response.json())
            # Confirm success.
            return response
            # Return the response object.
        except requests.RequestException as exc:
            logger.error("Failed to post violation for plate %s: %s", plate_number, exc)
            # Log the error.
            if hasattr(exc, "response") and exc.response is not None:
                logger.error("Response status: %s body: %s", exc.response.status_code, exc.response.text[:500])
                # Also log the server's status + body to help debugging.
            return None
