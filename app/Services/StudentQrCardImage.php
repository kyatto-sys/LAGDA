<?php

namespace App\Services;

use App\Helpers\NameFormat;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\Crypt;

// DRAWS the printable QR card as ONE PNG image — the university seal, the
// university line, the student's name in caps, then the code, on a white
// sheet. It is the same layout the Print button shows.
//
// Why an image and not HTML: the student can then RIGHT-CLICK the card and
// "Save image as" to get a ready-to-print PNG of the whole card, instead of
// only the bare QR in a format that would not open. Print and Download use
// this same drawing, so all three are one document.
class StudentQrCardImage
{
    // The card, in pixels. Its proportions are the printed sticker's:
    // 1.5in by 2.5in is 3:5, so 420x700 — that way the border of the card is
    // exactly the size the student sets on their printer, and the PNG the
    // Download button saves needs no rescaling to match. Kept compact on
    // purpose: it is a sticker, so it should print small and load fast.
    private const W = 420;
    private const H = 700;

    // Vertical rhythm, measured from the top of the card. The text lines are
    // BASELINES, because that is what imagettftext draws from.
    private const MARGIN = 26;
    private const LOGO_H = 90;
    private const HEADER_BASE = 142;     // "Batangas State University"
    private const HEADER_FONT = 18;
    private const TAGLINE_BASE = 170;    // "LAGDA"
    private const TAGLINE_FONT = 15;
    private const NAME_BASE = 214;       // "DATINGALING, JANNICE E."
    private const NAME_FONT = 26;

    private const QR_TOP = 234;
    private const QR_SIZE = 340;

    // The sticker the guard reads off the vehicle, set under the code.
    private const STICKER_BASE = 640;
    private const STICKER_FONT = 20;

    private const HEADER = 'Batangas State University';
    private const TAGLINE = 'LAGDA';

    // The university maroon, same as the panels.
    private const MAROON = [139, 0, 0];
    private const INK = [17, 17, 17];

    /** @var string[] */
    private array $tempFiles = [];

    /**
     * Build the card for one vehicle and hand back the PNG bytes.
     *
     * $qrPayload is the vehicle's STORED encrypted code. It is passed in
     * rather than re-encrypted here on purpose: encrypting takes a fresh
     * random IV, so making a new one per request meant the code came out
     * different every single time the card was drawn — and never matched the
     * code already printed on the vehicle. The stored payload is the one
     * thing the card, the panel and the sticker all agree on.
     */
    public function build(string $srCode, string $studentName, ?string $stickerNumber, ?string $qrPayload = null): string
    {
        $canvas = imagecreatetruecolor(self::W, self::H);
        imagefilledrectangle($canvas, 0, 0, self::W, self::H, imagecolorallocate($canvas, 255, 255, 255));

        // Both images are placed with imagecopy() on a PRE-SCALED copy, not
        // with imagecopyresampled() straight onto the card: resampling a
        // flattened truecolor image onto the card comes out blank on this
        // GD build, while a plain copy is exact. Each is therefore drawn at
        // the size it needs to be, by resizing a copy of ITSELF, then
        // copied on with alpha blending OFF (the card's pixels are replaced,
        // not mixed) — the images carry no alpha by the time they get here.
        imagealphablending($canvas, false);

        $font = $this->font();
        $bold = $this->font(true);

        // The seal, centred.
        $logo = $this->logoSource();
        if ($logo) {
            [$logoImage, $logoWidth] = $logo;
            $scaled = $this->scaleTo($logoImage, $logoWidth, self::LOGO_H);
            imagecopy($canvas, $scaled, (int) round((self::W - imagesx($scaled)) / 2), self::MARGIN, 0, 0, imagesx($scaled), imagesy($scaled));
            imagedestroy($scaled);
        }

        if ($font) {
            $this->centeredText($canvas, $font, self::HEADER_BASE, self::HEADER_FONT, self::HEADER, self::MAROON);
            $this->centeredText($canvas, $bold, self::TAGLINE_BASE, self::TAGLINE_FONT, self::TAGLINE, self::MAROON);
            $this->centeredText($canvas, $bold, self::NAME_BASE, self::NAME_FONT, NameFormat::forQr($studentName), self::INK);
        }

        // The code, centred so it keeps its quiet zone. It is copied WHOLE: the
        // builder adds a margin around the modules, and taking a window of
        // the picture would clip part of the code itself.
        $qr = $this->flatten($this->qrSource($srCode, (string) $stickerNumber, $qrPayload));
        imagecopy($canvas, $qr, (int) round((self::W - imagesx($qr)) / 2), self::QR_TOP, 0, 0, imagesx($qr), imagesy($qr));
        imagedestroy($qr);

        // The sticker number, set under the code — the number the guard
        // matches against the vehicle, spelled out so it can be read off the
        // sticker without a scan.
        if ($font) {
            $this->centeredText(
                $canvas,
                $bold,
                self::STICKER_BASE,
                self::STICKER_FONT,
                trim((string) $stickerNumber) !== '' ? (string) $stickerNumber : '—',
                self::MAROON
            );
        }

        try {
            ob_start();
            imagepng($canvas, null, 6);
            return (string) ob_get_clean();
        } finally {
            imagedestroy($canvas);
            foreach ($this->tempFiles as $file) {
                @unlink($file);
            }
            $this->tempFiles = [];
        }
    }

    // Write a line of text centred on the card, SHRUNK to fit if it would
    // otherwise run past the edges. imagettftext draws from the BASELINE, so
    // the caller passes a baseline, not a top.
    private function centeredText($canvas, $font, int $baseline, int $size, string $text, array $rgb): void
    {
        $color = imagecolorallocate($canvas, $rgb[0], $rgb[1], $rgb[2]);

        // Keep a little breathing room on each side of the card.
        $max = self::W - (2 * self::MARGIN);
        $size = $this->fitFontSize($font, $size, $text, $max);
        if ($size < 8) {
            return;
        }

        $width = $this->textWidth($font, $size, $text);
        imagettftext($canvas, $size, 0, (int) round((self::W - $width) / 2), $baseline, $color, $font, $text);
    }

    /**
     * The largest size at or below $size that still renders $text within
     * $maxWidth pixels — so a long name shrinks instead of being cut off.
     */
    private function fitFontSize(string $font, int $size, string $text, float $maxWidth): int
    {
        for ($s = $size; $s > 8; $s--) {
            if ($this->textWidth($font, $s, $text) <= $maxWidth) {
                return $s;
            }
        }

        return $s;
    }

    private function textWidth(string $font, int $size, string $text): float
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return $box ? ($box[2] - $box[0]) : 0.0;
    }

    /**
     * A TrueType font to draw the text with.
     *
     * The fonts bundled in resources/fonts come FIRST, because a bare web
     * host does not ship any — the shared host this runs on has no font at
     * all, and the card came out with the seal and the code but no name on
     * it. DejaVu Sans is bundled for exactly that reason: it is free to
     * redistribute, so the card looks the same on every server.
     *
     * A server font is used only when the bundled pair is missing. When
     * neither is there the card is still produced — it just carries the
     * seal and the code without the two text lines, rather than failing the
     * download.
     */
    private function font(bool $bold = false): ?string
    {
        $candidates = array_filter([
            // Bundled with the app — always present once deployed.
            resource_path('fonts/' . ($bold ? 'bold' : 'regular') . '.ttf'),
            // Fallbacks for a server that has fonts of its own.
            '/usr/share/fonts/truetype/dejavu/DejaVuSans' . ($bold ? '-Bold' : '') . '.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans' . ($bold ? '-Bold' : '-Regular') . '.ttf',
            'C:/Windows/Fonts/arial' . ($bold ? 'bd' : '') . '.ttf',
            'C:/Windows/Fonts/calibri' . ($bold ? 'b' : '') . '.ttf',
        ], 'is_file');

        return $candidates ? reset($candidates) : null;
    }

    /**
     * Scale an image to a target height (or width when it is taller than it
     * is wide) and flatten it onto white, so it can be copied onto the card
     * with a plain imagecopy().
     *
     * The seal is only ever shrunk, and the code is copied 1:1, so the
     * resample here is between two freshly-created truecolor images — never
     * straight onto the card, which is where GD's resample goes blank.
     */
    private function scaleTo(\GdImage $image, int $sourceWidth, int $targetHeight): \GdImage
    {
        $ratio = $targetHeight / imagesy($image);
        $w = max(1, (int) round($sourceWidth * $ratio));
        $h = max(1, $targetHeight);

        $flat = $this->flatten($image);
        $scaled = imagecreatetruecolor($w, $h);
        imagefilledrectangle($scaled, 0, 0, $w, $h, imagecolorallocate($scaled, 255, 255, 255));
        imagealphablending($scaled, true);
        imagecopyresampled($scaled, $flat, 0, 0, 0, 0, $w, $h, imagesx($flat), imagesy($flat));

        return $scaled;
    }

    /**
     * Paint an image's pixels onto an opaque white sheet.
     *
     * Both the seal and the code arrive as PNGs with a transparent
     * background. Copied straight onto the card they vanish, because the
     * card is drawn with alpha blending OFF (see build()), which replaces
     * each pixel instead of mixing it. Compositing them here first — over
     * white — gives them something solid to bring along.
     */
    private function flatten(\GdImage $image): \GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);

        $flat = imagecreatetruecolor($w, $h);
        imagefilledrectangle($flat, 0, 0, $w, $h, imagecolorallocate($flat, 255, 255, 255));
        imagealphablending($flat, true);
        imagecopy($flat, $image, 0, 0, 0, 0, $w, $h);

        return $flat;
    }

    /**
     * The university seal as a GD image, or null when neither copy of the
     * asset survived a deployment.
     *
     * @return array{0: \GdImage, 1: int}|null  [image, width]
     */
    private function logoSource(): ?array
    {
        foreach ([resource_path('assets/logo.png'), public_path('images/logo.png')] as $path) {
            if (!is_file($path)) {
                continue;
            }

            $image = @imagecreatefrompng($path) ?: null;
            if ($image) {
                return [$image, imagesx($image)];
            }

            $image = @imagecreatefromjpeg($path) ?: null;
            if ($image) {
                return [$image, imagesx($image)];
            }
        }

        return null;
    }

    /**
     * The code as a GD image.
     *
     * It is REBUILT from the vehicle rather than lifted out of the stored
     * SVG — GD draws raster images — with the same encrypted
     * "sr_code|sticker_number" payload the scanner expects. The ciphertext is
     * fresh each time, but the gate only decrypts what it scans and gets the
     * same student back either way.
     */
    private function qrSource(string $srCode, string $stickerNumber, ?string $qrPayload = null): \GdImage
    {
        // The vehicle's OWN payload when it has one, so the card carries the
        // same code as the panel and as the sticker on the vehicle.
        // Encrypting here is only a fallback for a vehicle that has none
        // stored yet.
        $data = $qrPayload ?: Crypt::encryptString($srCode . '|' . $stickerNumber);

        $png = (new Builder(
            data: $data,
            writer: new PngWriter(),
            size: self::QR_SIZE,
        ))->build()->getString();

        // tempnam() has already made the file — GD wants a path, and the
        // reader needs the extension to pick the loader.
        $file = tempnam(sys_get_temp_dir(), 'sqi');
        file_put_contents($file, $png);
        $this->tempFiles[] = $file;

        $image = @imagecreatefromstring($png);
        if (!$image) {
            // A blank square is still a printable card; the seal and the
            // name above it still say whose it is.
            $image = imagecreatetruecolor(self::QR_SIZE, self::QR_SIZE);
            imagefilledrectangle($image, 0, 0, self::QR_SIZE, self::QR_SIZE, imagecolorallocate($image, 255, 255, 255));
        }

        return $image;
    }
}