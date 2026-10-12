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
    // Card sheet, in millimetres — the unit FPDF is constructed with.
    private const PAGE_W = 100.0;
    private const PAGE_H = 140.0;

    // Card contents, measured from the sheet's top edge.
    private const LOGO_TOP = 6.0;
    private const LOGO_H = 16.0;
    private const HEADER_TOP = 24.0;
    private const NAME_TOP = 31.0;
    private const QR_TOP = 42.0;
    private const QR_SIZE = 52.0;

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
            // The cut line, so two stickers fit one printed sheet.
            $pdf->SetDrawColor(200, 200, 200);
            $pdf->SetLineWidth(0.2);
            $pdf->Line(self::PAGE_W / 2, 4, self::PAGE_W / 2, self::PAGE_H - 4);

            if ($logo && $logoRatio) {
                $logoW = self::LOGO_H * $logoRatio;
                $pdf->Image($logo, (self::PAGE_W - $logoW) / 2, self::LOGO_TOP, $logoW, self::LOGO_H, 'png');
            }

            $pdf->SetTextColor(139, 0, 0);
            $pdf->SetFont('Arial', '', 10);
            $pdf->SetXY(0, self::HEADER_TOP);
            $pdf->Cell(self::PAGE_W, 5, self::HEADER, 0, 1, 'C');

            // The name the guard reads off the sticker.
            $pdf->SetTextColor(17, 17, 17);
            $pdf->SetFont('Arial', 'B', 13);
            $pdf->SetXY(0, self::NAME_TOP);
            $pdf->Cell(self::PAGE_W, 6, NameFormat::forQr($studentName), 0, 1, 'C');

            // The code, centred so it keeps its quiet zone.
            $pdf->Image(
                $this->qrPng($srCode, (string) $stickerNumber),
                (self::PAGE_W - self::QR_SIZE) / 2,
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