#!/usr/bin/env python3
"""
LAGDA Kiosk - Laravel-compatible QR decryption
(Ito ang "lock breaker" ng kiosk — binubuksan nito ang encrypted QR codes)

Ang website ay nag-e-encrypt ng QR payloads (hal. "23-00001|S26-001" o
"guest|GUEST-001") gamit ang Crypt::encryptString(), na gumagamit ng
AES-256-CBC na may Laravel APP_KEY. Ang module na ito ay nag-re-implement
ng decryption na yan para ma-decode ng Pi ang QRs kahit WALANG internet.

Setup:
  pip install cryptography
  export LAGDA_APP_KEY='base64:...'   (kapareho ng APP_KEY sa website .env)

Kung walang LAGDA_APP_KEY, mag-fallback ang Pi sa online
/api/verify-qr endpoint (gumagana pa rin, pero kailangan ng internet).
"""

import base64
import hashlib
import hmac
import json
import os
from typing import Optional

# Ang `cryptography` library — ito ang nagbibigay ng AES cipher sa Python.
from cryptography.hazmat.primitives.ciphers import Cipher, algorithms, modes
from cryptography.hazmat.primitives import padding


def _load_key() -> Optional[bytes]:
    """Kunin ang decryption key mula sa environment variable LAGDA_APP_KEY.

    Ang Laravel APP_KEY ay format na "base64:xxxx..." — kaya tinatanggal natin
    ang "base64:" prefix at ine-decode ang natitira bilang raw bytes."""
    raw = os.environ.get("LAGDA_APP_KEY", "")
    if not raw:
        return None  # walang key — hindi natin kaya mag-decrypt offline
    raw = raw.strip()
    if raw.startswith("base64:"):
        raw = raw[len("base64:"):]   # tanggalin ang prefix
    # Ayusin ang padding: ang base64 length ay dapat divisible by 4.
    raw = raw.rstrip("=") + "=" * (-len(raw.rstrip("=")) % 4)
    return base64.urlsafe_b64decode(raw)


def _unpack(payload):
    """I-decode ang base64 payload at kunin ang tatlong bahagi:
    iv (initialization vector), value (ang encrypted data), mac (signature)."""
    decoded = base64.urlsafe_b64decode(payload)  # i-decode ang outer base64
    data = json.loads(decoded)                   # maging dictionary
    iv = base64.urlsafe_b64decode(data["iv"])
    value = base64.urlsafe_b64decode(data["value"])
    mac = data["mac"]
    return iv, value, mac


def _unpad(data: bytes, block_size: int = 16) -> bytes:
    """Tanggalin ang PKCS7 padding na idinagdag ng Laravel sa encryption."""
    unpadder = padding.PKCS7(block_size * 8).unpadder()
    return unpadder.update(data) + unpadder.finalize()


def decrypt(payload: str, app_key: Optional[bytes] = None) -> Optional[str]:
    """I-decrypt ang QR payload at ibalik ang plaintext content.

    Returns:
      - ang plaintext (hal. "23-64458|S26-001") kung nagtagumpay
      - None kung hindi ma-decrypt (maling key, sira, o na-tamper)

    Hakbang:
      1. Buksan ang payload (iv + value + mac)
      2. I-verify ang MAC — siguraduhing hindi binago ang QR
      3. I-decrypt ang value gamit ang AES-256-CBC + iv
      4. I-unpad at ibalik bilang text
    """
    try:
        key = app_key or _load_key()
        if key is None:
            return None
        iv, value, mac = _unpack(payload)

        # ANG MAC (signature): Ang Laravel ay gumagamit ng
        # hash_hmac('sha256', base64(iv).base64(value), RAW_KEY).
        # Pansinin: ang PHP base64_encode ay gumagamit ng standard alphabet
        # (+, /) — kaya ang MAC message ay HINDI dapat url-safe encoded.
        message = base64.b64encode(iv) + base64.b64encode(value)
        expected = hmac.new(key, message, hashlib.sha256).hexdigest()

        # Kung hindi tugma ang signature -> na-tamper o maling key. Tanggihan.
        if not hmac.compare_digest(expected, mac):
            return None

        # Valid ang signature — i-decrypt na ang data.
        cipher = Cipher(algorithms.AES(key), modes.CBC(iv))
        decryptor = cipher.decryptor()
        plaintext = _unpad(decryptor.update(value) + decryptor.finalize())
        return plaintext.decode("utf-8")
    except Exception:
        return None  # anumang error (maling format, maling key, etc.) -> huwag mag-crash


if __name__ == "__main__":
    import sys

    # CLI usage: python qr_verify.py <payload1> <payload2> ...
    for arg in sys.argv[1:]:
        print(decrypt(arg))
