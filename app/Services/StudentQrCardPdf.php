<?php

namespace App\Services;

use App\Helpers\NameFormat;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use FPDF;
use Illuminate\Support\Facades\Crypt;

// ONE printable QR card for a student's vehicle — the same sheet the Print
// button shows on screen, handed to the browser as a PDF by the Download
// button, so what the student prints and what they save are the same
// document.
//
// The layout matches the screen card: the university seal, the university
// line in maroon, the student's name in caps, then the code. It is built on
// a 100x140mm sheet (about half of A4) with a cut line down the middle, so
// a sheet of two prints one sticker and can be trimmed.
//
// The QR is REBUILT from the vehicle rather than lifted out of the stored
// SVG — PDFs take PNG, not vector markup — with the same encrypted
// "sr_code|sticker_number" payload the scanner expects. The ciphertext is
// fresh each time, but the gate only decrypts what it scans and gets the
// same student back either way.
class StudentQrCardPdf
{
    // Card sheet, in millimetres — the unit FPDF is constructed with. This is
    // the whole page: one sticker per sheet, so the layout fills it rather
    // than leaving a wide empty band underneath the code.
    private const PAGE_W = 100.0;
    private const PAGE_H = 140.0;

    // Card contents, measured from the sheet's top edge.
    private const MARGIN_X = 8.0;
    private const LOGO_TOP = 7.0;
    private const LOGO_H = 19.0;
    private const HEADER_TOP = 32.0;
    private const NAME_TOP = 40.0;
    private const QR_TOP = 50.0;
    // The code takes the full width between the margins — the sticker is
    // mostly code, so the code gets most of the sheet.
    private const QR_SIZE = 84.0;

    private const HEADER = 'Batangas State University';

    /** @var string[] */
    private array $tempFiles = [];

    /**
     * Build the card for one vehicle and hand back the PDF bytes.
     */
    public function build(string $srCode, string $studentName, ?string $stickerNumber): string
    {
        $logo = $this->logo();
        $logoRatio = $logo ? $this->ratio($logo) : null;

        $pdf = new FPDF('P', 'mm', [self::PAGE_W, self::PAGE_H]);
        $pdf->SetTitle('Student QR Code');
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        try {
            // One sticker fills the sheet: no cut line and no empty band.
            // The seal, the university line and the name sit above the code,
            // and the code runs to within a few millimetres of the bottom.
            if ($logo && $logoRatio) {
                $logoW = self::LOGO_H * $logoRatio;
                $pdf->Image($logo, (self::PAGE_W - $logoW) / 2, self::LOGO_TOP, $logoW, self::LOGO_H, 'png');
            }

            $pdf->SetTextColor(139, 0, 0);
            $pdf->SetFont('Arial', '', 11);
            $pdf->SetXY(0, self::HEADER_TOP);
            $pdf->Cell(self::PAGE_W, 5, self::HEADER, 0, 1, 'C');

            // The name the guard reads off the sticker.
            $pdf->SetTextColor(17, 17, 17);
            $pdf->SetFont('Arial', 'B', 14);
            $pdf->SetXY(0, self::NAME_TOP);
            $pdf->Cell(self::PAGE_W, 6, NameFormat::forQr($studentName), 0, 1, 'C');

            // The code, centred so it keeps its quiet zone.
            $pdf->Image(
                $this->qrPng($srCode, (string) $stickerNumber),
                self::MARGIN_X,
                self::QR_TOP,
                self::QR_SIZE,
                self::QR_SIZE,
                'png'
            );

            return $pdf->Output('S');
        } finally {
            foreach ($this->tempFiles as $file) {
                @unlink($file);
            }
            $this->tempFiles = [];
        }
    }

    // Draw the vehicle's QR as a PNG on disk and hand back its path — FPDF
    // takes a file, not raw bytes, and caches images by that path, so every
    // code needs a name of its own.
    private function qrPng(string $srCode, string $stickerNumber): string
    {
        $png = (new Builder(
            data: Crypt::encryptString($srCode . '|' . $stickerNumber),
            writer: new PngWriter(),
            size: 400,
        ))->build()->getString();

        // tempnam() has already made the file — FPDF only needs the bytes and
        // the type passed alongside, so no extension is needed here.
        $file = tempnam(sys_get_temp_dir(), 'sqr');
        file_put_contents($file, $png);
        $this->tempFiles[] = $file;

        return $file;
    }

    // The university logo — same asset the print page shows. Served from
    // resources when it is there, falling back to the copy kept in public/,
    // and simply left off when neither survives a deployment.
    private function logo(): ?string
    {
        foreach ([resource_path('assets/logo.png'), public_path('images/logo.png')] as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function ratio(string $path): ?float
    {
        $size = @getimagesize($path);

        return ($size && $size[1]) ? $size[0] / $size[1] : null;
    }
}