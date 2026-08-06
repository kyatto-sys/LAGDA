# =============================================================================
# LAGDA-YOLO: SESSION MANAGER — ang tagapag-ingat ng "session" ng bawat
# sasakyan. Kapag tumawid ang sasakyan sa entry line, may Session na
# ginagawa; kapag tumawid sa exit line, ang Session ang magsasabi kung
# COMPLIANT o VIOLATION (nakabase kung na-scan ang QR).
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

from dataclasses import dataclass, field
# `@dataclass` auto-generates __init__/__repr__; `field` configures defaults.

from datetime import datetime, timezone
# datetime / timezone for UTC timestamps.

from typing import Optional
# Optional[X] == X | None.


@dataclass
class Session:
    """Holds the per-vehicle state for a single gate pass.

    Created when the vehicle crosses the entry line and consumed when it
    crosses the exit line.  The main loop stores these in
    ``VehiclePassApp.sessions`` keyed by tracker ID.
    """
    track_id: int
    # Position-based tracker ID assigned by the matching logic.
    entry_x: float
    # Horizontal pixel coordinate at the moment of entry.
    started_at: datetime = field(default_factory=lambda: datetime.now(timezone.utc))
    # UTC timestamp of entry; auto-generated when the Session is created.
    qr_scanned: bool = False
    # Whether a recent QR scan was found via the API (default False).
    student_id: Optional[str] = None
    # Student identifier from the QR scan, if found.
    status: str = "ACTIVE"
    # One of "ACTIVE" (still crossing), "COMPLIANT", or "VIOLATION".


class SessionManager:
    """DEPRECATED – kept for reference.

    Originally designed to manage a list of Session objects.  The current
    ``VehiclePassApp`` manages sessions directly via a ``dict[int, Session]``
    and uses ``_update_vehicle()`` / ``_handle_session_result()`` instead.
    """
    def __init__(self) -> None:
        self.sessions: list[Session] = []
        # Flat list of all active sessions.

    def start_session(self, track_id: int, entry_x: float) -> Session:
        session = Session(track_id=track_id, entry_x=entry_x)
        # Create a fresh Session with the given id and entry position.
        self.sessions.append(session)
        # Add it to the list.
        return session
        # Return it so the caller can keep a reference.

    def scan_qr(self, session: Session, student_id: str) -> None:
        session.qr_scanned = True
        # Mark that a QR scan happened.
        session.student_id = student_id
        # Store which student scanned.

    def update_session(self, session: Session, exit_x: float) -> Session:
        if session.qr_scanned:
            session.status = "COMPLIANT"
            # QR was scanned -> compliant pass.
        else:
            session.status = "VIOLATION"
            # No QR scan -> violation.
        session.exit_x = exit_x
        # Record the horizontal position where the vehicle exited.
        return session
        # Return the updated session.
