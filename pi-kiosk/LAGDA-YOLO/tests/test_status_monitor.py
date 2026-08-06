# Unit tests for the StatusMonitor (headless status / heartbeat / dashboard).
import json

import urllib.request

from src.vehicle_pass_detection.status import StatusMonitor, format_uptime


def test_snapshot_contains_live_stats():
    monitor = StatusMonitor(web_enabled=False, file_path=None)
    monitor.set_info(model="yolov8n.pt", headless=True)
    monitor.record_frame(processed=True, detections=2, infer_ms=35.0)
    monitor.set_tracked(1)
    monitor.set_sessions(1)
    monitor.record_event("ENTRY", 3)
    monitor.record_api(ok=True, http_status=200, operation="ping")
    monitor.record_outcome("VIOLATION")

    snap = monitor.snapshot()
    assert snap["info"]["model"] == "yolov8n.pt"
    assert snap["info"]["headless"] is True
    assert snap["frames"] == 1
    assert snap["processed_frames"] == 1
    assert snap["detections"] == 2
    assert snap["tracked_vehicles"] == 1
    assert snap["active_sessions"] == 1
    assert snap["last_event"]["type"] == "ENTRY"
    assert snap["last_event"]["track_id"] == 3
    assert snap["api"]["ok"] is True
    assert snap["api"]["status"] == 200
    assert snap["outcomes"]["violations"] == 1


def test_api_failure_is_recorded():
    monitor = StatusMonitor(web_enabled=False, file_path=None)
    monitor.record_api(ok=False, http_status=None, operation="ping")
    snap = monitor.snapshot()
    assert snap["api"]["ok"] is False
    assert snap["api"]["fail_count"] == 1
    assert snap["api"]["ok_count"] == 0


def test_tracked_vehicles_updates_snapshot():
    monitor = StatusMonitor(web_enabled=False, file_path=None)
    monitor.set_tracked(4)
    assert monitor.snapshot()["tracked_vehicles"] == 4


def test_format_uptime():
    assert format_uptime(3661) == "01:01:01"
    assert format_uptime(0) == "00:00:00"


def test_heartbeat_writes_status_file(tmp_path):
    monitor = StatusMonitor(web_enabled=False, file_path=tmp_path / "status.json")
    monitor.set_info(model="yolov8n_ncnn_model")
    monitor._running = True
    monitor._heartbeat()

    assert (tmp_path / "status.json").exists()
    data = json.loads((tmp_path / "status.json").read_text(encoding="utf-8"))
    assert data["info"]["model"] == "yolov8n_ncnn_model"
    assert "fps" in data


def test_web_server_serves_health_and_status():
    monitor = StatusMonitor(web_enabled=True, web_host="127.0.0.1", web_port=0, file_path=None)
    monitor.start()
    port = monitor._httpd.server_address[1]

    try:
        with urllib.request.urlopen(f"http://127.0.0.1:{port}/healthz", timeout=5) as resp:
            assert resp.status == 200
            assert resp.read() == b"ok\n"
        with urllib.request.urlopen(f"http://127.0.0.1:{port}/status.json", timeout=5) as resp:
            data = json.loads(resp.read().decode("utf-8"))
            assert "fps" in data
        with urllib.request.urlopen(f"http://127.0.0.1:{port}/", timeout=5) as resp:
            assert resp.status == 200
            assert b"LAGDA-YOLO" in resp.read()
    finally:
        monitor.stop()
