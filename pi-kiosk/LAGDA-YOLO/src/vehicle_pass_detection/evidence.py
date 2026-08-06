# =============================================================================
# LAGDA-YOLO: EVIDENCE — ang gumagawa ng EVIDENCE PHOTO (larawan ng
# paglabag). Kapag may VIOLATION, magse-save ito ng isang frame mula sa
# camera bilang JPEG sa temp folder, para ma-upload sa Laravel server
# bilang katibayan ng paglabag.
# =============================================================================
from __future__ import annotations
# Enables modern type hints on older Python versions.

import logging
# Standard logging module.

import os
# os.urandom is used to generate a random suffix for file names.

import tempfile
# Provides the system temp directory (cross-platform).

from pathlib import Path
# Cross-platform file path handling.

from typing import Optional
# Optional[X] == X | None.

try:
    import cv2
    # OpenCV – required for writing JPEG files.
except Exception:
    cv2 = None
    # If OpenCV isn't installed, set to None so save_frame can raise a clear error.

logger = logging.getLogger(__name__)
# Module-level logger.


class EvidenceManager:
    """Saves violation frames as JPEG images.

    Every frame is written to a **temporary directory** first (returned to
    the caller for the API upload).  If ``output_dir`` is configured the
    same frame is also copied there so it persists even if the API is
    unreachable.
    """
    def __init__(self, temp_dir: str | Path | None = None, output_dir: str | Path | None = None) -> None:
        self.temp_dir = Path(temp_dir or tempfile.gettempdir())
        # Temp dir = provided path, else the OS temp dir.
        self.temp_dir.mkdir(parents=True, exist_ok=True)
        # Make sure the temp dir exists.
        self.output_dir = Path(output_dir) if output_dir else None
        # Persistent output dir (e.g. captured_frames/), or None if unset.
        if self.output_dir:
            try:
                self.output_dir.mkdir(parents=True, exist_ok=True)
                # Create the output dir (and any missing parents).
                logger.info("Evidence will also be saved to %s", self.output_dir)
                # Confirm where evidence will persist.
            except OSError as exc:
                logger.warning("Cannot access output_dir %s: %s", self.output_dir, exc)
                # If the dir can't be created (permissions etc.), log it.
                self.output_dir = None
                # Disable the persistent copy to avoid crashing later.

    def save_frame(self, frame, prefix: str = "evidence") -> Path:
        """Write ``frame`` to a JPEG file with a random suffix.

        Returns the absolute path to the saved file in ``temp_dir``.
        """
        if cv2 is None:
            raise RuntimeError("OpenCV is required to save evidence frames")
        # Guard against missing OpenCV.
        filename = f"{prefix}_{os.urandom(4).hex()}.jpg"
        # Name like "violation_1_a1b2c3d4.jpg" – random suffix avoids collisions.
        temp_path = self.temp_dir / filename
        # Full path in the temp dir.
        success = cv2.imwrite(str(temp_path), frame)
        # Write the frame as JPEG. Returns True/False.
        if not success:
            raise RuntimeError(f"Failed to save evidence image to {temp_path}")
        # Surface the failure instead of silently continuing.

        if self.output_dir:
            # If a persistent folder is configured, also copy the file there.
            dest_path = self.output_dir / filename
            # Destination path.
            try:
                cv2.imwrite(str(dest_path), frame)
                # Write a second copy.
                logger.info("Evidence saved directly to %s", dest_path)
                # Confirm the persistent copy.
            except Exception as exc:
                logger.error("Failed to save evidence to %s: %s", dest_path, exc)
                # Log if the persistent copy fails, but keep the temp copy.

        return temp_path
        # Return the temp path for the API upload.

    def cleanup(self, file_path: str | Path) -> None:
        """Delete a previously saved evidence file."""
        path = Path(file_path)
        # Normalize the path.
        if path.exists():
            path.unlink(missing_ok=True)
            # Remove the file (missing_ok avoids errors if it's already gone).
