# LAGDA-YOLO Integration Architecture

## Overview

Two projects work together to form the complete gate access system:

| Project | Path | Stack | Purpose |
|---------|------|-------|---------|
| **LAGDA** | `C:\xampp\htdocs\LAGDA` | Laravel 12 + MySQL | Web app for student management, QR code generation, guard scanning, entry records, and violation flagging |
| **LAGDA-YOLO** | `C:\xampp\htdocs\LAGDA-YOLO` | Python + OpenCV + YOLO | Camera-based vehicle detection, line-crossing tracking, compliance evaluation, and automated violation capture |

## How the Flow Works

```
                          ┌─────────────────────────────────────┐
                          │         LAGDA (Laravel)             │
                          │  ┌───────────┐  ┌────────────────┐  │
                          │  │   MySQL    │  │  Web Dashboard │  │
                          │  │  lagda_2026│  │  /guard/scan-qr│  │
                          │  └─────┬─────┘  └───────┬────────┘  │
                          │        │                │           │
                          └────────┼────────────────┼───────────┘
                                   │                │
              ┌────────────────────┼────────────────┼──────────────┐
              │                    │                │               │
              │    1. Guard scans QR code at gate   │               │
              │       → EntryRecord + EntryLog created             │
              │                                                   │
              │    2. Vehicle enters camera view                   │
              │       YOLO detects → starts session                │
              │                                                   │
              │    3. YOLO checks: "Was this plate scanned?"      │
              │       GET /api/student/recent-scans?plate=ABC     │
              │                                                   │
              │    4. Vehicle crosses exit line                    │
              │       ┌─ Scanned → COMPLIANT                       │
              │       │   POST /api/student/vehicle-log            │
              │       │   (logs entry as valid)                   │
              │       │                                            │
              │       └─ Not scanned → VIOLATION                   │
              │           saves evidence frame                     │
              │           POST /api/student/vehicle-violation     │
              │           (flagged + image stored)                │
              └───────────────────────────────────────────────────┘
```

## Detailed Flow (Per Vehicle)

### Step 1: QR Scanning (Guard's Responsibility)
- Guard uses the Laravel web dashboard at `/guard/scan-qr` to scan student QR codes
- A successful scan creates:
  - `EntryRecord` — permanent log with sr_code, name, department, vehicle type, sticker info
  - `EntryLog` — real-time tracking log with `scanned_at` timestamp
- This indicates the vehicle has permission to enter

### Step 2: Vehicle Detection (YOLO)
- The Python app runs continuously, monitoring the camera feed
- Using background subtraction + contour detection, it identifies moving objects
- Objects matching vehicle size/aspect ratio criteria are tracked
- **Entry zone** (left 20% of frame) — when a vehicle enters this zone, a session starts
- **Exit zone** (right 80% of frame) — when the vehicle crosses this zone, the session ends

### Step 3: Compliance Check
- On session exit, the `ComplianceEvaluator` checks if `session.qr_scanned == True`
- If scanned → status is `COMPLIANT`
- If not scanned → status is `VIOLATION`

### Step 4: Result Reporting (via Laravel API)

When a session completes, the YOLO app calls the appropriate Laravel API endpoint:

#### Compliant Pass → `POST /api/student/vehicle-log`
```json
{
  "plate_number": "ABC123",
  "timestamp": "2026-07-23T10:30:00+08:00"
}
```
- Laravel looks up the vehicle owner by plate number
- Creates `EntryRecord` + `EntryLog` (same format as guard scan)

#### Violation → `POST /api/student/vehicle-violation`
```
POST /api/student/vehicle-violation (multipart/form-data)
  plate_number: "ABC123"
  timestamp: "2026-07-23T10:30:00+08:00"
  evidence: [image file]
```
- Laravel creates a flagged `EntryLog` with `is_flagged = true`
- Saves the evidence image as a `CapturedFrame` (stored in `storage/app/public/violations/`)
- Evidence can be reviewed in Admin Dashboard (`/admin/frames`)

### Step 5: Review & Action
- **Admin** views flagged entries at `/admin/flagged` — can unflag after review
- **Admin** views captured frames at `/admin/frames` — sorted by date/camera
- **Admin** manages entry records at `/admin/records` — full CRUD + CSV export

## API Endpoints (Laravel)

All endpoints are defined in `routes/api.php`:

| Method | Path | Purpose | Input |
|--------|------|---------|-------|
| `GET` | `/api/student/recent-scans` | Check if a plate was scanned recently | `plate_number` (query param) |
| `POST` | `/api/student/vehicle-log` | Log a compliant vehicle pass | `plate_number`, `timestamp`, `student_id` (optional) |
| `POST` | `/api/student/vehicle-violation` | Log a violation with evidence | `plate_number`, `timestamp`, `evidence` (file) |

### Response Formats

**GET /api/student/recent-scans?plate_number=ABC123**
```json
// Scanned recently:
{ "scanned": true, "student_id": "23-64458", "full_name": "Juan Dela Cruz", "scanned_at": "2026-07-23T10:28:00+00:00" }

// Not scanned:
{ "scanned": false }
```

**POST /api/student/vehicle-log**
```json
// Success:
{ "status": "ok", "entry_id": 42 }

// Plate not found:
{ "status": "error", "message": "No vehicle or owner found for plate number." }
```

**POST /api/student/vehicle-violation**
```json
// Success:
{ "status": "violation_logged", "violation_id": 7, "evidence_url": "/storage/violations/abc123.jpg" }
```

## Configuration (`config.yaml`)

```yaml
api:
  base_url: "http://localhost:8000"          # Laravel app URL
  attendance_path: "/api/student/vehicle-log"       # Compliant pass endpoint
  violation_path: "/api/student/vehicle-violation"  # Violation endpoint
  timeout_seconds: 10
```

## Running Both Projects

### 1. Start Laravel (LAGDA)
```bash
cd C:\xampp\htdocs\LAGDA
php artisan serve
```

### 2. Start YOLO detection (LAGDA-YOLO)
```bash
cd C:\xampp\htdocs\LAGDA-YOLO
set PYTHONPATH=. && python -m src.vehicle_pass_detection.app
```

### 3. Open Laravel dashboard
- Admin: `http://localhost:8000/admin/login`
- Guard: `http://localhost:8000/guard/login`

## Models & Tables

| Table | Purpose | Key Fields |
|-------|---------|------------|
| `users` | Student accounts | `sr_code`, `name`, `department`, `sticker_no`, `is_active` |
| `vehicles` | Registered vehicles | `user_id`, `plate_number`, `vehicle_type`, `sticker_number`, `valid_until` |
| `entry_logs` | Real-time scan log | `sr_code`, `full_name`, `is_flagged`, `flag_reason`, `scanned_at` |
| `entry_records` | Permanent entry archive | `sr_code`, `full_name`, `dept`, `entry_date`, `entry_time`, `sticker_validity` |
| `captured_frames` | Violation evidence images | `camera_name`, `image_path`, `captured_date`, `captured_time` |

## Notes

- The YOLO app currently uses **background subtraction** for detection, not YOLO model inference. A real YOLO model can be enabled later via the `model` config section.
- **License plate recognition (ANPR)** is not yet implemented. The plate_number field currently defaults to `"UNKNOWN"`. This can be enhanced with OCR/ANPR on the captured evidence frames.
- Evidence images are stored in `storage/app/public/violations/` — ensure the symbolic link exists: `php artisan storage:link`
- If both projects run on the same machine, no firewall config is needed. If on different machines, ensure the Laravel API is accessible from the YOLO machine.
