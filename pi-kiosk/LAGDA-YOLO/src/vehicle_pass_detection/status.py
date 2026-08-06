# =============================================================================
# LAGDA-YOLO: STATUS — ang built-in na STATUS SERVER ng YOLO.
# Nagbubukas ito ng maliit na web page (http://<pi-ip>:8080/status) kung
# saan makikita ng admin kung buhay ba ang YOLO, gaano katagal nang
# tumatakbo (uptime), kung ilang sasakyan ang nakita, at iba pang stats.
# =============================================================================
from __future__ import annotations

import json
import logging
import platform
import socket
import sys
import threading
import time
from datetime import datetime
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from typing import Any, Callable, Optional

logger = logging.getLogger(__name__)


def format_uptime(seconds: float) -> str:
    seconds = int(seconds)
    hours, rem = divmod(seconds, 3600)
    minutes, secs = divmod(rem, 60)
    return f"{hours:02d}:{minutes:02d}:{secs:02d}"


def _plural(count: int, word: str) -> str:
    if count == 1:
        return f"{count} {word}"
    if word.endswith(("s", "x", "ch", "sh")):
        return f"{count} {word}es"
    if word.endswith("y") and not word.endswith(("ay", "ey", "oy", "uy")):
        return f"{count} {word[:-1]}ies"
    return f"{count} {word}s"


def _local_ip() -> str:
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
            sock.connect(("8.8.8.8", 80))
            return sock.getsockname()[0]
    except OSError:
        return "127.0.0.1"


class StatusMonitor:
    """Thread-safe live status for the headless YOLO pipeline.

    Exposes:
    - a periodic single-line heartbeat log (visible in terminal / journalctl),
    - a JSON status file that can be tailed (e.g. ``cat status.json``),
    - an optional tiny web dashboard served over the LAN so operators can
      check "is YOLO actually working?" from a phone without a display.
    """

    def __init__(self, heartbeat_seconds: float = 5.0, web_enabled: bool = True,
                 web_host: str = "0.0.0.0", web_port: int = 8081,
                 file_path: str | Path | None = None) -> None:
        self.heartbeat_seconds = max(1.0, float(heartbeat_seconds))
        self.web_enabled = bool(web_enabled)
        self.web_host = web_host
        self.web_port = int(web_port)
        self.file_path = Path(file_path) if file_path else None
        self.health_check: Optional[Callable[[], None]] = None

        self._lock = threading.Lock()
        self.started_at = time.time()

        self.frames = 0
        self.processed_frames = 0
        self.detections = 0
        self.last_detections = 0
        self.tracked = 0
        self.sessions = 0
        self.last_event: Optional[dict[str, Any]] = None
        self.infer_ms = 0.0
        self.fps = 0.0
        self.api_ok: Optional[bool] = None
        self.api_status: Optional[int] = None
        self.api_last_check: Optional[str] = None
        self.api_ok_count = 0
        self.api_fail_count = 0
        self.compliant = 0
        self.violations = 0

        self._fps_window_start = time.time()
        self._fps_window_frames = 0

        self.info: dict[str, Any] = {
            "platform": platform.platform(),
            "python": sys.version.split()[0],
            "started_at": datetime.now().isoformat(timespec="seconds"),
        }

        self._httpd: Optional[ThreadingHTTPServer] = None
        self._running = False

    def set_info(self, **kwargs: Any) -> None:
        with self._lock:
            self.info.update(kwargs)

    def record_frame(self, processed: bool = False, detections: int = 0,
                     infer_ms: Optional[float] = None) -> None:
        with self._lock:
            self.frames += 1
            if processed:
                self.processed_frames += 1
            self.detections += detections
            self.last_detections = detections
            if infer_ms is not None:
                if self.infer_ms == 0.0:
                    self.infer_ms = float(infer_ms)
                else:
                    self.infer_ms = self.infer_ms * 0.8 + float(infer_ms) * 0.2

    def set_tracked(self, count: int) -> None:
        with self._lock:
            self.tracked = int(count)

    def set_sessions(self, count: int) -> None:
        with self._lock:
            self.sessions = int(count)

    def record_event(self, kind: str, track_id: int, detail: Optional[str] = None) -> None:
        with self._lock:
            self.last_event = {
                "type": kind,
                "track_id": int(track_id),
                "detail": detail,
                "time": datetime.now().isoformat(timespec="seconds"),
            }

    def record_outcome(self, status: str) -> None:
        with self._lock:
            if status == "COMPLIANT":
                self.compliant += 1
            elif status == "VIOLATION":
                self.violations += 1

    def record_api(self, ok: bool, http_status: Optional[int] = None,
                   operation: Optional[str] = None) -> None:
        with self._lock:
            self.api_ok = bool(ok)
            self.api_status = http_status
            self.api_last_check = datetime.now().isoformat(timespec="seconds")
            if ok:
                self.api_ok_count += 1
            else:
                self.api_fail_count += 1

    def tick(self) -> None:
        with self._lock:
            now = time.time()
            elapsed = now - self._fps_window_start
            if elapsed >= 0.5:
                inst = (self.frames - self._fps_window_frames) / elapsed
                self.fps = inst if self.fps == 0.0 else self.fps * 0.7 + inst * 0.3
                self._fps_window_start = now
                self._fps_window_frames = self.frames

    def snapshot(self) -> dict[str, Any]:
        with self._lock:
            return {
                "info": dict(self.info),
                "uptime_seconds": round(time.time() - self.started_at, 1),
                "fps": round(self.fps, 2),
                "frames": self.frames,
                "processed_frames": self.processed_frames,
                "inference_ms": round(self.infer_ms, 1),
                "detections": self.detections,
                "last_detections": self.last_detections,
                "tracked_vehicles": self.tracked,
                "active_sessions": self.sessions,
                "last_event": dict(self.last_event) if self.last_event else None,
                "api": {
                    "ok": self.api_ok,
                    "status": self.api_status,
                    "last_check": self.api_last_check,
                    "ok_count": self.api_ok_count,
                    "fail_count": self.api_fail_count,
                },
                "outcomes": {"compliant": self.compliant, "violations": self.violations},
                "status_file": str(self.file_path) if self.file_path else None,
                "web": {"enabled": self.web_enabled, "port": self.web_port} if self.web_enabled else None,
            }

    def start(self) -> None:
        self._running = True
        threading.Thread(target=self._heartbeat_loop, daemon=True,
                         name="status-heartbeat").start()
        if self.web_enabled:
            self._start_web()

    def stop(self) -> None:
        self._running = False
        if self._httpd is not None:
            try:
                self._httpd.shutdown()
            except Exception:
                pass

    def _heartbeat_loop(self) -> None:
        while self._running:
            try:
                self._heartbeat()
            except Exception:
                logger.exception("Status heartbeat failed")
            time.sleep(self.heartbeat_seconds)

    def _heartbeat(self) -> None:
        if self.health_check is not None:
            try:
                self.health_check()
            except Exception:
                logger.exception("Status health check failed")
        snap = self.snapshot()
        logger.info(self._build_log_line(snap))
        if self.file_path is not None:
            self._write_file(snap)

    def _write_file(self, snap: dict[str, Any]) -> None:
        try:
            self.file_path.parent.mkdir(parents=True, exist_ok=True)
            tmp = self.file_path.with_name(self.file_path.name + ".tmp")
            tmp.write_text(json.dumps(snap, indent=2), encoding="utf-8")
            tmp.replace(self.file_path)
        except OSError as exc:
            logger.warning("Failed to write status file %s: %s", self.file_path, exc)

    def _build_log_line(self, snap: dict[str, Any]) -> str:
        api = snap["api"]
        if api["ok"] is None:
            api_state = "not checked yet"
        elif api["ok"]:
            api_state = "OK (http %s)" % api["status"]
        else:
            api_state = "FAIL"
        last_event = snap["last_event"]
        if last_event:
            event_text = f"{last_event['type']} #{last_event['track_id']}"
            if last_event.get("detail"):
                event_text += f" ({last_event['detail']})"
        else:
            event_text = "none yet"
        parts = [
            "up %s" % format_uptime(snap["uptime_seconds"]),
            "~%.1f FPS" % snap["fps"],
            "inference %.0f ms" % snap["inference_ms"],
            "frames %d" % snap["frames"],
            "tracking %s" % _plural(snap["tracked_vehicles"], "vehicle"),
            "%s in progress" % _plural(snap["active_sessions"], "session"),
            "last event: %s" % event_text,
            "API %s" % api_state,
            "%s" % _plural(snap["api"]["ok_count"], "successful API call"),
            "%s" % _plural(snap["api"]["fail_count"], "failed API call"),
            "%s" % _plural(snap["outcomes"]["compliant"], "compliant pass"),
            "%s" % _plural(snap["outcomes"]["violations"], "violation"),
            "model %s" % snap["info"].get("model", "?"),
        ]
        return "[STATUS] " + " | ".join(parts)

    def _start_web(self) -> None:
        try:
            handler = _make_handler(self)
            self._httpd = ThreadingHTTPServer((self.web_host, self.web_port), handler)
            threading.Thread(target=self._httpd.serve_forever, daemon=True,
                             name="status-web").start()
            host = self.web_host if self.web_host not in ("0.0.0.0", "::") else _local_ip()
            logger.info("Status dashboard: http://%s:%d  (JSON: /status.json)", host, self._httpd.server_address[1])
        except OSError as exc:
            logger.warning("Could not start status web server on %s:%d: %s",
                           self.web_host, self.web_port, exc)
            self.web_enabled = False


def _make_handler(monitor: StatusMonitor) -> type[BaseHTTPRequestHandler]:
    class StatusHandler(BaseHTTPRequestHandler):
        def do_GET(self) -> None:
            if self.path == "/healthz":
                self._send(200, b"ok\n", "text/plain")
            elif self.path in ("/", "/index.html"):
                body = _render_html(self.monitor.snapshot())
                self._send(200, body.encode("utf-8"), "text/html; charset=utf-8")
            elif self.path == "/status.json":
                body = json.dumps(self.monitor.snapshot(), indent=2).encode("utf-8")
                self._send(200, body, "application/json; charset=utf-8")
            else:
                self._send(404, b"Not found\n", "text/plain")

        def _send(self, code: int, body: bytes, content_type: str) -> None:
            self.send_response(code)
            self.send_header("Content-Type", content_type)
            self.send_header("Content-Length", str(len(body)))
            self.send_header("Cache-Control", "no-store")
            self.end_headers()
            self.wfile.write(body)

        def log_message(self, *args: Any) -> None:
            pass

    StatusHandler.monitor = monitor
    return StatusHandler


def _render_html(snap: dict[str, Any]) -> str:
    info = snap["info"]
    api = snap["api"]
    api_state = "OK" if api["ok"] else ("FAIL" if api["ok"] is False else "unknown")
    last_event = snap["last_event"]
    event_text = "none"
    if last_event:
        event_text = f"{last_event['type']} #{last_event['track_id']}"
        if last_event.get("detail"):
            event_text += f" ({last_event['detail']})"

    rows = [
        ("Platform", info.get("platform", "?")),
        ("Python", info.get("python", "?")),
        ("Model", info.get("model", "?")),
        ("Camera source", str(info.get("camera_source", "?"))),
        ("Camera size", str(info.get("camera_size", "?"))),
        ("Inference width", str(info.get("resize_width", "?"))),
        ("Headless", str(info.get("headless", "?"))),
        ("API base URL", str(info.get("api_base_url", "?"))),
        ("Uptime", format_uptime(snap["uptime_seconds"])),
        ("FPS", f"{snap['fps']:.1f}"),
        ("Inference time (avg ms)", f"{snap['inference_ms']:.1f}"),
        ("Frames captured", str(snap["frames"])),
        ("Frames processed (YOLO)", str(snap["processed_frames"])),
        ("Detections (total)", str(snap["detections"])),
        ("Detections (last frame)", str(snap["last_detections"])),
        ("Tracked vehicles", str(snap["tracked_vehicles"])),
        ("Active sessions", str(snap["active_sessions"])),
        ("Last event", event_text),
        ("API status", f"{api_state} (http {api['status']}, checked {api['last_check']})"),
        ("API ok / fail", f"{api['ok_count']} / {api['fail_count']}"),
        ("Compliant passes", str(snap["outcomes"]["compliant"])),
        ("Violations", str(snap["outcomes"]["violations"])),
    ]
    body = "".join(f"<tr><td>{k}</td><td>{v}</td></tr>" for k, v in rows)
    return (
        "<!doctype html><html><head><meta charset='utf-8'>"
        "<meta http-equiv='refresh' content='3'>"
        "<title>LAGDA-YOLO Status</title>"
        "<style>body{font-family:sans-serif;background:#111;color:#eee;margin:2rem;}"
        "table{border-collapse:collapse;width:100%;max-width:640px;}"
        "td{border:1px solid #333;padding:.5rem .75rem;}"
        "td:first-child{color:#7fb3ff;white-space:nowrap;}"
        "h1{font-size:1.3rem;}</style></head><body>"
        f"<h1>LAGDA-YOLO &#8212; live status (auto-refreshes)</h1>"
        f"<table>{body}</table>"
        "</body></html>"
    )
