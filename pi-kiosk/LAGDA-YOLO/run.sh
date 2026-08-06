#!/bin/bash
# LAGDA-YOLO Linux / Raspberry Pi launcher.
# Usage: bash run.sh

set -e
# Exit immediately if any command fails.

export PYTHONPATH="."
# Make the repo root importable so `src.vehicle_pass_detection.app` resolves.

if [ -d "venv" ]; then
    # A virtual environment exists -> prefer it for isolated dependencies.
    echo "Using virtual environment: venv"
    if [ -f "venv/bin/python" ]; then
        exec venv/bin/python -m src.vehicle_pass_detection.app
        # Replace this shell with the venv Python running the app.
    fi
fi

exec python3 -m src.vehicle_pass_detection.app
# Fallback: run with the system python3.
