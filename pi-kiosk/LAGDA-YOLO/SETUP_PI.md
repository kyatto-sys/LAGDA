# Raspberry Pi Setup Guide for LAGDA-YOLO

## Requirements

- Raspberry Pi 4 (**4GB RAM recommended** - enough for YOLOv8n) with **64-bit Raspberry Pi OS** (required for prebuilt torch wheels)
- Raspberry Pi Camera Module **or** USB webcam
- MicroSD card (16GB+) flashed with the OS
- Working internet (needed during installation and on first YOLO run)
- A laptop running the LAGDA Laravel server on the same network

> Note: RAM is NOT the bottleneck on the Pi - the CPU is. That is why the
> config uses the NCNN model, a low resolution, and an inference stride.

---

## Optional - tune performance

The default config is tuned for smooth FPS on a Pi 4. With 4GB RAM you can
improve detection quality if needed by editing `config.yaml`:

```yaml
camera:
  resize_width: 120      # 96 = faster, 120 = clearer
  inference_stride: 3    # 4 = smoother, 3 = more responsive
```

Lower `resize_width` / higher `inference_stride` = faster but less accurate.
Higher `resize_width` / lower `inference_stride` = clearer but slower.

---

## Part A - First-time setup on the Pi

1. Flash **Raspberry Pi OS (64-bit)** using Raspberry Pi Imager:
   - https://www.raspberrypi.com/software/
   - (Optional) Pre-configure WiFi, SSH, and username in the Imager settings.

2. Boot the Pi and open a terminal.

3. Enable the camera interface:
   ```bash
   sudo raspi-config
   ```
   Go to **Interface Options -> Camera -> Enable**, then reboot.

4. Update the system and install required tools:
   ```bash
   sudo apt update && sudo apt upgrade -y
   sudo apt install -y git python3-venv python3-pip
   ```

---

## Part B - Install the project

The project is bundled inside the kiosk folder (`pi-kiosk/LAGDA-YOLO`). Copy
the whole `pi-kiosk` folder to the Pi (e.g. via USB drive or `scp`), then:

```bash
cd ~/pi-kiosk/LAGDA-YOLO

python3 -m venv venv
venv/bin/pip install --upgrade pip
venv/bin/pip install -r requirements.txt
venv/bin/pip install -r requirements-pi.txt
```

> If you cloned this repo standalone instead, run `git clone https://github.com/nissycode/LAGDA_YOLO.git` before the commands above.

## Part C - Generate the NCNN model

The config uses the NCNN model (`yolov8n_ncnn_model`), which is NOT in the repo.
Generate it once on the Pi:

```bash
venv/bin/python -c "from ultralytics import YOLO; YOLO('yolov8n.pt').export(format='ncnn')"
```

This creates a `yolov8n_ncnn_model/` folder.

## Part D - Edit the config

`config.yaml` is NOT tracked by git (each machine keeps its own copy), so it
does not exist right after cloning. Create it from the template:

```bash
cp config.example.yaml config.yaml
```

Then open the config and point the API to the laptop that runs Laravel:

```bash
nano config.yaml
```

Change the `api.base_url` to the laptop's IP (find it on the laptop with `ipconfig`):

```yaml
api:
  base_url: "http://192.168.1.100:8000"   # <- laptop IP running Laravel
  token: "172038d6af4ce5b9"               # must match LAGDA/.env
```

Make sure the camera source is right:
- Raspberry Pi Camera Module -> auto-detected (picamera2)
- USB webcam -> keep `source: 0`

## Part E - Run and test

```bash
./run.sh
```

Or directly:

```bash
venv/bin/python -m src.vehicle_pass_detection.app
```

The app runs headless (no window). Watch the logs for detection and violation events.

To see live status without a display, open the dashboard from any phone/PC on
the same LAN:

- **Dashboard (HTML):** `http://<pi-ip>:8081`
- **Raw JSON:** `http://<pi-ip>:8081/status.json` (or `cat status.json` over SSH)
- **Heartbeat log:** `journalctl -u lagda-yolo -f`

It shows FPS, inference time, tracked vehicles, the last entry/exit event,
and whether the Laravel API is reachable. (Requires port 8081 open, or change
`status.web_host` to `127.0.0.1` in `config.yaml` to only allow local access.)

## Part F - Auto-start on boot

```bash
sudo bash scripts/install-service.sh
```

Managing the service:

```bash
sudo systemctl status lagda-yolo    # check status
journalctl -u lagda-yolo -f         # follow logs
sudo systemctl restart lagda-yolo   # restart
```

## Part G - Updating the app later

When your teammate pushes code changes, pull them on the Pi:

```bash
cd ~/pi-kiosk/LAGDA-YOLO
git pull
sudo systemctl restart lagda-yolo   # apply the changes
```

Your `config.yaml` will NOT be overwritten by `git pull` - it is local to the Pi.
You only need to create it once (Part D), and only re-create it if it is deleted
(`cp config.example.yaml config.yaml`).

---

## Important reminders

- The Pi and the laptop must be on the **same network**.
- On the laptop, Laravel must run with: `php artisan serve --host=0.0.0.0 --port=8000`
- Allow port 8000 in the laptop's firewall, otherwise the Pi cannot connect.
- 401 error = token mismatch. Connection timeout = laptop IP not reachable.
- The token in `config.yaml` must match `YOLO_API_TOKEN` in `LAGDA/.env`.
- `config.yaml` is local to each machine and is never overwritten by `git pull`.

## Troubleshooting

| Problem | Fix |
|---|---|
| `yolov8n_ncnn_model` not found | Run the export command in Part C |
| App crashes on model load | Make sure the 64-bit OS is installed |
| 401 errors | Tokens do not match between `config.yaml` and `.env` |
| Connection timeout | Wrong IP, firewall blocking port 8000, or different network |
| Very low FPS | Lower `resize_width` or raise `inference_stride` in `config.yaml` |
