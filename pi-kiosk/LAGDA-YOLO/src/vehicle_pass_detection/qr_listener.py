# =============================================================================
# LAGDA-YOLO: QR LISTENER — ang humahawak sa QR scan payload.
# Kapag may na-scan na QR (mula sa GM67 scanner o ibang source), ang
# payload ay dadaan dito para ma-parse at makuha ang estudyante/sasakyan.
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

import json
# Parses/serializes JSON payloads.

import logging
# Standard logging module.

from typing import Any, Callable, Optional
# Any = dynamic value, Callable = a function type, Optional[X] = X | None.

logger = logging.getLogger(__name__)
# Module-level logger.


class QRListener:
    """Parses a QR scan payload and extracts the student identifier.
    Useful for standalone QR handling outside the main camera loop."""

    def __init__(self, callback: Optional[Callable[[dict[str, Any]], None]] = None) -> None:
        self.callback = callback
        # Optional function called with the parsed result after a scan.

    def handle_scan(self, payload: str | dict[str, Any]) -> dict[str, Any]:
        if isinstance(payload, str):
            # Payload is raw text (e.g. from a scanner).
            try:
                parsed = json.loads(payload)
                # Try to parse it as JSON.
            except json.JSONDecodeError:
                parsed = {"student_id": payload}
                # Not JSON -> treat the whole string as the student id.
            data = parsed
            # The parsed dict is our data source.
        else:
            data = payload or {}
            # Already a dict; default to empty dict if None/falsy.

        student_id = data.get("student_id") or data.get("id")
        # Accept either "student_id" or "id" as the student key.
        if not student_id:
            raise ValueError("QR scan payload must include student_id")
        # Refuse payloads that don't identify a student.

        result = {
            "student_id": student_id,
            # The extracted student id.
            "timestamp": data.get("timestamp") or data.get("time"),
            # Prefer "timestamp", fall back to "time", else None.
        }
        if self.callback is not None:
            self.callback(result)
            # Invoke the registered callback with the parsed result.
        return result
        # Return the parsed result to the caller as well.
