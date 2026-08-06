# Unit test for the ComplianceEvaluator.
from src.vehicle_pass_detection.compliance import ComplianceEvaluator
# Import the class under test.
from src.vehicle_pass_detection.session_manager import SessionManager
# Import the manager used to create/evaluate sessions.


def test_compliance_evaluator_marks_violation_without_scan():
    manager = SessionManager()
    # Create an empty session manager.
    evaluator = ComplianceEvaluator(session_manager=manager)
    # Wrap it with the compliance evaluator.
    session = manager.start_session(track_id=2, entry_x=40)
    # Start a session for vehicle #2 at entry x=40 (no QR scan yet).

    result = evaluator.evaluate(session, exit_x=90)
    # Evaluate the pass at exit x=90.

    assert result == "VIOLATION"
    # Because no QR was scanned, the pass must be a violation.
