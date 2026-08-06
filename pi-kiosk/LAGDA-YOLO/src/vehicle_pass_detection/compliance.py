# =============================================================================
# LAGDA-YOLO: COMPLIANCE — ang tagapagpasya kung COMPLIANT o VIOLATION
# ang isang gate pass. Ang patakaran: kung na-scan ang QR bago lumabas
# ang sasakyan = COMPLIANT; kung hindi = VIOLATION.
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

from typing import TYPE_CHECKING
# TYPE_CHECKING is True only when type checkers (mypy etc.) are reading the
# file, so we can import types without creating a runtime circular import.

if TYPE_CHECKING:
    from .session_manager import Session, SessionManager
    # These are only imported for type hints, never at runtime.


class ComplianceEvaluator:
    """Evaluates whether a gate pass is COMPLIANT or a VIOLATION.
    Delegates to the SessionManager to finalise the session status."""

    def __init__(self, session_manager: "SessionManager") -> None:
        self.session_manager = session_manager
        # Keep a reference to the manager that owns session state.

    def evaluate(self, session: "Session", exit_x: float) -> str:
        self.session_manager.update_session(session, exit_x=exit_x)
        # Finalise the session (sets COMPLIANT/VIOLATION based on qr_scanned).
        return session.status
        # Return the resulting status.
