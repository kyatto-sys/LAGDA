#!/usr/bin/env python3
"""
LAGDA Kiosk - dual connectivity manager (Wi-Fi <-> 4G LTE)
(Ang "network manager" ng kiosk — tinitiyak na laging online ang Pi)

Gumagamit ng dalawang paraan para manatiling online ang Pi:
  1. Wi-Fi (wlan0) - pangunahing, libre, network ng campus
  2. 4G LTE (FS-MCore-A7670C over USB/ppp0) - fallback kapag patay ang Wi-Fi

Behavior:
  - Tuwing CHECK_INTERVAL (default 30 s), nagsasagawa ng "ping" sa website
    /api/sync/health endpoint.
  - Kung hindi ma-reach ang website sa kasalukuyang path, lilipat sa kabilang
    path (Wi-Fi -> 4G -> Wi-Fi ...).
  - Kapag online na sa 4G, mananatili doon hanggang bumalik ang Wi-Fi at
    manatiling healthy sa RECOVER_WIFI_TICKS na magkakasunod na checks.

FS-MCore-A7670C note:
  Ang module ay kinokontrol via USB AT-commands (karaniwang /dev/ttyACM0).
  Para i-bring-up ang PPP data connection, kailangan ng gumaganang pppd profile
  (tingnan ang pi-kiosk/README.md -> 4G setup). Ang script na ito ay
  nag-start/stop lang ng profile na yan at nagpi-ping sa mga interfaces.

Run:  python connectivity.py
"""

import os
import subprocess
import sys
import time

HERE = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, HERE)

from client import ApiClient   # para sa health check

# Mga setting (pwede i-override via environment variables)
CHECK_INTERVAL = int(os.environ.get("LAGDA_CONN_INTERVAL", 30))      # tuwing ilang segundo mag-check
RECOVER_WIFI_TICKS = int(os.environ.get("LAGDA_WIFI_RECOVER", 3))    # ilang magkakasunod na OK bago bumalik sa Wi-Fi

PPP_PROFILE = os.environ.get("LAGDA_PPP_PROFILE", "lagda4g")  # /etc/ppp/peers/lagda4g
PPP_IFACE = os.environ.get("LAGDA_PPP_IFACE", "ppp0")         # ang 4G interface
WIFI_IFACE = os.environ.get("LAGDA_WIFI_IFACE", "wlan0")      # ang Wi-Fi interface

client = ApiClient()   # shared client para sa health check


def _run(cmd, timeout=30):
    """Patakbuhin ang isang system command at ibalik (success, output)."""
    try:
        r = subprocess.run(cmd, capture_output=True, text=True, timeout=timeout)
        return r.returncode == 0, (r.stdout + r.stderr).strip()
    except Exception as e:
        return False, str(e)


def iface_up(name: str) -> bool:
    """May interface ba na may ganitong pangalan? (ip addr show <name>)"""
    ok, _ = _run(["ip", "addr", "show", name], timeout=10)
    return ok


def start_ppp() -> bool:
    """Simulan ang 4G data connection (pon <profile> = pppd start).

    Kapag nabigo sa unang try, subukan muli pagkatapos ng 5s — kailangan
    minsan ng module ng kaunting oras pagkatapos mag-boot."""
    ok, out = _run(["pon", PPP_PROFILE])
    if not ok:
        print(f"[conn] ppp start failed: {out}")
        time.sleep(5)
        ok, out = _run(["pon", PPP_PROFILE])   # second try
    return ok


def stop_ppp() -> None:
    """Patayin ang 4G data connection (poff = pppd stop)."""
    _run(["poff", PPP_PROFILE])


def online_on(iface: str) -> bool:
    """Online ba ang website kapag dumaan sa interface na ito?

    True kung ang /api/sync/health ay sumasagot.
    Para sa 4G, i-check muna na may ppp0 interface (walang sense mag-ping
    kung wala naman ang interface)."""
    if iface == PPP_IFACE and not iface_up(PPP_IFACE):
        return False
    return client.health()


def switch_to_wifi() -> None:
    """Lumipat sa Wi-Fi: patayin ang 4G (para dumaan sa wlan0 ang traffic)."""
    print("[conn] switching to Wi-Fi")
    stop_ppp()


def switch_to_4g() -> None:
    """Lumipat sa 4G: simulan ang pppd."""
    print("[conn] switching to 4G (pppd)")
    ok = start_ppp()
    if not ok:
        print("[conn] 4G ppp failed, will retry on next tick")


def main():
    """Ang main loop — parang traffic light na nag-de-decide kung aling
    network ang gagamitin.

    Logic (step-by-step):
      1. I-check ang Wi-Fi at ang 4G.
      2. Kung nasa Wi-Fi tayo:
         - OK ang Wi-Fi? Manatili.
         - Patay ang Wi-Fi pero buhay ang 4G? Lumipat sa 4G.
         - Parehong patay? Subukang buksan ang 4G.
      3. Kung nasa 4G tayo:
         - OK ang 4G? Manatili hanggang stable ang Wi-Fi (3 consecutive ticks).
         - Patay ang 4G? Bumalik sa Wi-Fi kung buhay ito; kung hindi, i-retry ang ppp.
    """
    print(f"LAGDA connectivity manager (Wi-Fi / {PPP_PROFILE}) every {CHECK_INTERVAL}s")
    current = "wifi"            # simulan sa Wi-Fi
    wifi_healthy_ticks = 0      # counter: ilang magkakasunod na OK ang Wi-Fi

    while True:
        wifi_ok = online_on(WIFI_IFACE)   # may internet ba sa Wi-Fi?
        ppp_ok = online_on(PPP_IFACE)     # may internet ba sa 4G?

        if current == "wifi":
            # --- KASALUKUYAN SA WI-FI ---
            if wifi_ok:
                wifi_healthy_ticks += 1   # okay pa ang Wi-Fi
            else:
                wifi_healthy_ticks = 0
                if ppp_ok:
                    # Bumagsak ang Wi-Fi pero buhay ang 4G — lipat na.
                    current = "4g"
                    print("[conn] Wi-Fi down, staying on 4G")
                else:
                    # Parehong patay — subukang buksan ang 4G.
                    print("[conn] both down; trying 4G")
                    switch_to_4g()
        else:
            # --- KASALUKUYAN SA 4G ---
            if ppp_ok:
                if wifi_ok and wifi_healthy_ticks >= RECOVER_WIFI_TICKS:
                    # Stable na ang Wi-Fi (3 ticks) — bumalik na dito (libre at mabilis).
                    switch_to_wifi()
                    current = "wifi"
                    wifi_healthy_ticks = 0
                elif wifi_ok:
                    wifi_healthy_ticks += 1   # papunta na ulit sa Wi-Fi
                else:
                    wifi_healthy_ticks = 0
            else:
                # Patay ang 4G — gamitin ang Wi-Fi kung buhay ito.
                if wifi_ok:
                    switch_to_wifi()
                    current = "wifi"
                    wifi_healthy_ticks = 0
                else:
                    print("[conn] 4G down; retrying ppp")
                    switch_to_4g()

        time.sleep(CHECK_INTERVAL)   # magpahinga bago ang susunod na check


if __name__ == "__main__":
    main()
