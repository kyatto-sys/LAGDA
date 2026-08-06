# =============================================================================
# LAGDA-YOLO: TRACKING — ang LINE CROSSING DETECTOR.
# Gumuguhit ito ng dalawang virtual na linya sa video: ang ENTRY line
# (berde, 20% mula kaliwa) at ang EXIT line (pula, 80%). Ang isang
# sasakyan ay dapat munang tumawid sa entry bago ito mabilang sa exit —
# ito ang paraan para malaman kung PUMASOK o LUMABAS ang sasakyan.
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

from dataclasses import dataclass
# `@dataclass` auto-generates __init__, __repr__, etc. for simple data holders.

from typing import Optional
# Optional[X] == X | None, i.e. a value that may be None.


@dataclass
class LineCrossingDetector:
    """Tracks whether an object has crossed virtual entry and exit lines.

    The entry line is placed at ``entry_ratio * width`` from the left edge
    and the exit line at ``exit_ratio * width``.  A vehicle must cross the
    *entry* line before it can trigger the *exit* line (order enforcement).
    Once both are crossed the detector resets automatically.
    """
    entry_ratio: float = 0.2
    # Fraction of frame width where the green entry line sits (default 0.2).
    exit_ratio: float = 0.8
    # Fraction of frame width where the red exit line sits (default 0.8).
    _entered: bool = False
    # True once the object has moved past the entry line.
    _crossed_exit: bool = False
    # True once the object has moved past the exit line (after entering).

    def __post_init__(self) -> None:
        """Validate that the entry line is to the left of the exit line."""
        if not 0 < self.entry_ratio < self.exit_ratio < 1:
            raise ValueError("entry_ratio must be less than exit_ratio")
        # Both ratios must be between 0 and 1, with entry strictly left of exit.

    def reset(self) -> None:
        """Reset both flags so the detector can be reused for a new pass."""
        self._entered = False
        # Clear the entered flag.
        self._crossed_exit = False
        # Clear the crossed-exit flag.

    def update(self, x: float, width: int | None = None) -> Optional[str]:
        """Evaluate the object's horizontal position ``x`` against the lines.

        Returns
        -------
        "ENTRY" if the entry line was just crossed,
        "EXIT"  if the exit line was just crossed,
        None    otherwise.
        """
        if width is None or width <= 0:
            width = 100
            # Fallback width so the ratios still produce a sensible position.
        entry_line = self.entry_ratio * width
        # Pixel position of the entry line.
        exit_line = self.exit_ratio * width
        # Pixel position of the exit line.

        if x <= entry_line and not self._entered:
            # Object is at/past the entry line and hasn't entered yet.
            self._entered = True
            # Mark entry as done.
            return "ENTRY"
            # Signal that entry just happened.

        if self._entered and x >= exit_line and not self._crossed_exit:
            # Object already entered AND now crosses the exit line.
            self._crossed_exit = True
            # Mark exit as done.
            self.reset()
            # Reset so this detector can be reused for a future pass.
            return "EXIT"
            # Signal that exit just happened.

        return None
        # No line was crossed this update.
