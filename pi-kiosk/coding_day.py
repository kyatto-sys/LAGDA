#!/usr/bin/env python3
"""
LAGDA Kiosk - coding day helper
(Ipinapakita kung anong araw ang "coding" ng isang sasakyan)

Mirror ng Laravel `app/Helpers/CodingDay.php` para maipakita ng kiosk ang
kaparehong coding day sa LCD kahit offline (walang server round-trip).

Ang mapa (alinsunod sa coding scheme):
  Monday    -> sticker endings na 0,9
  Tuesday   -> sticker endings na 7,8
  Wednesday -> sticker endings na 5,6
  Thursday  -> sticker endings na 3,4
  Friday    -> sticker endings na 1,2
"""

from datetime import datetime

# Ang coding scheme: araw -> anong huling digit ng sticker ang bawal
_MAP = {
    "Monday":    [0, 9],
    "Tuesday":   [7, 8],
    "Wednesday": [5, 6],
    "Thursday":  [3, 4],
    "Friday":    [1, 2],
}


def for_sticker(sticker_number: str, today: str = ""):
    """Ibalik ang coding day para sa isang sticker number.

    Args:
      sticker_number: hal. "S26-001" — titingnan ang HULING digit
      today:          ang kasalukuyang araw (default: auto-detect)

    Returns:
      - ang pangalan ng araw kung kailan magka-coding (hal. "Monday")
      - "No coding on Saturday/Sunday" kung weekend

    Logic (tugma sa PHP version):
      1. Kunin ang huling digit ng sticker (number lang, hindi letra).
      2. Kung weekend -> walang coding.
      3. Kung ang huling digit ay nasa coding map ngayong araw -> coding TODAY.
      4. Kung hindi, hanapin kung anong araw ang may ganitong digit.
      5. Fallback: ngayong araw."""
    digits = "".join(ch for ch in str(sticker_number) if ch.isdigit())  # i-filter ang numbers lang
    last = int(digits[-1]) if digits else 0   # huling digit (hal. S26-001 -> 1)
    today = today or datetime.now().strftime("%A")   # default: kasalukuyang araw

    # Weekend — walang coding.
    if today in ("Saturday", "Sunday"):
        return f"No coding on {today}"

    # Coding ba NGAYON? (hal. sticker na 3 o 4 at Miyerkules/Thursday -> coding today)
    if last in _MAP.get(today, []):
        return today

    # Hindi ngayon — hanapin kung saang araw magka-coding ang digit na ito.
    for day, endings in _MAP.items():
        if last in endings:
            return day

    return today   # fallback (hindi dapat maabot, pero ligtas lang)
