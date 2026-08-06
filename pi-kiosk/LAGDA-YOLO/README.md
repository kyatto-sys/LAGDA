# LAGDA-YOLO — Vehicle Pass Detection System

Camera-based vehicle detection system that monitors a gate, detects vehicles (or objects) crossing virtual entry/exit lines, and determines compliance by checking whether a QR code was recently scanned via the LAGDA web app. Violations trigger a beep, save a clean evidence frame locally, and post the violation to the Laravel backend.

> **Bundled copy** — this copy lives inside the Pi kiosk folder (`pi-kiosk/LAGDA-YOLO`)
> so the whole kiosk is one self-contained folder on the Raspberry Pi.
> For setup, follow `SETUP_PI.md` in this same folder.

## System Architecture

Two projects work together:

| Project | Path | Stack | Purpose |
|---------|------|-------|---------|
| **LAGDA** | `C:\xampp\htdocs\LAGDA` | Laravel 12 + MySQL | Web app for student accounts, QR codes, guard scanning, entry records, violation flagging, captured frames gallery |
| **LAGDA-YOLO** | (this repo) | Python + YOLOv8 + OpenCV | Camera-based object detection, line-crossing tracking, compliance evaluation, violation evidence capture |

## How It Works (End-to-End)

### Step 1 — Student scans QR code at the gate

A student opens the LAGDA web app on their phone and presents their QR code. A guard scans it using the **Scan QR Code** page on the Guard Panel. This creates an `EntryLog` record in the database with a `scanned_at` timestamp.

### Step 2 — YOLO detects objects entering the frame

The Python app reads frames from the USB camera and runs **YOLOv8n** inference on each frame ( downscaled to 240px for speed). Detected objects are classified as vehicles (car, motorcycle, bus, truck) or non-vehicles (person, teddy bear, bottle, etc.).

### Step 3 — Virtual entry line is crossed

When an object's center crosses the **green entry line** (left 20% of the frame), the system:
- Creates a new `Session` for that object
- Calls `GET /api/student/recent-scans` on the Laravel API
- If any QR scan was made in the last **1 minute** → session is marked as **compliant**
- If no scan found → session remains **unscanned** (potential violation)

### Step 4 — Virtual exit line is crossed

When the same object crosses the **red exit line** (right 50% of the frame), the session is evaluated:

| Status | Action |
|--------|--------|
| **COMPLIANT** | `POST /api/student/vehicle-log` logs the entry to Laravel |
| **VIOLATION** | Windows beep sounds, clean frame is saved to `captured_frames/`, `POST /api/student/vehicle-violation` uploads the evidence to Laravel |

### Step 5 — Review in admin panel

Admins view flagged violations and captured frame images in the **Captured Frames** page on the Admin Panel. Guards can also view them on the Guard Panel.

## Detection Flow Diagram

```
Camera → YOLOv8 inference → Detect objects → Position-based ID matching
                                                        │
                                    ┌───────────────────┘
                                    ▼
                          Entry line crossed (x ≤ 20%)
                                    │
                          Create session → GET /api/recent-scans
                                    │
                          ┌─────────┴─────────┐
                          │ Found scan        │ No scan
                          │ qr_scanned=True   │ qr_scanned=False
                          └─────────┬─────────┘
                                    │
                          Exit line crossed (x ≥ 50%)
                                    │
                          ┌─────────┴─────────┐
                          │ COMPLIANT         │ VIOLATION
                          │ POST vehicle-log  │ Beep + save frame
                          └───────────────────┘ POST vehicle-violation
                                                        │
                                              Laravel stores violation
                                              + uploads evidence image
                                                        │
                                              Admin/Guard views
                                              in Captured Frames page
```

## Object Tracking

The system uses **position-based ID matching** (not YOLO's built-in tracker) to persist object identities across frames:

1. Each frame, YOLO detects all objects with bounding boxes
2. For each detected vehicle, the system calculates its center position
3. New detections are matched to existing trackers by **distance** (within 100px proximity)
4. If no match, a new tracker ID is assigned
5. Trackers persist for **30 frames** (~2 seconds) after the object disappears, allowing temporary detection gaps

## Vehicle Classes

By default, YOLO detects these COCO classes as "vehicles":

| Class ID | Name | Treated as vehicle? |
|----------|------|-------------------|
| 2 | Car | Yes |
| 3 | Motorcycle | Yes |
| 5 | Bus | Yes |
| 7 | Truck | Yes |
| 77 | Teddy Bear | Yes (for testing) |

All other classes (person, bottle, etc.) are drawn in orange and ignored for line-crossing.

## Key Design Points

- **No license plate recognition** — compliance is determined solely by whether a QR scan occurred in the last minute, not by matching a specific vehicle
- **YOLOv8n** detects objects in each frame. Inference runs on a downscaled image for speed (configurable via `resize_width`)
- **Clean evidence frames** — captured images contain no annotations (no bounding boxes, lines, or labels)
- **No display required** — runs headless by default (`headless: true` in config), suitable for SSH-only Pi setup
- **Headless status dashboard** — even with no window, you can see what YOLO is doing: a periodic heartbeat log line, a `status.json` file, and a live web dashboard at `http://<device-ip>:8081` (shows FPS, tracked vehicles, last event, API connectivity)
- **Optional buzzer** — GPIO buzzer buzzes 3 times on violation. Falls back gracefully if `RPi.GPIO` is unavailable
- **Local + API evidence** — frames are saved both locally to `captured_frames/` and uploaded to Laravel via API

## Project Structure

```
LAGDA-YOLO/
├── config.yaml                  # All settings (camera, model, zones, API, buzzer, evidence)
├── requirements.txt             # Python dependencies (both platforms)
├── requirements-pi.txt          # Raspberry Pi / Linux extras (RPi.GPIO)
├── run.ps1                      # Quick-run script (Windows PowerShell)
├── run.sh                       # Quick-run script (Linux / Raspberry Pi)
├── captured_frames/             # Local violation evidence images (gitignored)
├── src/
│   └── vehicle_pass_detection/
│       ├── __init__.py
│       ├── app.py               # Main loop: camera capture, YOLO inference, tracking, session orchestration
│       ├── tracking.py          # LineCrossingDetector: virtual entry/exit line crossing logic
│       ├── session_manager.py   # Session dataclass: per-vehicle state (entered, qr_scanned, status)
│       ├── api_client.py        # HTTP client for Laravel API (recent-scans, vehicle-log, vehicle-violation)
│       ├── evidence.py          # EvidenceManager: saves violation frames as JPG locally and to output_dir
│       └── buzzer_service.py    # BuzzerService: GPIO buzzer + Windows beep on violation
├── scripts/
│   ├── lagda-yolo.service       # systemd service for Raspberry Pi autostart
│   └── install-service.sh       # Installs the service on Pi
└── tests/
    └── test_*.py                # Unit tests
```

## Configuration (`config.yaml`)

```yaml
camera:
  source: 0              # 0 = default webcam, or video file path
  width: 640
  height: 480
  fps: 15
  resize_width: 240      # inference resolution (lower = faster)

headless: false           # true = no camera preview window (Pi), false = show window (laptop)

model:
  name: "yolov8n.pt"     # downloaded automatically on first run (~6 MB)
  confidence: 0.35

zones:
  entry_ratio: 0.2       # entry line at 20% of frame width (green line)
  exit_ratio: 0.5        # exit line at 50% of frame width (red line)

api:
  base_url: "http://localhost:8000"
  scan_path: "/api/student/recent-scans"
  attendance_path: "/api/student/vehicle-log"
  violation_path: "/api/student/vehicle-violation"
  timeout_seconds: 10

buzzer:
  enabled: false          # set to true for GPIO buzzer on Raspberry Pi
  pin: 18
  duration_seconds: 2

evidence:
  output_dir: "captured_frames"   # local directory for violation images
```

## Installation

### Windows (laptop)

```powershell
cd C:\xampp\htdocs\LAGDA-YOLO
python -m venv venv
.\venv\Scripts\pip install -r requirements.txt
```

### Raspberry Pi (Linux)

```bash
cd ~/LAGDA-YOLO
python3 -m venv venv
venv/bin/pip install -r requirements.txt
venv/bin/pip install -r requirements-pi.txt   # adds RPi.GPIO for the buzzer
```

> **Note:** The Pi requires **64-bit Raspberry Pi OS** for prebuilt PyTorch wheels. If `torch` fails to install, follow the official Ultralytics ARM instructions: https://docs.ultralytics.com/guides/raspberry-pi/

## Running

### 1. Start Laravel backend

```bash
cd C:\xampp\htdocs\LAGDA
php artisan serve
```

### 2. Start YOLO detection

**Windows (PowerShell):**
```powershell
cd C:\xampp\htdocs\LAGDA-YOLO
.\run.ps1
```

**Raspberry Pi / Linux:**
```bash
cd ~/LAGDA-YOLO
bash run.sh
```

**Or manually:**
```bash
PYTHONPATH=. python -m src.vehicle_pass_detection.app
```

Press **Ctrl+C** to stop.

> **Headless mode:** On the Pi over SSH set `headless: true` in `config.yaml` (no preview window). On the laptop keep `headless: false` to see the camera window.

### Check status without a window

The app is headless by default, so use the **status dashboard** instead of a camera preview:

- **Live web page** — open `http://<device-ip>:8081` on any phone/PC on the same LAN. It auto-refreshes and shows FPS, inference time, tracked vehicles, the last entry/exit event, and whether the Laravel API is reachable.
- **JSON snapshot** — `status.json` in the project folder is overwritten every heartbeat (check over SSH with `cat status.json`, or fetch `http://<device-ip>:8081/status.json`).
- **Heartbeat log** — every 5 seconds the app prints one easy-to-read line, e.g.:
  ```
  2026-08-03 12:00:05 INFO [STATUS] up 00:12:34 | ~9.8 FPS | inference 35 ms | frames 1234 | tracking 2 vehicles | 1 session in progress | last event: ENTRY #3 | API OK (http 200) | 5 successful API calls | 0 failed API calls | 3 compliant passes | 1 violation | model yolov8n_ncnn_model
  ```
  On the Pi this appears in `journalctl -u lagda-yolo -f`.

All three are configurable in `config.yaml` under `status:`.

### 3. Test with any object

Move a vehicle (or teddy bear for testing) from the **left edge** of the camera view (past the green line) to the **right side** (past the red line). You should see:

```
INFO Vehicle #1 entered — no recent scan
INFO Vehicle #1 exited — status: VIOLATION
WARNING Violation detected — saving evidence for vehicle #1
INFO Evidence saved directly to captured_frames\violation_1_xxxxxxxx.jpg
INFO Violation logged: {'status': 'violation_logged', 'violation_id': 18, ...}
```

Check `captured_frames/` for the saved image.

## API Endpoints (Laravel)

| Method | Path | Purpose | Input |
|--------|------|---------|-------|
| `GET` | `/api/student/recent-scans` | Check for any QR scan in the last minute | `student_id` (optional) |
| `POST` | `/api/student/vehicle-log` | Log a compliant vehicle pass | `plate_number`, `timestamp`, `student_id` |
| `POST` | `/api/student/vehicle-violation` | Log a violation with evidence | `plate_number`, `timestamp`, `student_id`, `evidence` (file upload) |

All paths are configurable in `config.yaml` under `api:`. `student_id` is included automatically when a QR scan was detected for the vehicle's session.

## Laravel Database Tables

| Table | Purpose |
|-------|---------|
| `entry_logs` | QR scan records with `scanned_at` timestamp, flagged violations |
| `entry_records` | Compliant entry records |
| `captured_frames` | Evidence images: `camera_name`, `image_path`, `captured_date`, `captured_time` |
| `vehicles` | Vehicle registry linked to student accounts |

## Laravel Views

| View | Panel | Features |
|------|-------|----------|
| `admin_frames.blade.php` | Admin | Gallery of captured frames with thumbnails, click to view full image modal, search and date filter |
| `guard_frames.blade.php` | Guard | Desktop: gallery with image modals. Mobile: table with "View Image" links. Search and date filter |

## Testing

```bash
set PYTHONPATH=. && python -m pytest -q
```

## Autostart on Boot (Raspberry Pi)

```bash
sudo bash /opt/lagda-yolo/scripts/install-service.sh
```

This will copy the project to `/opt/lagda-yolo`, install dependencies, and register a systemd service that auto-starts on boot.

### Useful commands

```bash
sudo systemctl status lagda-yolo   # check status
journalctl -u lagda-yolo -f        # live logs
sudo systemctl stop lagda-yolo     # stop
sudo systemctl start lagda-yolo    # start
sudo systemctl restart lagda-yolo  # restart
```

## Raspberry Pi Notes

- Set `headless: true` in `config.yaml` — runs fine over SSH, no display needed
- The app auto-detects the OS: Windows uses the DirectShow camera backend and the PC speaker beep; the Pi uses V4L2 and the GPIO buzzer
- YOLOv8n runs ~5-10 FPS on Pi 4 at 320px inference resolution; lower `resize_width` for speed
- Enable the buzzer in config and wire a buzzer to GPIO pin 18 (BCM)
- `yolov8n.pt` downloads automatically on first run (~6 MB)
- Evidence frames are saved both locally to `captured_frames/` and uploaded via the Laravel API
