# =============================================================================
# LAGDA-YOLO: BUZZER SERVICE — ang kontrol ng buzzer (beep speaker).
# May ibang beep pattern para sa ibang pangyayari: may beep kapag may
# pumasok na sasakyan, at ibang pattern kapag may violation. Gumagamit
# ng RPi.GPIO sa Pi — sa Windows, ito ay naka-disable (GPIO = None).
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

import logging
# Standard logging module.

import threading
# Lets the beep sequence run in a background thread (doesn't block detection).

import time
# time.sleep pauses between buzzer beeps.

from typing import Optional
# Optional[X] == X | None.

try:
    import RPi.GPIO as GPIO
    # Raspberry Pi GPIO library – only exists on the Pi.
except Exception:  # pragma: no cover - platform fallback
    GPIO = None
    # On Windows (and non-Pi Linux) RPi.GPIO can't be imported; use None.

logger = logging.getLogger(__name__)
# Module-level logger.


class BuzzerService:
    """Controls a GPIO-connected buzzer on the Raspberry Pi.

    Falls back gracefully when not running on a Pi (``RPi.GPIO``
    unavailable) or when ``enabled`` is ``False``, logging a message
    instead of crashing.
    """
    def __init__(self, pin: int = 18, enabled: bool = False, duration_seconds: float = 2.0) -> None:
        self.pin = pin
        # BCM GPIO pin number the buzzer is wired to (default 18).
        self.enabled = enabled
        # Master switch – if False all trigger calls are no-ops.
        self.duration_seconds = duration_seconds
        # Unused; kept for backwards compatibility.
        self._setup_done = False
        # Guards against setting up the GPIO pin more than once.

    def _setup(self) -> None:
        """Initialise GPIO pin as an output once."""
        if self.enabled and GPIO is not None and not self._setup_done:
            # Only set up if enabled, GPIO exists, and not done before.
            GPIO.setmode(GPIO.BCM)
            # Use BCM pin numbering (matches the physical GPIO numbers).
            GPIO.setup(self.pin, GPIO.OUT)
            # Configure the pin as an output (drives the buzzer).
            self._setup_done = True
            # Mark setup complete so it won't repeat.

    def trigger(self) -> None:
        """Shortcut for a single beep."""
        self.trigger_multiple(times=1)
        # Delegate to the multi-beep method with times=1.

    def trigger_multiple(self, times: int = 3, on_seconds: float = 0.3, off_seconds: float = 0.2) -> None:
        """Beep the buzzer ``times`` times in a background thread.

        Each beep toggles the pin HIGH for ``on_seconds`` then LOW for
        ``off_seconds``.  The sequence runs in a daemon thread so it
        never blocks the main detection loop.
        """
        if not self.enabled:
            logger.info("Buzzer disabled; skipping trigger")
            # Buzzer not enabled in config -> do nothing.
            return
        self._setup()
        # Make sure the GPIO pin is configured first.
        if GPIO is None:
            logger.warning("GPIO support unavailable; skipping %d buzzer beeps", times)
            # Not running on a real Pi -> can't beep.
            return

        def worker() -> None:
            # Runs on a separate thread.
            for _ in range(times):
                GPIO.output(self.pin, GPIO.HIGH)
                # Turn the buzzer ON (HIGH = 3.3V to the pin).
                time.sleep(on_seconds)
                # Keep it on for on_seconds.
                GPIO.output(self.pin, GPIO.LOW)
                # Turn the buzzer OFF.
                time.sleep(off_seconds)
                # Wait between beeps.

        threading.Thread(target=worker, daemon=True).start()
        # Start the beep sequence in a daemon thread so the main loop continues.
