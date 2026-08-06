#!/usr/bin/env python3
"""
LAGDA Kiosk - 7" DSI LCD display
(Gumagamit ng tkinter - pre-installed na sa Raspberry Pi OS - para ipakita
ang impormasyon ng estudyante pagkatapos ng scan. Full-screen na window na
may malalaking letra para mabasa kahit malayo.)

Layout pagkatapos mag-scan:
  [photo]  Entry Logged / Welcome!
           Name / SR Code / Dept
           Sticker / Coding day

Pwede mong baguhin ang mga kulay/font sa ibaba para pumorma sa kiosk mo.

Troubleshooting: kung walang lumalabas sa 7" screen, i-set ang DISPLAY=:0
bago patakbuhin (awtomatiko itong ginagawa ng systemd service).
"""

import os
import threading
import tkinter as tk   # built-in GUI library ng Python (para sa window)

# --- MGA KULAY (pwede mong palitan) ---
BRAND_RED = "#8B0000"  # pula ng LAGDA brand
BG = "#0f0f0f"         # background (halos itim)
CARD = "#1c1c1c"       # card/panel (medyo mas maliwanag na itim)
TEXT = "#ffffff"       # kulay ng pangunahing text (puti)
MUTED = "#9ca3af"      # kulay ng maliliit na text (grey)
OK = "#22c55e"         # berde — para sa "success" na status
BAD = "#ef4444"        # pula — para sa "error/denied" na status
PHOTO_SIZE = 160       # laki ng profile picture sa LCD (pixels)


class LcdDisplay:
    """Ang LCD screen ng kiosk. May mga show_* method na tinatawag ng scanner
    para magpalit ng ipinapakita sa screen."""

    def __init__(self, auto_black: bool = True):
        self.auto_black = auto_black        # kung totoo, babalik sa idle screen pagkatapos
        self.idle_after_ms = 15000          # babalik sa idle pagkatapos ng 15 segundo
        self._root = None                   # ang tkinter main window
        self._idle_timer = None             # timer para sa auto-return sa idle
        self._photo_tk = None               # hawak dito ang photo para hindi ma-garbage collect
        self._state = None                  # huling (title, sub, body, status, status_color)
        # Buuin ang window sa background thread para hindi ma-block ang scanner.
        threading.Thread(target=self._build, daemon=True).start()

    def _build(self):
        """Gawin ang buong tkinter window: fullscreen, dark background,
        at ang mga label na lalagyan ng text."""
        self._root = tk.Tk()
        self._root.title("LAGDA Kiosk")
        self._root.attributes("-fullscreen", True)  # sakupin ang buong 7" screen
        self._root.configure(bg=BG)
        self._root.overrideredirect(True)           # walang title bar/border

        # Main container frame (may padding 24px sa lahat ng gilid)
        self._frame = tk.Frame(self._root, bg=BG)
        self._frame.pack(fill="both", expand=True, padx=24, pady=24)

        # Photo panel (kaliwa) — nakatago muna hangga't walang photo na i-set.
        self._photo = tk.Label(self._frame, text="", bg=CARD,
                               width=PHOTO_SIZE, height=PHOTO_SIZE)
        self._photo.pack(side="left", anchor="n", padx=(0, 20), pady=(0, 20))
        self._photo.pack_forget()  # itago muna — lalabas lang pag may photo

        # Column ng mga text (kanan ng photo)
        self._text_col = tk.Frame(self._frame, bg=BG)
        self._text_col.pack(side="left", fill="both", expand=True)

        # Malaking title (hal. "Entry Logged" / "LAGDA Gate")
        self._title = tk.Label(
            self._text_col, text="", font=("Arial", 34, "bold"), fg=TEXT, bg=BG
        )
        self._title.pack(anchor="w")

        # Subtitle (hal. "Welcome!" / "Batangas State University")
        self._sub = tk.Label(
            self._text_col, text="", font=("Arial", 22), fg=MUTED, bg=BG
        )
        self._sub.pack(anchor="w", pady=(4, 20))

        # Body — ang pangunahing text (name, sticker, coding day, etc.)
        self._body = tk.Label(
            self._text_col, text="", font=("Arial", 20), fg=TEXT, bg=BG,
            justify="left", anchor="w"
        )
        self._body.pack(fill="both", expand=True)

        # Status bar sa baba (hal. "Valid QR - entry recorded" / "Denied")
        self._status = tk.Label(
            self._text_col, text="", font=("Arial", 16), fg=MUTED, bg=BG
        )
        self._status.pack(anchor="w")

        self._root.protocol("WM_DELETE_WINDOW", self._quit)  # handle close button
        self._root.bind("<Escape>", lambda e: self._quit())  # Esc = quit (pang-debug)
        self.show_idle()      # magsimula sa "Please scan your QR code"
        self._root.mainloop() # simulan ang tkinter event loop (walang katapusan)

    def _render(self):
        """Ilapat sa screen ang naka-store na state (kailangan ito dahil ang
        tkinter ay hindi thread-safe — lahat ng update ay dapat sa main thread)."""
        if not self._root or not self._state:
            return
        title, sub, body, status, status_color = self._state

        def upd():
            # I-update ang lahat ng label gamit ang kasalukuyang state.
            self._title.config(text=title, fg=TEXT)
            self._sub.config(text=sub)
            self._body.config(text=body)
            self._status.config(text=status, fg=status_color)
            # Ipakita o itago ang photo depende kung may photo na na-load.
            if self._photo_tk:
                self._photo.pack(side="left", anchor="n", padx=(0, 20), pady=(0, 20))
            else:
                self._photo.pack_forget()
            # Auto-return sa idle screen pagkatapos ng 15s (kung naka-enable).
            if self.auto_black:
                self._cancel_idle()
                self._idle_timer = self._root.after(self.idle_after_ms, self.show_idle)
        try:
            # i-schedule ang update sa tkinter main thread (ang .after(0, ...)).
            self._root.after(0, upd)
        except Exception:
            pass  # patay na ang window — huwag mag-crash

    def _set_state(self, title, sub, body, status, status_color):
        """I-save ang bagong ipapakita at i-render agad."""
        self._state = (title, sub, body, status, status_color)
        self._render()

    def _show_photo(self, path: str):
        """Buksan ang photo file at ipakita ito sa square na label.
        Walang lalabas kung ang path ay None."""
        def upd():
            self._photo_tk = None  # i-reset muna
            try:
                from PIL import Image, ImageTk   # Pillow library para sa images
                if path and os.path.exists(path):
                    img = Image.open(path).convert("RGB")   # buksan ang image
                    img = img.resize((PHOTO_SIZE, PHOTO_SIZE), Image.LANCZOS)  # i-resize sa 160x160
                    self._photo_tk = ImageTk.PhotoImage(img)  # i-convert para sa tkinter
                    self._photo.config(image=self._photo_tk)  # ilagay sa label
            except Exception:
                # Walang Pillow, sira ang file, o offline — itago na lang ang photo.
                self._photo_tk = None
                self._photo.config(image="")
            self._render()
        try:
            self._root.after(0, upd)
        except Exception:
            pass

    def _cancel_idle(self):
        """Kanselahin ang idle timer (para hindi maabala ang bagong display)."""
        if self._idle_timer:
            try:
                self._root.after_cancel(self._idle_timer)
            except Exception:
                pass
            self._idle_timer = None

    def show_idle(self):
        """Idle screen — 'to ang default na ipinapakita kapag walang scan."""
        self._set_state(
            "LAGDA Gate",
            "Batangas State University",
            "Ready.\n\nPlease scan your QR code.",
            "Kiosk online",
            OK,
        )

    def show_student(self, info: dict):
        """Ipakita ang info ng estudyante na kakascan lang.
        Ang `info` ay galing sa scanner: may student, vehicle, coding_day, photo_path."""
        student = info.get("student", {})   # info ng estudyante
        vehicle = info.get("vehicle", {})   # info ng sasakyan
        coding = info.get("coding_day", "N/A")  # coding day (kinakalkula sa scanner)

        # Ang mga linya na ipapakita sa LCD.
        lines = [
            f"Name:    {student.get('name', 'Unknown')}",
            f"SR Code: {student.get('sr_code', 'N/A')}",
            f"Dept:    {student.get('department', 'N/A')}",
            "",
            f"Sticker: {vehicle.get('sticker_number', 'N/A')}",
            f"Coding:  {coding}",
        ]
        self._set_state(
            "Entry Logged",          # malaking title
            "Welcome!",              # subtitle
            "\n".join(lines),        # body — ang listahan ng info
            "Valid QR - entry recorded",  # status bar
            OK,                      # kulay berde (success)
        )
        # Ipaskil ang photo sa kaliwa (kung may naka-download na file).
        self._show_photo(info.get("photo_path"))

    def show_error(self, message: str):
        """Ipakita ang error/denied screen (pula)."""
        self._set_state("Invalid QR", "", message, "Denied", BAD)

    def show_sync(self, pending: int):
        """Ipakita ang sync status (kung may ina-upload na offline entries)."""
        self._set_state(
            "LAGDA Gate",
            "Syncing data...",
            f"{pending} offline entries to upload.",
            "Please wait",
            OK,
        )

    def _quit(self):
        """Isara ang window (pang-debug lang — sa normal na kiosk, hindi ito tinatawag)."""
        if self._root:
            self._root.destroy()
