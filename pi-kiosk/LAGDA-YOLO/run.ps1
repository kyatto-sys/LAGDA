# LAGDA-YOLO Windows launcher (PowerShell).
# Usage: .\run.ps1

$env:PYTHONPATH="."
# Make the repo root importable so `src.vehicle_pass_detection.app` resolves.

if (Test-Path .\venv\Scripts\python.exe) {
    # If a virtual environment exists, use its Python (isolated dependencies).
    .\venv\Scripts\python.exe -m src.vehicle_pass_detection.app
} else {
    # Otherwise fall back to the system Python.
    python -m src.vehicle_pass_detection.app
}
