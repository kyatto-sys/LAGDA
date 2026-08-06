# =============================================================================
# LAGDA-YOLO: EXAMPLE API USAGE — isang halimbawang script.
# Ipinapakita nito kung paano gamitin ang VehicleApiClient sa labas ng
# pangunahing app — para sa pagsubok o debugging ng API connection.
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

from datetime import datetime, timezone
# datetime / timezone for generating a UTC timestamp.

from .api_client import VehicleApiClient
# Reuse the same HTTP client the main app uses.


def main() -> None:
    # Minimal example of how to talk to the LAGDA API outside the app.
    client = VehicleApiClient(
        base_url="http://localhost:8000",
        # URL of the running Laravel server.
        attendance_path="/api/student/vehicle-log",
        # Endpoint that logs compliant passes.
        violation_path="/api/student/vehicle-violation",
        # Endpoint that reports violations.
    )
    timestamp = datetime.now(timezone.utc).isoformat()
    # Current UTC time in ISO 8601 format.
    client.post_attendance("2024-00001", timestamp=timestamp)
    # POST a sample compliant pass for plate 2024-00001.


if __name__ == "__main__":
    # Runs only when this file is executed directly.
    main()
    # Call the demo function.
