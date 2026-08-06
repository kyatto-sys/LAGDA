#!/usr/bin/env python3
"""
LAGDA Kiosk - GM67 barcode/QR reader driver
(Ang nagbabasa ng QR codes mula sa GM67 scanner hardware)

Ang GM67 ay isang serial (UART TTL) barcode module. Inilalabas nito ang
na-decode na payload na may kasamang newline sa TX pin nito, na naka-wire
sa UART ng Pi (GPIO14/15).

Wiring:
  GM67 VCC  -> Pi 5V  (pin 2/4)
  GM67 GND  -> Pi GND (pin 6)
  GM67 TX   -> Pi RX  (GPIO15 / pin 10)
  GM67 RX   -> Pi TX  (GPIO14 / pin 8)   [kailangan lang kung magpapadala ng config cmds]

Serial port: /dev/ttyS0 (o /dev/ttyAMA0 sa mas lumang Pi OS).
Baud rate:   115200 (default ng GM67)

Kung hindi naka-install ang pyserial:
    sudo apt install python3-serial
  o
    pip install pyserial
"""

import os
import serial  # pip install pyserial (ang library para sa serial ports)
import time


def _find_port() -> str:
    """Hanapin kung saang serial port nakakabit ang GM67.

    Unahin ang GM67_PORT env variable (kung naka-set), kung hindi, i-check
    ang mga karaniwang port ng Pi. Default: /dev/ttyS0."""
    env = os.environ.get("GM67_PORT", "")
    if env:
        return env
    for candidate in ("/dev/ttyS0", "/dev/ttyAMA0", "/dev/ttyUSB0"):
        if os.path.exists(candidate):   # may ganitong port ba?
            return candidate
    return "/dev/ttyS0"   # fallback default


def run_reader(on_scan, port: str = "", baud: int = 115200, timeout: float = 1.0):
    """Ang main loop ng reader — TUMATAKBO FOREVER.

    Args:
      on_scan: ang callback function na itatawag bawat scan
               (sa scanner.py ito ang handler.on_scan)
      port:    serial port na gagamitin (default: auto-detect)
      baud:    bilis ng serial communication (default 115200)
      timeout: gaano katagal maghihintay ng data bawat read

    Flow:
      1. Buksan ang serial port.
      2. Magbasa ng mga byte.
      3. Ipunin ang mga byte hanggang may newline (0x0A o 0x0D).
      4. Ang newline = tapos na ang isang scan — tawagan ang on_scan(payload)."""
    port = port or _find_port()
    print(f"Opening GM67 on {port} @ {baud}")
    ser = serial.Serial(port, baud, timeout=timeout)   # buksan ang serial port
    ser.reset_input_buffer()   # linisin ang lumang data
    line_buf = b""             # pansamantalang lalagyan ng mga bytes ng isang line

    while True:
        chunk = ser.read(256)   # magbasa ng hanggang 256 bytes
        if not chunk:           # walang data — maghintay ng kaunti
            time.sleep(0.05)
            continue

        # I-process ang bawat byte nang isa-isa.
        for byte in chunk:
            if byte in (0x0A, 0x0D):
                # Newline = katapusan ng isang QR scan.
                if line_buf:
                    try:
                        # I-convert ang bytes sa text (UTF-8 muna).
                        payload = line_buf.decode("utf-8").strip()
                    except UnicodeDecodeError:
                        # Fallback sa latin-1 kung may sira na characters.
                        payload = line_buf.decode("latin-1").strip()
                    if payload:
                        print(f"SCAN: {payload[:50]}...")   # i-log (may cut para sa privacy)
                        on_scan(payload)   # IBIGAY sa scanner.py ang na-scan
                    line_buf = b""         # i-reset para sa susunod na line
            else:
                line_buf += bytes([byte])   # ipunin ang byte sa buffer


if __name__ == "__main__":
    # Pag patakbuhin nang direkta: i-print lang ang mga na-scan (pang-test).
    def _printer(raw):
        print(">>", raw)
    run_reader(_printer)
