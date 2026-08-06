#!/bin/bash
# Install LAGDA-YOLO as a systemd service (Raspberry Pi)
# Run: sudo bash scripts/install-service.sh
#
# PARA SAAN ITO: ginagawa nito ang LAGDA-YOLO na isang systemd SERVICE
# sa Pi — awtomatiko itong tatakbo pag-boot ng Pi at kusang magre-restart
# kung bumagsak. Hakbang: kino-copy ang project sa /opt/lagda-yolo,
# gumagawa ng venv, nag-i-install ng dependencies, at gumagawa ng
# .service file.
# (Tandaan: ang pi-kiosk/lagda-kiosk.service ang kumpletong bersyon na
# pinapatakbo ang LAHAT ng kiosk services — ito ay para sa YOLO lang.)
# =============================================================================

set -e
# Abort the script on any error so a half-install doesn't look successful.

REPO_DIR="$(cd "$(dirname "$0")/.." && pwd)"
# Resolve the repo root (one level up from the scripts/ directory).
SERVICE_NAME="lagda-yolo"
# Name of the systemd unit (becomes lagda-yolo.service).
SERVICE_USER="${SUDO_USER:-$USER}"
# Run the service as the user who invoked sudo (defaults to current user).

echo "=== Installing $SERVICE_NAME service ==="

# Copy project to /opt if not already there
if [ "$REPO_DIR" != "/opt/lagda-yolo" ]; then
    # Only copy if we aren't already running from /opt/lagda-yolo.
    echo "Copying project to /opt/lagda-yolo..."
    sudo cp -r "$REPO_DIR" /opt/lagda-yolo
    # Copy the whole project so it has a stable home.
    REPO_DIR="/opt/lagda-yolo"
    # Update the path variable to the deployed location.
fi

# Create a virtual environment and install dependencies
echo "Installing Python dependencies..."
cd "$REPO_DIR"
# Move into the deployed project.
sudo python3 -m venv venv
# Create an isolated venv (avoids polluting system Python).
sudo venv/bin/pip install --upgrade pip
# Upgrade pip inside the venv.
sudo venv/bin/pip install -r requirements.txt
# Install the base dependencies.
if [ -f requirements-pi.txt ]; then
    sudo venv/bin/pip install -r requirements-pi.txt
    # Install Pi-specific extras (e.g. RPi.GPIO) if present.
fi

# Update the service file to use the venv interpreter
echo "Installing systemd service..."
sed "s#^ExecStart=.*#ExecStart=$REPO_DIR/venv/bin/python -m src.vehicle_pass_detection.app#" \
    "$REPO_DIR/scripts/lagda-yolo.service" | sudo tee /etc/systemd/system/$SERVICE_NAME.service > /dev/null
# Rewrite ExecStart to point at the venv Python, then install the unit file.
sudo sed -i "s#^User=.*#User=$SERVICE_USER#" /etc/systemd/system/$SERVICE_NAME.service
# Set the service's User to the invoking user.

sudo systemctl daemon-reload
# Reload systemd so it picks up the new unit file.
sudo systemctl enable "$SERVICE_NAME"
# Enable the service so it starts on boot.
sudo systemctl start "$SERVICE_NAME"
# Start it right away.

echo "=== Done ==="
echo "Status: sudo systemctl status $SERVICE_NAME"
echo "Logs:   journalctl -u $SERVICE_NAME -f"
echo "Stop:   sudo systemctl stop $SERVICE_NAME"
echo "Start:  sudo systemctl start $SERVICE_NAME"
# Print helpful commands for managing the service.
