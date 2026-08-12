# LAGDA — System Architecture

**L**ogging **A**utomation for **G**ate-entry **D**ata **A**cquisition

## 1. Overview

LAGDA is a campus gate-entry system with two major parts:

- **Software**: Laravel 12 web app with three panels (Student, Admin, Guard) + a public JSON API consumed by the gate hardware.
- **Hardware**: A solar-powered Raspberry Pi 4 kiosk that scans QR codes (GM67 barcode reader), detects vehicles without QR (YOLOv8n + USB webcam), shows student info on a 7" DSI LCD, and stays online via Wi-Fi with 4G LTE (FS-MCore A7670C) fallback.

The hardware kiosk is **offline-first**: it keeps a local SQLite cache of students/vehicles so QR scanning keeps working with no internet. When connectivity returns, a sync worker pushes pending entries to the website and pulls fresh student data.

```
                    ┌─────────────────────────────────────────┐
                    │            WEBSITE (Hostinger)          │
                    │   Laravel 12 + MySQL (online DB)        │
                    │   Student / Admin / Guard Panels        │
                    │   Public API: /api/... (yolo.token)     │
                    └───────────────┬─────────────────────────┘
                                    │ HTTPS (Wi-Fi or 4G)
                    ┌───────────────▼─────────────────────────┐
                    │          RASPBERRY PI 4 KIOSK           │
                    │  ┌───────────────────────────────────┐  │
                    │  │  Local SQLite cache (students,    │  │
                    │  │  vehicles, pending_entries)       │  │
                    │  └───────────────────────────────────┘  │
                    │  GM67 QR reader → scan → display on LCD │
                    │  Webcam + YOLOv8n → violation frames    │
                    │  Sync worker → pending queue → upload   │
                    │  Connectivity manager → Wi-Fi ↔ 4G      │
                    └─────────────────────────────────────────┘
```

## 2. Software Architecture

### 2.1 Panels

| Panel | Role | Key pages |
|---|---|---|
| Student | Register vehicle → admin approves → login with GSuite email + plate-number password → first-time setup (photo, department, new password) | Dashboard, Generate QR Code, My Vehicles, Vehicle Renewal, password reset |
| Admin | Approve registrations, manage accounts, view reports | Dashboard, Manage Records, Flagged Entries, Manage Accounts, Verify Documents, Temporary QR Code, Captured Frames, Update Password |
| Guard | Scan student/guest QR at the gate | Manage Records, Scan QR Code, Captured Frames |

### 2.2 QR code formats

All QRs are **encrypted** with `Crypt::encryptString()` using `APP_KEY`:

- **Student vehicle QR**: `sr_code|sticker_number` (e.g. `23-00001|S26-001`)
- **Guest QR**: `guest|SLOT_CODE` (e.g. `GUEST-001`)

> **CRITICAL**: Never regenerate `APP_KEY`. Every stored QR (vehicles + guest slots) becomes undecryptable if the key changes.

### 2.3 Public API (used by hardware)

All endpoints are guarded by the `yolo.token` middleware (secret token from `.env`).

| Endpoint | Method | Purpose |
|---|---|---|
| `/api/verify-qr` | POST | Validate an encrypted QR (student or guest); returns GRANTED/DENIED with student details |
| `/api/student/recent-scans` | GET | Check if a QR scan exists that has not been claimed yet (one scan = one vehicle pass) |
| `/api/student/vehicle-log` | POST | Log a compliant entry (used by YOLO gate when a vehicle passes without QR scan) |
| `/api/student/vehicle-violation` | POST | Log a violation + upload evidence frame (YOLO detection with no matching scan) |
| `/api/sync/data` | GET | Incremental download of students + vehicles + guest slots (for the Pi local cache) |
| `/api/sync/entries` | POST | Bulk upload of pending offline entries (Pi → website) |
| `/api/sync/health` | GET | Lightweight connectivity check used by the Pi's connectivity manager |

### 2.4 Entry logging sources

| Source | Where it happens | Table |
|---|---|---|
| `qr` | Guard Panel web scan | `entry_records` + `entry_logs` |
| `api` | Raspberry Pi QR scan via `/api/verify-qr` | `entry_records` + `entry_logs` |
| `yolo` | YOLO gate: compliant pass (vehicle-log) or violation (vehicle-violation) | `entry_logs` + `captured_frames` for violations |

## 3. Hardware Architecture

### 3.1 Dual Power

```
Solar Panel 12V
      │
      ▼
PWM Solar Charge Controller ──► 12V 12Ah Sealed Lead-Acid Battery
                                    │
                                    ▼
                          LM2596 Buck Converter (12V → 5V)
                                    │
        XH-M350 Automatic Switching Module ◄── 12V 5A Wall Adapter
                                    │
                                    ▼
                             Raspberry Pi 4
```

- **Primary**: solar-charged battery. The LM2596 steps 12V down to a regulated **5.1V** for the Pi.
- **Backup**: when battery voltage drops below the XH-M350 threshold, the module switches to the 12V wall adapter automatically (no Pi involvement needed).
- **Optional monitoring**: an INA219 voltage/current sensor (I2C) lets the Pi log battery voltage, so the dashboard/defense can show battery level charts.
- **Green LED indicator**: connected to a GPIO pin — ON when the kiosk software is healthy (heartbeat).

### 3.2 Dual Connectivity

- **Primary**: Wi-Fi (network SSID/password in `connectivity.json`).
- **Backup**: FS-MCore A7670C 4G LTE module (Smart SIM) over USB serial using AT commands (`ppp` dial-up).
- The connectivity manager:
  1. Pings the website `/api/sync/health` every 30 seconds.
  2. If Wi-Fi fails N times in a row → dials the 4G PPP connection.
  3. Keeps testing Wi-Fi in the background; when it recovers → drops 4G, returns to Wi-Fi.
- All sync traffic goes through whichever interface is active.

### 3.3 Database Synchronization (offline-first)

The Pi does **not** mirror the whole MySQL database. It keeps a small **local SQLite cache** + a **pending queue**:

| SQLite table | Purpose |
|---|---|
| `students` | sr_code, name, department, photo URL, expiration_date, is_active — used to verify QR and show info offline |
| `vehicles` | user_id ↔ sr_code, sticker_number, plate_number, vehicle_type, valid_until |
| `pending_entries` | scans made while offline; uploaded later when connectivity returns |

**Scan flow (offline-capable):**
1. GM67 scans the QR → Pi decrypts payload (`sr_code|sticker_number`).
2. Pi looks up the student in **local SQLite** (no internet needed).
3. If found + valid → show details on LCD.
4. Write an entry to `pending_entries`.
5. Sync worker tries to upload; on success the pending row is removed.

**Sync flow (when connected):**
- **Push**: `POST /api/sync/entries` with all pending entries (batched). The website creates `entry_records` + `entry_logs` with `source='api'` and the original timestamps.
- **Pull**: `GET /api/sync/data?since=<last_sync_at>` returns users + vehicles + guest slots changed since the Pi's last sync (using `updated_at` timestamps). The Pi upserts them into SQLite.

**Why this is safe**: the Pi only *writes* entries; admins only change student data. No conflict resolution needed. Entries are appended with their original timestamps, so Manage Records stays chronological.

## 4. YOLO Vehicle Detection

- Handled by the bundled **LAGDA-YOLO** project inside the kiosk folder: `pi-kiosk/LAGDA-YOLO` (copied to the Pi together with the kiosk — see `pi-kiosk/LAGDA-YOLO/README.md` / `SETUP_PI.md`).
- Model: **YOLOv8n** (NCNN export for ARM) running on the Pi CPU with a **virtual entry/exit line** tracking system (position-based session matching, no license-plate recognition).
- Session flow:
  1. Object crosses the **entry line** (left 20% of frame) → session created → `GET /api/student/recent-scans` checked.
  2. Object crosses the **exit line** (right 50% of frame) → session evaluated:
     - **COMPLIANT** (QR scanned in the last minute) → `POST /api/student/vehicle-log`.
     - **VIOLATION** (no scan) → buzzer/beep, clean evidence frame saved locally + `POST /api/student/vehicle-violation` (shows up in Captured Frames).
- Headless by default: heartbeat log, `status.json`, and a LAN web dashboard on port 8081.
- Systemd: `lagda-yolo.service` installed by `scripts/install-service.sh`.

## 5. Setup

### 5.1 Website
```
composer run setup     # install deps, migrate, seed guest slots, build assets
composer run dev       # dev server: artisan serve + queue + vite
composer run test      # Pest test suite
```

> **IMPORTANT — do NOT regenerate the app key.** Copying `.env.example` or running `php artisan key:generate` will make every stored QR code undecryptable. Always reuse the original `.env` file (shared with groupmates) so `APP_KEY` stays the same.

### 5.2 Raspberry Pi kiosk
The kiosk is **self-contained in `pi-kiosk/`** (a future standalone repo — copy the whole folder to the Pi). Everything (detection + scanning + sync + connectivity) starts with **one command**:

- `bash run.sh` (foreground, Ctrl+C stops all) or `bash run.sh -b` + `bash stop.sh` (background).
- On the laptop for testing: `.\run.ps1` / `.\stop.ps1`.
- Auto-start on boot: the combined `pi-kiosk/lagda-kiosk.service` runs the whole kiosk as a single systemd unit.

See `pi-kiosk/README.md` for full setup: dependencies, `settings.json`, `LAGDA_APP_KEY`, and first boot. The YOLO detector is bundled in `pi-kiosk/LAGDA-YOLO` (installable via its `scripts/install-service.sh` if you prefer it as its own unit).

## 6. Deployment Checklist (Hostinger)

- [ ] Upload Laravel app; `storage` symlink configured; `.env` with the **same APP_KEY** as dev.
- [ ] Set `YOLO_TOKEN` in `.env`; give the same value to the Pi kiosk.
- [ ] MySQL database created; `php artisan migrate --force` + `db:seed --class=GuestSlotSeeder`.
- [ ] Enable HTTPS (Laravel API should be served over TLS so camera/HTTPS features work).
- [ ] Point the Pi's `BASE_URL` to the HTTPS site URL.
