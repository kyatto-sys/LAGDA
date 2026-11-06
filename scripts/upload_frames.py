#!/usr/bin/env python3
"""
upload_frames.py — Upload captured frames from the Raspberry Pi to the LAGDA website.

This script finds captured frames from a specific date (default: November 3, 2026)
on the Raspberry Pi, base64-encodes them, and uploads them to the website via the
/api/sync/frames endpoint.

Usage:
    python3 upload_frames.py
    python3 upload_frames.py --date 2026-11-03
    python3 upload_frames.py --dry-run  # Preview without uploading
"""

import os
import sys
import argparse
import base64
import json
import requests
from datetime import datetime, timedelta
from pathlib import Path
import logging

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

# Website configuration
WEBSITE_URL = "https://bsumalvar-lagda.com"  # Production website URL
YOLO_TOKEN = "172038d6af4ce5b9"  # Update this with your YOLO_API_TOKEN

# Common frame storage locations on the Pi
FRAME_SEARCH_PATHS = [
    "/home/lagda-2026/frames",
    "/home/lagda-2026/captured_frames",
    "/home/lagda-2026/pi-kiosk/frames",
    "/home/lagda-2026/pi-kiosk/captured_frames",
    "/home/lagda-2026/LAGDA-YOLO/frames",
    "/home/lagda-2026/LAGDA-YOLO/captured_frames",
    "/home/lagda-2026/LAGDA-YOLO/violations",
    "/home/lagda-2026/LAGDA/frames",
    "/home/lagda-2026/LAGDA/captured_frames",
    "/home/pi/frames",
    "/home/pi/captured_frames",
    "/home/pi/Photos",
    "/home/pi/pi-kiosk/frames",
    "/home/pi/pi-kiosk/captured_frames",
    "/var/www/frames",
    "/tmp/frames",
    "/home/pi/LAGDA/frames",
    "/home/pi/LAGDA-YOLO/frames",
    "/home/pi/LAGDA-YOLO/captured_frames",
    "/home/pi/LAGDA/captured_frames",
]


def find_frames_for_date(date_str: str) -> list:
    """
    Find all captured frames for a specific date on the Pi.
    
    Looks for images with dates in the filename or within date-named directories.
    Also checks for images with modification times matching the target date.
    
    Args:
        date_str: Date string in YYYY-MM-DD format
        
    Returns:
        List of dictionaries with frame metadata
    """
    frames = []
    target_date = datetime.strptime(date_str, "%Y-%m-%d").date()
    
    logger.info(f"Searching for frames from {target_date}...")
    
    # Search common frame directories
    for search_path in FRAME_SEARCH_PATHS:
        if not os.path.exists(search_path):
            continue
            
        logger.info(f"Searching in {search_path}...")
        
        # Search for images with date in filename
        for root, dirs, files in os.walk(search_path):
            for filename in files:
                if not filename.lower().endswith(('.jpg', '.jpeg', '.png', '.bmp', '.gif')):
                    continue
                    
                filepath = os.path.join(root, filename)
                
                # Check if filename contains the date
                if date_str in filename or target_date.strftime("%Y%m%d") in filename:
                    frame = create_frame_metadata(filepath, filename, date_str)
                    frames.append(frame)
                    continue
                
                # Check modification time
                try:
                    mtime = datetime.fromtimestamp(os.path.getmtime(filepath))
                    if mtime.date() == target_date:
                        frame = create_frame_metadata(filepath, filename, date_str)
                        frames.append(frame)
                except OSError:
                    pass
    
    # Deduplicate by filename
    seen = set()
    unique_frames = []
    for frame in frames:
        if frame['filename'] not in seen:
            seen.add(frame['filename'])
            unique_frames.append(frame)
    
    logger.info(f"Found {len(unique_frames)} frames for {target_date}")
    return unique_frames


def create_frame_metadata(filepath: str, filename: str, date_str: str) -> dict:
    """Create frame metadata dictionary."""
    # Try to extract camera name and time from filename
    camera_name = "Pi Camera"
    
    # Common patterns in filenames:
    # cam1_2026-11-03_14-30-00.jpg
    # frame_20261103_143000.jpg
    # capture_2026-11-03_14:30:00.jpg
    
    parts = filename.replace(".", "_").split("_")
    
    # Try to extract camera name (first part)
    if parts and not parts[0].isdigit():
        camera_name = parts[0]
    
    # Try to extract time from filename
    captured_time = "12:00:00"  # Default
    for part in parts:
        # Look for time patterns like 14-30-00 or 14:30:00
        if any(c in part for c in ['-', ':']) and len(part) >= 5:
            # Convert to HH:MM:SS format
            time_part = part.replace('-', ':')
            if ':' in time_part:
                time_parts = time_part.split(':')
                if len(time_parts) >= 2:
                    hour = time_parts[0].zfill(2)
                    minute = time_parts[1].zfill(2)
                    second = time_parts[2].zfill(2) if len(time_parts) > 2 else '00'
                    captured_time = f"{hour}:{minute}:{second}"
                break
    
    return {
        'filepath': filepath,
        'filename': filename,
        'camera_name': camera_name,
        'captured_date': date_str,
        'captured_time': captured_time,
        'client_id': f"pi_{filename.replace('.', '_')}"
    }


def upload_frames(frames: list, date_str: str) -> dict:
    """
    Upload frames to the website.
    
    Args:
        frames: List of frame metadata dictionaries
        date_str: Date string for logging
        
    Returns:
        Dictionary with upload results
    """
    if not frames:
        logger.info("No frames to upload")
        return {'accepted': [], 'rejected': []}
    
    # Prepare frames for upload
    frames_payload = []
    
    for frame in frames:
        try:
            # Read and base64-encode the image
            with open(frame['filepath'], 'rb') as f:
                image_data = f.read()
                base64_data = base64.b64encode(image_data).decode('utf-8')
            
            frames_payload.append({
                'camera_name': frame['camera_name'],
                'captured_date': frame['captured_date'],
                'captured_time': frame['captured_time'],
                'image_data': base64_data,
                'client_id': frame['client_id']
            })
            
            logger.info(f"Prepared frame: {frame['filename']}")
            
        except Exception as e:
            logger.error(f"Failed to read frame {frame['filename']}: {e}")
    
    # Upload in batches of 500
    accepted = []
    rejected = []
    
    for i in range(0, len(frames_payload), 500):
        batch = frames_payload[i:i+500]
        batch_num = i // 500 + 1
        total_batches = (len(frames_payload) + 499) // 500
        
        logger.info(f"Uploading batch {batch_num}/{total_batches} ({len(batch)} frames)...")
        
        try:
            response = requests.post(
                f"{WEBSITE_URL}/api/sync/frames?token={YOLO_TOKEN}",
                json={'frames': batch},
                timeout=300
            )
            
            if response.status_code == 200:
                result = response.json()
                accepted.extend(result.get('accepted', []))
                rejected.extend(result.get('rejected', []))
                logger.info(f"Batch {batch_num} uploaded successfully")
            else:
                logger.error(f"Batch {batch_num} upload failed: HTTP {response.status_code}")
                for frame in batch:
                    rejected.append({
                        'client_id': frame['client_id'],
                        'reason': f"http_error_{response.status_code}"
                    })
                
        except Exception as e:
            logger.error(f"Batch {batch_num} upload failed: {e}")
            for frame in batch:
                rejected.append({
                    'client_id': frame['client_id'],
                    'reason': 'network_error'
                })
    
    return {
        'accepted': accepted,
        'rejected': rejected
    }


def dry_run(frames: list):
    """Print frame information without uploading."""
    logger.info(f"Dry run: found {len(frames)} frames")
    
    for i, frame in enumerate(frames, 1):
        print(f"\n{i}. {frame['filename']}")
        print(f"   Path: {frame['filepath']}")
        print(f"   Camera: {frame['camera_name']}")
        print(f"   Date: {frame['captured_date']}")
        print(f"   Time: {frame['captured_time']}")
        print(f"   Client ID: {frame['client_id']}")


def main():
    parser = argparse.ArgumentParser(description='Upload captured frames from Raspberry Pi to LAGDA website')
    parser.add_argument('--date', default='2026-11-03', help='Date in YYYY-MM-DD format (default: 2026-11-03)')
    parser.add_argument('--dry-run', action='store_true', help='Preview frames without uploading')
    parser.add_argument('--website-url', default=WEBSITE_URL, help='Website URL (default: https://bsumalvar-lagda.com)')
    parser.add_argument('--token', default=YOLO_TOKEN, help='YOLO API token')
    parser.add_argument('--dir', default=None, help='Specific directory to search for frames (overrides default search paths)')
    
    args = parser.parse_args()
    
    # Override global config with arguments
    global WEBSITE_URL, YOLO_TOKEN, FRAME_SEARCH_PATHS
    WEBSITE_URL = args.website_url
    YOLO_TOKEN = args.token
    if args.dir:
        FRAME_SEARCH_PATHS = [args.dir]
    
    # Find frames for the specified date
    frames = find_frames_for_date(args.date)
    
    if not frames:
        logger.warning(f"No frames found for {args.date}")
        print(f"\nNo frames found for {args.date}")
        print("\nSearched in the following directories:")
        for path in FRAME_SEARCH_PATHS:
            if os.path.exists(path):
                print(f"  ✓ {path}")
            else:
                print(f"  ✗ {path}")
        return 1
    
    # Dry run mode
    if args.dry_run:
        dry_run(frames)
        return 0
    
    # Upload frames
    logger.info(f"Starting upload of {len(frames)} frames...")
    results = upload_frames(frames, args.date)
    
    # Print summary
    print(f"\n{'='*50}")
    print(f"Upload Summary for {args.date}")
    print(f"{'='*50}")
    print(f"Total frames found: {len(frames)}")
    print(f"Successfully uploaded: {len(results['accepted'])}")
    print(f"Failed: {len(results['rejected'])}")
    
    if results['rejected']:
        print(f"\nRejected frames:")
        for item in results['rejected']:
            print(f"  - {item['client_id']}: {item['reason']}")
    
    return 0


if __name__ == '__main__':
    sys.exit(main())