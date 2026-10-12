Fonts bundled with the app
==========================

regular.ttf  DejaVu Sans
bold.ttf     DejaVu Sans Bold

WHY THEY ARE BUNDLED
---------------------
The card image is drawn on the SERVER (see app/Services/StudentQrCardImage.php),
which needs a TrueType font to write the student's name and the university
line. Shared web hosts often ship no fonts at all — the host this app runs on
has none — and without one the card came out with the university seal and the
QR code but a blank space where the name should be.

Bundling the font makes the card identical on every server, whether or not
that server has fonts installed.

LICENSE
-------
DejaVu fonts are free to use, redistribute and modify. They are based on the
Bitstream Vera fonts, Copyright (c) 2003 Bitstream, Inc., and are released
under a permissive license that does not require attribution.

  https://dejavu-fonts.github.io/License.html