# LAGDA Raspberry Pi Kiosk

Raspberry Pi 4 ("gate kiosk") software for the LAGDA capstone. Runs offline
QR verification, a sync worker, and dual Wi‑Fi/4G connectivity. Vehicle
detection is handled by the bundled **LAGDA-YOLO** project in this same folder,
so the whole kiosk is self-contained for copying to the Pi.

## Layout (everything in one folder)

```
pi-kiosk/                 <- copy this whole folder to the Pi
├── run.sh                ONE-COMMAND launcher (Pi/Linux)
├── stop.sh               stop background services (Pi/Linux)
├── run.ps1               launcher (Windows, for testing on the laptop)
├── stop.ps1              stop background services (Windows)
├── lagda-kiosk.service   optional single systemd unit for auto-start
├── scanner.py            QR scan offline-first flow
├── local_db.py           SQLite cache + offline pending queue
├── qr_verify.py          offline QR decryption
├── sync_worker.py        push pending entries + pull students/vehicles
├── connectivity.py       Wi-Fi <-> 4G failover
├── lcd.py                7" DSI display UI (photo + name + sticker + coding day)
├── coding_day.py         mirror of Laravel's CodingDay helper (offline)
├── client.py             HTTP client for website API
├── gm67_driver.py        GM67 barcode reader driver
├── requirements.txt
└── LAGDA-YOLO/           bundled vehicle detection project (its own README)
```

To deploy on the Pi, copy the **entire** `pi-kiosk` folder (this is prepared as
a future standalone git repo — `.gitignore` excludes caches, venv, and runtime
files like `lagda.db`/`LAGDA-YOLO/config.yaml`).

## One command runs everything

Everything (YOLO gate + GM67 scanner + sync worker + connectivity) starts from
a single launcher so the Pi needs no per-service juggling:

```bash
cd pi-kiosk
bash run.sh           # foreground: runs all services, Ctrl+C stops all
bash run.sh -b        # background (detached), then: bash stop.sh
```

- Logs: `logs/<service>.log` (one per service).
- **Auto-start on boot**: install the combined unit so one systemd service
  runs the whole kiosk:

  ```bash
  sudo cp lagda-kiosk.service /etc/systemd/system/
  sudo systemctl daemon-reload
  sudo systemctl enable --now lagda-kiosk
  journalctl -u lagda-kiosk -f     # all logs in one place
  ```

- Windows laptop (for testing): `.\run.ps1` / `.\stop.ps1` (uses
  `LAGDA-YOLO\venv\Scripts\python.exe` when present).
- Per-service systemd units are also available above (scanner/sync/connectivity)
  if you prefer running them individually instead of the combined unit.

## Hardware

| Component             | Purpose                                   |
|-----------------------|-------------------------------------------|
| Raspberry Pi 4        | Main compute                              |
| 7" DSI TFT LCD        | Gate display                              |
| GM67 barcode reader   | Scans student/guest QR (USB HID)          |
| USB webcam            | Vehicle detection for LAGDA-YOLO          |
| FS-MCore-A7670C 4G    | LTE fallback connectivity (Smart SIM)     |
| Solar + SLA + units   | 12 V solar -> battery -> buck -> 5 V Pi   |
| XH-M350               | Auto-switches Pi to AC when battery low   |

## Files

- `local_db.py` — SQLite cache (`lagda.db`) + offline pending-entries queue
- `qr_verify.py` — offline QR decryption (needs `LAGDA_APP_KEY`)
- `scanner.py` — main entry: GM67 → local/online verify → LCD + queue
- `gm67_driver.py` — serial bridge for the GM67 reader
- `lcd.py` — tkinter fullscreen UI on the 7" display (shows profile photo, name, sticker number, coding day)
- `coding_day.py` — same coding-day logic as Laravel `CodingDay.php`, so the LCD shows the right day offline
- `client.py` — HTTP client for the website API
- `sync_worker.py` — push pending entries + pull incremental students/vehicles
- `connectivity.py` — Wi‑Fi ⇄ 4G failover

## Setup (on the Pi)

First install the bundled YOLO project (`LAGDA-YOLO/SETUP_PI.md`), then this
kiosk:

```bash
cd /home/pi/lagda/pi-kiosk   # wherever you copied the folder
pip install -r requirements.txt
sudo apt install python3-serial
```

Create `settings.json` (or use env vars):

```json
{
  "base_url": "https://yourhostinger-site.example",
  "yolo_token": "PUT_THE_LARAVEL_API_TOKEN_HERE"
}
```

Set the QR key (must match the website `APP_KEY`):

```bash
echo 'LAGDA_APP_KEY=base64:...' | sudo tee -a /etc/environment
```

## QR verification modes

1. **Online** — `qr_verify.py` without a key falls back to
   `POST /api/verify-qr` (needs internet).
2. **Offline** — with `LAGDA_APP_KEY` set, the Pi decrypts the QR locally
   (cryptography). This is what makes the kiosk work when the network is down.

## systemd services

The YOLO detector installs its own unit via `LAGDA-YOLO/scripts/install-service.sh`
(copies the project to `/opt/lagda-yolo`). For the kiosk scripts, copy these
units to `/etc/systemd/system/`, edit `WorkingDirectory` to the repo path, then:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now lagda-scanner lagda-sync lagda-connectivity
```

### `lagda-scanner.service`

```ini
[Unit]
Description=LAGDA gate scanner
After=network-online.target
Wants=network-online.target

[Service]
WorkingDirectory=/home/pi/lagda/pi-kiosk
ExecStart=/usr/bin/python3 /home/pi/lagda/pi-kiosk/scanner.py
Restart=always
Environment=DISPLAY=:0
Environment=GM67_PORT=/dev/ttyACM0

[Install]
WantedBy=multi-user.target
```

### `lagda-sync.service`

```ini
[Unit]
Description=LAGDA background sync worker
After=network-online.target
Wants=network-online.target

[Service]
WorkingDirectory=/home/pi/lagda/pi-kiosk
ExecStart=/usr/bin/python3 /home/pi/lagda/pi-kiosk/sync_worker.py
Restart=always

[Install]
WantedBy=multi-user.target
```

### `lagda-connectivity.service`

```ini
[Unit]
Description=LAGDA dual connectivity manager
After=network-online.target
Wants=network-online.target

[Service]
WorkingDirectory=/home/pi/lagda/pi-kiosk
ExecStart=/usr/bin/python3 /home/pi/lagda/pi-kiosk/connectivity.py
Restart=always

[Install]
WantedBy=multi-user.target
```

## 4G (FS/MAN-A7670C) setup

1. Install `ppp`:
   ```bash
   sudo apt install ppp
   ```
2. Create `/etc/ppp/peers/lagda4g`:
   ```
   /dev/ttyACM0 115200
   connect 'chat -v "" AT+CGDCONT=3,"IP","smartbro.net" OK ATDT*99# CONNECT'
   noauth
   usepeerdns
   persist
   defaultroute
   ```
3. The connectivity manager calls `pon lagda4g` / `poff` automatically.

## Offline-first behavior

- Scans are always recorded into the **local cache** (`lagda.db`) and to the
  LCD immediately.
- `sync_worker.py` uploads pending entries every 30 s when online; nothing is
  lost while offline.
- The health endpoint `/api/sync/health` is used to decide Wi‑Fi vs 4G.

## API summary (used by this kiosk)

| Method | Endpoint                    | Purpose                     |
|--------|-----------------------------|-----------------------------|
| GET    | `/api/sync/health`          | connectivity check          |
| GET    | `/api/sync/students?since=` | incremental student/vehicle pull      |
| POST   | `/api/sync/entries`         | bulk push of offline scans  |
| POST   | `/api/verify-qr`            | online QR lookup (fallback) |
| GET    | `/api/student/recent-scans` | recent un-consumed QR scan   |
| POST   | `/api/student/vehicle-log`  | compliant vehicle log        |
| POST   | `/api/student/vehicle-violation` | violation log + evidence |