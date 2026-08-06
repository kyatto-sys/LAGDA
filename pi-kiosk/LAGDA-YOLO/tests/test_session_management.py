# Unit tests for the SessionManager (session status logic).
import pytest
# pytest import (kept for future parameterized tests / fixtures).

from src.vehicle_pass_detection.session_manager import SessionManager
# Import the class under test.


def test_session_manager_marks_violation_when_no_qr_scan():
    manager = SessionManager()
    # Create an empty session manager.
    session = manager.start_session(track_id=1, entry_x=50)
    # Start a session for vehicle #1 (no QR scan recorded).
    manager.update_session(session, exit_x=90)
    # Finalise the session at exit x=90.

    assert session.status == "VIOLATION"
    # No QR scan -> session must be flagged as a violation.
    assert session.qr_scanned is False
    # Confirm no scan was recorded.


def test_session_manager_marks_compliant_when_qr_scan_occurs():
    manager = SessionManager()
    # Create an empty session manager.
    session = manager.start_session(track_id=1, entry_x=50)
    # Start a session for vehicle #1.
    manager.scan_qr(session, student_id="2024-00001")
    # Simulate a QR scan for student 2024-00001.
    manager.update_session(session, exit_x=90)
    # Finalise the session at exit x=90.

    assert session.status == "COMPLIANT"
    # QR was scanned -> session is compliant.
    assert session.qr_scanned is True
    # Confirm the scan flag is set.
    assert session.student_id == "2024-00001"
    # Confirm the student id was stored.
