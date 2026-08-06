# =============================================================================
# LAGDA-YOLO: APP — ang PANGUNAHING program ng gate detection camera.
# Ito ang pinapatakbo ng run.sh / systemd service. Ang ginagawa nito:
#   1. Buksan ang camera (Raspberry Pi camera o webcam sa Windows)
#   2. Patakbuhin ang YOLO object detection sa bawat frame
#   3. Subaybayan ang mga sasakyang tumatawid sa entry/exit line
#   4. I-check sa Laravel API kung may QR scan na nangyari (via api_client)
#   5. Mag-record ng COMPLIANT o VIOLATION pass, mag-beep ang buzzer
# =============================================================================
from __future__ import annotations
# Enables modern type hints (e.g. `str | Path`) even on older Python versions
# by postponing evaluation of annotations.

import logging
# Standard logging module – used to print status messages to the console.

import os
# Gives access to environment variables (e.g. DISPLAY on Linux/Pi).

import threading
# Runs slow API calls / beeps in the background so the video loop
# never freezes while waiting on the network or sound card.

import time
# Used to pace the frame loop to the configured target FPS.

import sys
# Provides OS-level info (e.g. `sys.platform`) so we can detect Windows vs Linux.

from datetime import datetime, timezone, timedelta
# datetime  – builds the current time for API timestamps.
# timezone  – creates the Philippines timezone (UTC+8).
# timedelta – lets us shift UTC by 8 hours.

from pathlib import Path
# Object-oriented path handling (works on both Windows `\` and Linux `/`).

from typing import Any
# `Any` lets us type values whose exact type is unknown (e.g. YAML-loaded config).

import cv2
# OpenCV – handles camera capture, image drawing, and the preview window.

try:
    from picamera2 import Picamera2
    _HAS_PICAMERA2 = True
except ImportError:
    _HAS_PICAMERA2 = False

import numpy as np
# Numerical array library. OpenCV images are numpy arrays under the hood.

import yaml
# Parses `config.yaml` into a Python dictionary.

from ultralytics import YOLO
# YOLOv8 wrapper – loads the pretrained model and runs object detection.

from .api_client import VehicleApiClient
# Our HTTP client that talks to the LAGDA Laravel API.

from .local_scan_provider import LocalScanProvider
# Fast local check for recent QR scans (reads the kiosk's SQLite cache).

from .buzzer_service import BuzzerService
# GPIO buzzer controller (Raspberry Pi). Safe no-op on Windows.

from .evidence import EvidenceManager
# Saves violation frames as JPEG files locally and for API upload.

from .session_manager import Session
# Dataclass holding per-vehicle state for one gate pass.

from .status import StatusMonitor
# Live headless status: heartbeat log + status.json + web dashboard.

from .tracking import LineCrossingDetector
# Detects when a vehicle crosses the virtual entry/exit lines.

# winsound is Windows-only; falls back gracefully on Linux/Raspberry Pi.
# It plays the classic PC speaker "beep".
IS_WINDOWS = sys.platform.startswith("win")
# True when running on Windows (e.g. laptop dev machine).

if IS_WINDOWS:
    import winsound
    # Windows-only module; importing it on Linux raises ImportError.
else:
    winsound = None
    # On Linux we set it to None so the code below can check it safely.

logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(message)s")
# Configure the root logger: show time + level + message for every log call.
logger = logging.getLogger(__name__)
# Create a logger named after this module for targeted messages.

# COCO dataset class IDs treated as "vehicles" for gate detection.
# 77 (teddy bear) is included for testing with a stuffed toy.
VEHICLE_CLASSES = {2, 3, 5, 7, 77}  # car, motorcycle, bus, truck, teddy bear
# A set of YOLO class IDs. Only these objects trigger entry/exit events.


def system_beep(frequency: int = 1000, duration_ms: int = 500) -> None:
    """Emit a short PC speaker beep on Windows. No-op elsewhere (the
    Raspberry Pi uses the GPIO buzzer via BuzzerService instead)."""
    if winsound is not None:
        # Only Windows has winsound available.
        winsound.Beep(frequency, duration_ms)
        # Play a tone: frequency in Hz, duration in milliseconds.


class VehiclePassApp:
    """Main application orchestrating camera capture, YOLO inference, vehicle
    tracking, line-crossing detection, compliance evaluation, and evidence
    capture. Runs a continuous loop reading from a USB camera."""

    def __init__(self, config_path: str | Path | None = None) -> None:
        """Load config.yaml, initialise YOLO model, API client, buzzer,
        evidence manager, and per-vehicle tracking state."""
        config_path = config_path or Path(__file__).resolve().parents[2] / "config.yaml"
        # If no config path was given, point to <repo root>/config.yaml
        # (parents[2] goes up from .../vehicle_pass_detection/app.py to the repo root).
        with open(config_path, "r", encoding="utf-8") as handle:
            self.config: dict[str, Any] = yaml.safe_load(handle) or {}
        # Load the whole YAML file into a dictionary. `or {}` guards against empty files.

        self.camera_config = self.config.get("camera", {})
        # Camera settings (source, resolution, fps) from config.yaml.

        self.cam_width = int(self.camera_config.get("width", 320))
        # Capture/processing width shared by every platform so Windows and
        # Raspberry Pi run identical logic on identical frame sizes.
        self.cam_height = int(self.camera_config.get("height", 240))
        # Capture/processing height shared by every platform.
        self.target_fps = max(1, int(self.camera_config.get("fps", 10)))
        # Target frame rate. The main loop paces itself to this value so a
        # fast camera never burns CPU needlessly on a headless setup.

        self.inference_stride = max(1, int(self.camera_config.get("inference_stride", 1)))
        # Run YOLO inference every N frames. Setting this to 2+ on a slow
        # device (e.g. Raspberry Pi 4) keeps the preview responsive while
        # detections update less often. Default 1 = every frame.

        self.entry_ratio = self.config.get("zones", {}).get("entry_ratio", 0.2)
        # Position of the green entry line as a fraction of frame width (default 0.2).

        self.exit_ratio = self.config.get("zones", {}).get("exit_ratio", 0.8)
        # Position of the red exit line as a fraction of frame width (default 0.8).

        model_cfg = self.config.get("model", {})
        # Model settings (name + confidence) from config.yaml.

        model_name = model_cfg.get("name", "yolov8n.pt")
        # Default model is yolov8n.pt (auto-downloaded by Ultralytics on first use).
        logger.info("Loading YOLO model: %s", model_name)
        # Log which model is being loaded for visibility.

        # Fail fast (instead of hanging on a download) when the model file is
        # missing. On a Raspberry Pi without internet, `YOLO("yolov8n.pt")`
        # would try to download and stall. If `model_name` is a local file
        # that doesn't exist, raise a clear error right away.
        if model_name.endswith(".pt") and not Path(model_name).exists():
            raise FileNotFoundError(
                f"Model file not found: {model_name}. Copy yolov8n.pt into the "
                "project folder (or set model.name in config.yaml)."
            )

        self.yolo = YOLO(model_name)
        # Load the YOLO model into memory (this may download the weights).

        self.yolo_conf = model_cfg.get("confidence", 0.45)
        # Minimum confidence threshold for a detection to be kept.

        api_cfg = self.config.get("api", {})
        # API settings (URLs, timeouts) from config.yaml.

        self.api_client = VehicleApiClient(
            base_url=api_cfg.get("base_url", "http://localhost:8000"),
            # Base URL of the Laravel server.
            attendance_path=api_cfg.get("attendance_path", "/api/student/vehicle-log"),
            # Endpoint that logs compliant vehicle passes.
            violation_path=api_cfg.get("violation_path", "/api/student/vehicle-violation"),
            # Endpoint that reports violations with evidence.
            scan_path=api_cfg.get("scan_path"),
            # Endpoint that checks for a recent QR scan (configurable, optional).
            timeout_seconds=api_cfg.get("timeout_seconds", 10),
            # HTTP request timeout in seconds.
            token=api_cfg.get("token"),
            # Shared secret token required by Laravel's `yolo.token` middleware.
        )

        self.local_scan = LocalScanProvider(
            within_seconds=int(api_cfg.get("scan_window_seconds", 60)),
            # Gaano katagal ang "recent" na window (seconds) para sa local scan.
        )
        # Mabilisang LOCAL check ng recent QR scan (kiosk SQLite) — ito ang
        # unang titingnan, tapos saka ang server kung walang mahanap dito.

        ev_cfg = self.config.get("evidence", {})
        # Evidence settings from config.yaml.

        self.evidence_manager = EvidenceManager(output_dir=ev_cfg.get("output_dir"))
        # Manager that saves violation JPEGs to the configured folder.

        self.headless = self.config.get("headless", True)
        # True = no preview window (RPi/SSH). False = show OpenCV window (laptop).

        self.latest_frame: np.ndarray | None = None
        # Holds the most recent clean frame, used for evidence capture.

        buzzer_cfg = self.config.get("buzzer", {})
        # Buzzer settings (enabled flag + GPIO pin) from config.yaml.

        self.buzzer = BuzzerService(
            pin=buzzer_cfg.get("pin", 18),
            # GPIO BCM pin number for the buzzer (default 18).
            enabled=buzzer_cfg.get("enabled", False),
            # Master switch – if False all buzzer calls are no-ops.
            duration_seconds=buzzer_cfg.get("duration_seconds", 2.0),
            # Kept for backwards compatibility; not actively used.
        )

        # Per-vehicle state persisted across frames:
        #   trackers – LineCrossingDetector for each tracked object
        #   _last_positions – centre coordinates from the last frame
        #   _missed_frames – consecutive frames where object was not seen
        #   sessions – Session objects holding compliance/scan state
        self.trackers: dict[int, LineCrossingDetector] = {}
        # Maps a vehicle tracker ID -> its line-crossing detector.

        self._last_positions: dict[int, tuple[int, int]] = {}
        # Maps tracker ID -> (center_x, center_y) from the previous frame.
        # Used to match detections between frames (poor-man's tracking).

        self._missed_frames: dict[int, int] = {}
        # Maps tracker ID -> how many consecutive frames it has been missing.

        self.sessions: dict[int, Session] = {}
        # Maps tracker ID -> the active Session for its current gate pass.

        status_cfg = self.config.get("status", {})
        # Status / headless-monitoring settings from config.yaml.
        self.status = StatusMonitor(
            heartbeat_seconds=status_cfg.get("heartbeat_seconds", 5),
            web_enabled=status_cfg.get("web_enabled", True),
            web_host=status_cfg.get("web_host", "0.0.0.0"),
            web_port=status_cfg.get("web_port", 8081),
            file_path=status_cfg.get("file_path", "status.json"),
        )
        # Built-in visibility when running headless: a periodic heartbeat log,
        # a status.json file, and an optional LAN web dashboard.
        self.status.set_info(
            model=model_name,
            confidence=self.yolo_conf,
            camera_source=self.camera_config.get("source", 0),
            camera_size=f"{self.cam_width}x{self.cam_height}",
            resize_width=self.camera_config.get("resize_width", 320),
            inference_stride=self.inference_stride,
            target_fps=self.target_fps,
            headless=self.headless,
            api_base_url=api_cfg.get("base_url", "http://localhost:8000"),
            entry_ratio=self.entry_ratio,
            exit_ratio=self.exit_ratio,
        )
        self.status.health_check = self._api_health_check
        # Every heartbeat, ping the Laravel API so the dashboard shows whether
        # YOLO is actually integrated/reachable even with zero vehicle events.

    def _api_health_check(self) -> None:
        """Lightweight connectivity probe run from the status heartbeat thread."""
        try:
            http_status = self.api_client.ping()
            self.status.record_api(
                ok=http_status is not None and http_status == 200,
                http_status=http_status,
                operation="ping",
            )
        except Exception:
            self.status.record_api(ok=False, http_status=None, operation="ping")

    def run_stream(self, source: int | str | None = None, show_window: bool | None = None) -> None:
        """Main loop: capture frames, run YOLO, track vehicles, detect
        line crossings, handle sessions, and display/show the preview window."""
        source = source if source is not None else self.camera_config.get("source", 0)
        # Camera source: either passed in, or taken from config (0 = default webcam).

        width = self.cam_width
        # Requested capture width (same value on every platform).
        height = self.cam_height
        # Requested capture height.

        use_picamera = not IS_WINDOWS and _HAS_PICAMERA2
        # Use picamera2 on Raspberry Pi when available.

        picam = None
        cap = None
        if use_picamera:
            picam = Picamera2()
            try:
                picam_config = picam.create_still_configuration(
                    main={"size": (width, height), "format": "RGB888"},
                    controls={"FrameDurationLimits": (int(1e6 / self.target_fps), int(1e6 / self.target_fps))},
                )
            except Exception:
                picam_config = picam.create_still_configuration(
                    main={"size": (width, height), "format": "RGB888"}
                )
            picam.configure(picam_config)
            picam.start()
            logger.info("Camera opened via picamera2 (%dx%d @%dfps)", width, height, self.target_fps)
        else:
            backend = cv2.CAP_DSHOW if IS_WINDOWS else cv2.CAP_V4L2
            # Windows uses the DirectShow backend, Linux/Pi uses V4L2.
            cap = cv2.VideoCapture(source, backend)
            if not cap.isOpened():
                raise RuntimeError(f"Unable to open camera source: {source}")
            # Ask the camera for the SAME low resolution / fps on every platform.
            # Cameras that ignore the request are normalized later by resizing,
            # so downstream logic always sees identical frame dimensions.
            cap.set(cv2.CAP_PROP_FRAME_WIDTH, width)
            cap.set(cv2.CAP_PROP_FRAME_HEIGHT, height)
            cap.set(cv2.CAP_PROP_FPS, self.target_fps)
            cap.set(cv2.CAP_PROP_BUFFERSIZE, 1)

        show_window = not self.headless if show_window is None else show_window
        # Show the preview window unless headless mode is enabled in config.
        if show_window and not IS_WINDOWS and not os.environ.get("DISPLAY"):
            # No graphical display available (e.g. Pi accessed over SSH).
            # Trying to open a window here would fail or hang.
            logger.warning("No DISPLAY available — forcing headless mode")
            show_window = False
            # Run without a preview window instead of crashing.
        window_name = "Vehicle Pass Detection"
        # Title of the OpenCV preview window.
        if show_window:
            cv2.namedWindow(window_name, cv2.WINDOW_NORMAL)
            # Create a resizable window up front so it appears immediately.

        logger.info("Starting live stream from source %s", source)
        # Log the start of the video loop.
        infer_width = self.camera_config.get("resize_width", 320)
        # Width used for YOLO inference. Smaller = faster but less accurate.
        frame_index = 0
        # Frame counter used to decide when to run YOLO (see inference_stride).
        self.status.start()
        # Start the heartbeat log / status.json / web dashboard threads.
        frame_period = 1.0 / self.target_fps
        # Seconds per frame at the configured target FPS (pacing budget).
        try:
            while True:
                # --- Infinite capture loop (breaks on 'q' or error). ---
                frame_start = time.time()
                # Timestamp used to pace the loop to the target FPS.
                if use_picamera:
                    frame = picam.capture_array()
                    frame = cv2.cvtColor(frame, cv2.COLOR_RGB2BGR)
                    ok = True
                else:
                    ok, frame = cap.read()
                # Read the next frame. `ok` is False when the camera fails.
                if not ok:
                    logger.warning("Failed to read frame from camera source %s", source)
                    break
                    # Stop the loop if we can no longer read frames.

                frame_index += 1
                # Count every captured frame.

                # Normalize the frame to the configured size so Windows and the
                # Pi feed identical dimensions into tracking/status logic even
                # when the camera driver ignores the requested resolution.
                if frame.shape[1] != width or frame.shape[0] != height:
                    frame = cv2.resize(frame, (width, height))
                    # Resize to the shared processing resolution.

                # Save a clean copy of the raw frame for evidence capture
                self.latest_frame = frame.copy()
                # This copy has no drawings, so evidence images are unannotated.

                h, w = frame.shape[:2]
                # Get the frame's height and width (shape = (h, w, channels)).

                # ---- Run YOLO only every `inference_stride` frames ----
                # Skipping frames on a slow device (Pi 4) keeps the preview
                # window responsive instead of freezing while CPU is busy.
                should_process = frame_index % self.inference_stride == 0
                # True on frames where we run detection/tracking.

                # ---- Downscale frame for faster YOLO inference ----
                infer_scale = infer_width / w
                # Ratio between inference width and full frame width.
                infer_height = int(h * infer_scale)
                # Keep aspect ratio when resizing the height.
                infer_ms = None
                # Inference duration for this frame (only set when YOLO runs).
                if should_process:
                    # Only run the expensive inference on scheduled frames.
                    small = cv2.resize(frame, (infer_width, infer_height))
                    # Downscale the frame to speed up detection.
                    t_infer = time.time()
                    results = self.yolo(small, conf=self.yolo_conf, verbose=False)
                    # Run YOLO on the small frame. `verbose=False` hides per-run noise.
                    infer_ms = (time.time() - t_infer) * 1000.0
                    # Record how long inference took (for the status dashboard).
                    dets = results[0].boxes
                    # Extract the detected bounding boxes from the first image result.
                else:
                    dets = None
                    # Skipped frame -> no new detections this round.

                # ---- Draw entry/exit lines ----
                entry_x = int(w * self.entry_ratio)
                # X position of the green entry line in full-resolution pixels.
                exit_x = int(w * self.exit_ratio)
                # X position of the red exit line.
                cv2.line(frame, (entry_x, 0), (entry_x, h), (0, 255, 0), 2)
                # Draw the green (0,255,0) vertical entry line.
                cv2.line(frame, (exit_x, 0), (exit_x, h), (0, 0, 255), 2)
                # Draw the red (0,0,255) vertical exit line.

                active_ids = set()
                # Trackers seen this frame. Used later to count missed frames.
                det_count = 0
                # Number of unique vehicles detected this frame (for status).
                if dets is not None and len(dets) > 0:
                    # Only proceed if YOLO returned at least one detection.
                    detected_labels = []
                    # Human-readable labels for logging detected objects.
                    vehicle_boxes: list[tuple[int, int, int, int, int, int, float]] = []
                    # Collects (center_x, center_y, x1, y1, x2, y2, conf) for
                    # vehicle objects. Full box is kept so we can deduplicate
                    # overlapping detections of the same object.

                    for box, cls_id, conf in zip(dets.xyxy, dets.cls, dets.conf):
                        # Iterate over every box alongside its class id and confidence.
                        cls_id = int(cls_id.item())
                        # Convert the class tensor to a plain Python int.
                        label = self.yolo.names[cls_id]
                        # Map class id -> human readable name (e.g. "car").
                        x1, y1, x2, y2 = map(int, box.tolist())
                        # Unpack the bounding box corners (top-left, bottom-right).
                        # Scale bounding box back from inference resolution to original
                        x1 = int(x1 / infer_scale)
                        y1 = int(y1 / infer_scale)
                        x2 = int(x2 / infer_scale)
                        y2 = int(y2 / infer_scale)
                        # Multiply back to full frame coordinates (divide by scale).
                        center_x = (x1 + x2) // 2
                        # Horizontal center of the box (integer division).
                        center_y = (y1 + y2) // 2
                        # Vertical center of the box.
                        is_vehicle = cls_id in VEHICLE_CLASSES
                        # Is this detected object one of our "vehicle" classes?
                        color = (0, 255, 0) if is_vehicle else (0, 165, 255)
                        # Green box for vehicles, orange for everything else.
                        cv2.rectangle(frame, (x1, y1), (x2, y2), color, 2)
                        # Draw the bounding box on the preview frame.
                        cv2.putText(frame, f"{label} {conf:.2f}", (x1, y1 - 10), cv2.FONT_HERSHEY_SIMPLEX, 0.5, color, 2)
                        # Draw the class name and confidence above the box.
                        detected_labels.append(f"{label} {conf:.2f}")
                        # Remember this label for the log line below.

                        if is_vehicle:
                            vehicle_boxes.append((center_x, center_y, x1, y1, x2, y2, float(conf)))
                            # Only vehicles participate in line-crossing logic.
                            # Full box + confidence lets us merge duplicate boxes.

                    # ---- Deduplicate overlapping boxes (one object = one box) ----
                    # YOLO sometimes fires 2+ boxes for the same object (e.g. a
                    # teddy bear's head and body). Keep only boxes that do NOT
                    # heavily overlap a box we already kept.
                    kept_boxes: list[tuple[int, int, int, int, int, int, float]] = []
                    # Boxes we decided to keep this frame.
                    for vb in vehicle_boxes:
                        # For each candidate vehicle box:
                        _, _, vx1, vy1, vx2, vy2, _ = vb
                        # Unpack its corners.
                        duplicate = False
                        # Assume unique until proven otherwise.
                        for kb in kept_boxes:
                            # Compare against boxes already kept.
                            _, _, kx1, ky1, kx2, ky2, _ = kb
                            # Unpack the kept box's corners.
                            ix1 = max(vx1, kx1)
                            iy1 = max(vy1, ky1)
                            ix2 = min(vx2, kx2)
                            iy2 = min(vy2, ky2)
                            # Compute the intersection rectangle corners.
                            inter = max(0, ix2 - ix1) * max(0, iy2 - iy1)
                            # Intersection area (0 when the boxes don't overlap).
                            area_v = max(1, (vx2 - vx1) * (vy2 - vy1))
                            # Area of the new box (min 1 avoids divide-by-zero).
                            if inter / area_v > 0.5:
                                duplicate = True
                                # Over 50% of the new box is inside an existing one
                                # -> it's a duplicate detection of the same object.
                                break
                        if not duplicate:
                            kept_boxes.append(vb)
                            # Only unique objects proceed to tracking.

                    det_count = len(kept_boxes)
                    # Unique vehicles seen this frame (reported in status).

                    # Down-project kept boxes to the (center_x, center_y, x1, y1) list.
                    vehicle_centers = [(cx, cy, x1, y1) for cx, cy, x1, y1, _, _, _ in kept_boxes]
                    # Feed only unique vehicles into the matching logic below.

                    # ---- Position-based ID matching ----
                    # Match each detected vehicle to the closest known tracker
                    # from the previous frame. The threshold scales with the frame
                    # width (25%) so fast-moving objects are less likely to get a
                    # new ID. Detections beyond that threshold receive a fresh ID.
                    match_dist = max(50, int(0.25 * w))
                    # Match distance = 25% of frame width (min 50px).
                    matched = set()
                    # IDs already matched this frame, so one detection = one tracker.
                    for center_x, center_y, x1, y1 in vehicle_centers:
                        # For each detected vehicle centre in this frame:
                        best_id = None
                        # The tracker ID we'll match (None if brand new).
                        best_dist = match_dist
                        # Maximum matching distance (scaled to frame width).
                        entry_x_val = int(w * self.entry_ratio)
                        # Green line X (used only for this log line).
                        exit_x_val = int(w * self.exit_ratio)
                        # Red line X (used only for this log line).
                        logger.debug("Vehicle center_x=%d entry_x=%d exit_x=%d", center_x, entry_x_val, exit_x_val)
                        # Log the vehicle position relative to the lines (DEBUG, per-frame).
                        for tid, (lx, ly) in self._last_positions.items():
                            # Loop over all known trackers from the previous frame.
                            if tid in matched:
                                continue
                                # Skip trackers that were already matched this frame.
                            dist = ((center_x - lx) ** 2 + (center_y - ly) ** 2) ** 0.5
                            # Euclidean distance between current detection and last known position.
                            if dist < best_dist:
                                best_dist = dist
                                # Remember the new (smaller) best distance.
                                best_id = tid
                                # And the tracker it belongs to.

                        if best_id is not None:
                            track_id = best_id
                            # Reuse the existing tracker ID (same vehicle continuing).
                            matched.add(track_id)
                            # Mark it as matched so it isn't reused by another box.
                            self._last_positions[track_id] = (center_x, center_y)
                            # Update its last known position.
                        else:
                            track_id = max(self.trackers.keys(), default=0) + 1
                            # New tracker: next unused integer ID.
                            self._last_positions[track_id] = (center_x, center_y)
                            # Record its starting position.

                        active_ids.add(track_id)
                        # Remember that this tracker was seen this frame.
                        label_display = f" #{track_id}"
                        # Short label showing the tracker number.
                        cv2.putText(frame, label_display, (x1, y1 - 25), cv2.FONT_HERSHEY_SIMPLEX, 0.5, (0, 255, 0), 2)
                        # Draw the tracker ID above the box.

                        event_status = self._update_vehicle(track_id, center_x, w)
                        # Check entry/exit line crossings for this vehicle.
                        if event_status == "ENTRY":
                            cv2.putText(frame, "ENTRY", (x1, y1 - 40), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (0, 255, 0), 2)
                            # Show a green "ENTRY" tag on the preview.
                        elif event_status == "EXIT":
                            cv2.putText(frame, "EXIT", (x1, y1 - 40), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (0, 0, 255), 2)
                            # Show a red "EXIT" tag on the preview.

                    if detected_labels:
                        logger.debug("Detected: %s", ", ".join(detected_labels))
                        # Log what YOLO found this frame (DEBUG to avoid console flooding).

                # ---- Tracker cleanup ----
                # Increment missed-frame counter for IDs not seen this frame.
                # Purge trackers that have been missing for >30 frames (~2 s).
                # Only runs on frames where we actually processed detections
                # (skipped frames must not age the trackers or they would be
                # purged while still on screen).
                if should_process:
                    for tid in list(self.trackers.keys()):
                        # Iterate over a snapshot of IDs (we may delete while looping).
                        if tid not in active_ids:
                            self._missed_frames[tid] = self._missed_frames.get(tid, 0) + 1
                            # Not seen this frame -> count one more missed frame.
                        else:
                            self._missed_frames[tid] = 0
                            # Seen this frame -> reset the missed counter.

                    for tid in list(self.trackers.keys()):
                        # Second pass: remove trackers that disappeared for too long.
                        if self._missed_frames.get(tid, 0) > 30:
                            # Gone for more than 30 frames (~2s at ~15fps).
                            del self.trackers[tid]
                            # Drop the line-crossing detector.
                            self._last_positions.pop(tid, None)
                            # Drop the position.
                            self._missed_frames.pop(tid, None)
                            # Drop the missed counter.
                            self.sessions.pop(tid, None)
                            # Drop any pending session (vehicle left before exiting).

                num_active = len(self.trackers)
                # Count how many vehicles are currently being tracked.
                status = f"Tracking {num_active} vehicle(s)" if num_active else "IDLE"
                # Status text: "Tracking N vehicle(s)" or "IDLE" when empty.
                cv2.putText(frame, status, (10, 30), cv2.FONT_HERSHEY_SIMPLEX, 0.8, (255, 255, 255), 2)
                # Draw the status at the top-left of the preview.
                cv2.putText(frame, "Press q to quit", (10, h - 20), cv2.FONT_HERSHEY_SIMPLEX, 0.6, (255, 255, 255), 2)
                # Hint text at the bottom-left.

                # Feed live counters to the status monitor (heartbeat + dashboard).
                self.status.record_frame(
                    processed=should_process,
                    detections=det_count,
                    infer_ms=infer_ms,
                )
                # Update per-frame counters for the headless status display.
                self.status.set_tracked(num_active)
                # Publish how many vehicles are currently tracked.
                self.status.set_sessions(len(self.sessions))
                # Publish how many sessions are in progress.
                self.status.tick()
                # Recompute the rolling FPS estimate.

                if show_window:
                    cv2.imshow(window_name, frame)
                    # Render the annotated frame in the preview window.
                    key = cv2.waitKey(1) & 0xFF
                    # Wait 1ms for a keypress; &0xFF keeps the low byte.
                    if key == ord("q"):
                        break
                        # Quit when the user presses 'q'.
                    if cv2.getWindowProperty(window_name, cv2.WND_PROP_VISIBLE) < 1:
                        break
                        # Also quit if the window was closed (X button).

                # Pace the loop to the configured target FPS. Without this the
                # headless loop would spin as fast as the camera allows, burning
                # CPU and adding lag. Sleeping here keeps Windows and the Pi at
                # the same, low, predictable frame rate.
                elapsed = time.time() - frame_start
                # How long this iteration took.
                if elapsed < frame_period:
                    time.sleep(frame_period - elapsed)
                    # Sleep the remaining budget so we hit the target FPS.
        finally:
            self.status.stop()
            # Stop the heartbeat log / status.json / web dashboard threads.
            if use_picamera and picam is not None:
                picam.stop()
            elif cap is not None:
                cap.release()
            # Release the camera so other programs can use it.
            if show_window:
                cv2.destroyAllWindows()
                # Close the preview window cleanly.

    def _check_scan_in_background(self, session: Session) -> None:
        """Query for a recent QR scan in a background thread.

        Order of checks (fastest first):
          1. LOCAL — the kiosk's SQLite cache (lagda.db). This catches scans
             done directly on the Raspberry Pi (GM67 kiosk reader) without
             any network round-trip.
          2. SERVER — the Laravel API (GET /api/student/recent-scans). This
             catches scans done on the GUARD PANEL (website browser), which
             only exist server-side.

        The video loop never blocks on these calls. When a response arrives,
        the session is updated (qr_scanned / student_id)."""
        def worker() -> None:
            # Runs on a separate thread.
            try:
                scan = None
                # Holds the scan data once found (local or server).
                if self.local_scan.available:
                    # Step 1: subukan muna ang LOCAL (fast path, no internet).
                    scan = self.local_scan.get_recent_scan()
                    # Reads + claims the newest unconsumed entry in lagda.db.

                if not scan:
                    # Step 2: walang local scan — tanungin ang SERVER.
                    # (Sumasagot ito sa mga scan na ginawa sa guard panel.)
                    scan = self.api_client.get_recent_scan()
                    # Ask the API whether a QR was scanned recently.

                if scan:
                    student_id = scan.get("student_id") or "UNKNOWN"
                    # Extract the student id from the response.
                    # `None`/empty is treated as "UNKNOWN" (no real student).
                    if student_id != "UNKNOWN":
                        # Only a scan that maps to a real student counts.
                        # The API also returns violation logs (sr_code
                        # "UNKNOWN") as "recent scans"; those must NOT make
                        # the vehicle compliant — they should be a violation.
                        session.qr_scanned = True
                        # Remember that a valid QR scan exists.
                        session.student_id = student_id
                        # Attach the student id to the session.
                        logger.info("Vehicle #%d recent scan for %s", session.track_id, student_id)
                    else:
                        logger.info("Vehicle #%d recent scan has no student id — treating as no scan", session.track_id)
                        # A "scan" without a real student is really a leftover
                        # violation log -> treat it as if nothing was scanned.
                else:
                    logger.info("Vehicle #%d no recent scan", session.track_id)
            except Exception:
                # Never let an API error crash the worker thread.
                logger.exception("Background scan check failed for vehicle #%d", session.track_id)

        threading.Thread(target=worker, daemon=True).start()
        # Fire-and-forget: the thread updates the session when it's done.

    def _update_vehicle(self, track_id: int, center_x: float, frame_width: int) -> str | None:
        """Check whether the vehicle has crossed the entry or exit line this
        frame. On entry: creates a Session and pings the API for a recent QR
        scan. On exit: evaluates compliance and delegates to
        _handle_session_result."""
        entry_line = self.entry_ratio * frame_width
        # X pixel position of the green entry line.
        exit_line = self.exit_ratio * frame_width
        # X pixel position of the red exit line.

        if track_id not in self.trackers:
            # First time we see this tracker ID -> create fresh state.
            self.trackers[track_id] = LineCrossingDetector(
                entry_ratio=self.entry_ratio, exit_ratio=self.exit_ratio,
            )
            # New detector with our zone ratios.
            if entry_line < center_x <= exit_line:
                # Vehicle first appears INSIDE the gate zone (between the lines).
                self.trackers[track_id]._entered = True
                # Treat it as already entered (it's already past the green line).
                session = Session(track_id=track_id, entry_x=center_x)
                # Create a session for this pass.
                self.sessions[track_id] = session
                # Store it by tracker ID.
                self._check_scan_in_background(session)
                # Check for a recent QR scan in a background thread (no freeze).
                self.status.record_event("ENTRY", track_id, detail="spawned in zone")
                # Publish the entry event on the status dashboard.

        tracker = self.trackers[track_id]
        # Grab the detector for this vehicle.
        logger.debug("Vehicle #%d: center_x=%.0f entry=%.0f exit=%.0f entered=%s crossed=%s",
                     track_id, center_x, entry_line, exit_line, tracker._entered, tracker._crossed_exit)
        # Verbose per-vehicle log (DEBUG so it doesn't flood the console every frame).

        if center_x <= entry_line and not tracker._entered:
            # Vehicle crossed the green line and hasn't entered yet.
            tracker._entered = True
            # Mark that entry happened.
            session = Session(track_id=track_id, entry_x=center_x)
            # Create a new session for this vehicle pass.
            self.sessions[track_id] = session
            # Store the session keyed by tracker ID.
            self._check_scan_in_background(session)
            # Check for a recent QR scan in a background thread (no freeze).
            logger.info("Vehicle #%d entered — checking for recent scan", track_id)
            # Confirm the entry event happened.
            self.status.record_event("ENTRY", track_id)
            # Publish the entry event on the status dashboard.
            return "ENTRY"
            # Tell the caller an entry event just happened.

        if tracker._entered and center_x >= exit_line and not tracker._crossed_exit:
            # Vehicle already entered AND now crossed the red exit line.
            tracker._crossed_exit = True
            # Mark the exit as done so it only fires once.
            session = self.sessions.pop(track_id, None)
            # Remove and retrieve the vehicle's session.
            if session is not None:
                # A session existed (entry happened) -> evaluate it.
                if session.qr_scanned:
                    session.status = "COMPLIANT"
                    # QR was scanned -> compliant pass.
                else:
                    session.status = "VIOLATION"
                    # No QR scan -> violation.
                logger.info("Vehicle #%d exited — status: %s", track_id, session.status)
                # Log the outcome.
                self.status.record_event("EXIT", track_id, detail=session.status)
                # Publish the exit + outcome on the status dashboard.
                self.status.record_outcome(session.status)
                # Tally compliant/violation counts for the dashboard.
                self._handle_session_result(session)
                # Take the appropriate action (API call / beep / evidence).
                return "EXIT"
                # Tell the caller an exit event just happened.

        return None
        # No line was crossed this frame.

    def _handle_session_result(self, session: Session) -> None:
        """Take action based on the final session status. Runs the beep,
        evidence saving and API calls on a background thread so the video
        loop never freezes while doing I/O:
        - COMPLIANT → POST attendance to Laravel
        - VIOLATION → beep, save evidence frame, POST violation to Laravel"""
        evidence_frame = None
        # Snapshot the latest frame now (before the thread starts) so the
        # evidence image can't be overwritten by the running loop later.
        if self.latest_frame is not None:
            # Only copy if we actually have a frame.
            evidence_frame = self.latest_frame.copy()
            # Deep-copy it so later frames don't mutate our evidence.

        def worker() -> None:
            # Runs on a separate thread to avoid blocking the camera loop.
            try:
                ph_tz = timezone(timedelta(hours=8))
                # Philippines timezone = UTC+8.
                timestamp = datetime.now(ph_tz).strftime("%Y-%m-%dT%H:%M:%S+08:00")
                # Current PH time formatted as an ISO-ish string with +08:00 offset.

                student_id = session.student_id
                # The student associated with this session (None if no QR scan).

                if session.status == "COMPLIANT":
                    # Compliant pass -> log attendance to the Laravel API.
                    response = self.api_client.post_attendance(
                        plate_number="UNKNOWN", timestamp=timestamp, student_id=student_id,
                    )
                    # plate is "UNKNOWN" because there's no license-plate recognition.
                    self.status.record_api(
                        ok=response is not None,
                        http_status=getattr(response, "status_code", None),
                        operation="attendance",
                    )
                    # Publish whether the Laravel API accepted the log.

                elif session.status == "VIOLATION":
                    # Violation pass -> beep, save evidence, then report it.
                    logger.warning("Violation detected — saving evidence for vehicle #%d", session.track_id)
                    # Warning-level log for visibility.
                    system_beep(1000, 500)
                    # PC speaker beep (Windows only; no-op on Linux).
                    self.buzzer.trigger_multiple(times=3)
                    # GPIO buzzer beeps 3x on the Pi (if enabled in config).
                    if evidence_frame is not None:
                        # Only save evidence if we have a clean frame to save.
                        evidence_path = self.evidence_manager.save_frame(
                            evidence_frame, prefix=f"violation_{session.track_id}")
                        # Write the frame to disk (returns the file path).
                        response = self.api_client.post_violation(
                            plate_number="UNKNOWN", timestamp=timestamp,
                            evidence_path=evidence_path, student_id=student_id,
                        )
                        # Upload the violation + evidence image to the Laravel API.
                        self.status.record_api(
                            ok=response is not None,
                            http_status=getattr(response, "status_code", None),
                            operation="violation",
                        )
                        # Publish whether the violation was accepted by Laravel.
            except Exception:
                # Never let a network/disk error crash the worker thread.
                logger.exception("Failed to handle result for vehicle #%d", session.track_id)

        threading.Thread(target=worker, daemon=True).start()
        # Fire-and-forget the whole result-handling pipeline.


if __name__ == "__main__":
    # Entry point when run as `python -m src.vehicle_pass_detection.app`.
    app = VehiclePassApp()
    # Load config + model + all services.
    logger.info("Vehicle pass detection app initialized")
    # Confirm startup.
    app.run_stream()
    # Start the camera loop.
