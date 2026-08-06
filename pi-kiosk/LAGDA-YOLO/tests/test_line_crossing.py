# Unit tests for the LineCrossingDetector (virtual line crossing logic).
from src.vehicle_pass_detection.tracking import LineCrossingDetector
# Import the class under test.


def test_entry_and_exit_line_crossing_detection():
    detector = LineCrossingDetector(entry_ratio=0.2, exit_ratio=0.8)
    # Entry line at 20%, exit line at 80% of the width.
    # (width defaults to 100 inside update, so lines sit at x=20 and x=80.)

    assert detector.update(10, 0) == "ENTRY"
    # x=10 is left of the entry line (20) -> triggers ENTRY.
    assert detector.update(90, 0) == "EXIT"
    # x=90 is right of the exit line (80) -> triggers EXIT.


def test_crossing_is_not_triggered_when_object_stays_in_zone():
    detector = LineCrossingDetector(entry_ratio=0.2, exit_ratio=0.8)
    # Same setup as above.

    assert detector.update(30, 0) is None
    # x=30 is inside the zone (20..80) and not yet entered -> no event.
    assert detector.update(50, 0) is None
    # x=50 is still inside the zone -> no event.
