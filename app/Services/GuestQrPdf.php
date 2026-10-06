<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use FPDF;
use Illuminate\Support\Facades\Crypt;

// PRINTS every guest slot's QR code onto a real PDF — the document the
// "Print All QR Codes" button hands to the browser, instead of the
// print-friendly web page it used to open.
//
// The layout is the one that page already drew: every slot gets its own
// bordered card carrying the BatStateU logo, the university line, the code
// itself and the slot number, three cards across and four down, so a sheet
// can be cut up and handed to visitors as they arrive (20 slots over two
// A4 sheets).
//
// The QR is REBUILT from the slot code rather than lifted out of the stored
// SVG — PDFs take PNG/JPEG, not vector markup — with exactly the payload the
// seeder writes ("guest|GUEST-001"). The ciphertext is fresh each time, but
// the gate only ever DECRYPTS what it scans, and that gives back the same
// slot either way.
class GuestQrPdf
{
    // A4 portrait, in millimetres — the unit FPDF is constructed with.
    private const PAGE_W = 210.0;
    private const PAGE_H = 297.0;

    // Sheet margins, and the gutters left between cards.
    private const MARGIN_X = 10.0;
    private const MARGIN_TOP = 12.0;
    private const MARGIN_BOTTOM = 10.0;
    private const GAP = 4.0;

    // 3 across, 4 down — 12 cards per sheet.
    private const COLUMNS = 3;
    private const ROWS = 4;

    // Card contents, measured from the card's own top-left corner.
    private const LOGO_TOP = 3.0;
    private const LOGO_H = 7.0;
    private const HEADER_TOP = 10.5;
    private const QR_TOP = 15.0;
    private const QR_SIZE = 40.0;
    private const CODE_TOP = 56.0;

    private const HEADER = 'Batangas State University';

    // Temporary PNGs FPDF has to read off disk — removed once the sheet is
    // built, so a busy admin cannot fill the temp directory with QR codes.
    /** @var string[] */
    private array $tempFiles = [];

    public function fill(array $slots): string
    {
        $cellW = (self::PAGE_W - 2 * self::MARGIN_X - (self::COLUMNS - 1) * self::GAP) / self::COLUMNS;
        $cellH = (self::PAGE_H - self::MARGIN_TOP - self::MARGIN_BOTTOM - (self::ROWS - 1) * self::GAP) / self::ROWS;
        $perPage = self::COLUMNS * self::ROWS;

        $logo = $this->logo();
        $logoRatio = $logo ? $this->ratio($logo) : null;

        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetTitle('Guest QR Codes');
        // The grid starts its own pages. FPDF's automatic break triggers at
        // y=277 (page height 297 minus its 20mm bottom margin), which sits
        // just ABOVE the last row's slot caption — so that caption kept
        // opening a page of its own and a full sheet of 12 came out as 5.
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        try {
            foreach (array_values($slots) as $i => $slot) {
                // Every full sheet starts a fresh page.
                if ($i > 0 && $i % $perPage === 0) {
                    $pdf->AddPage();
                }

                $col = $i % self::COLUMNS;
                $row = intdiv($i % $perPage, self::COLUMNS);
                $x = self::MARGIN_X + $col * ($cellW + self::GAP);
                $y = self::MARGIN_TOP + $row * ($cellH + self::GAP);

                // The card.
                $pdf->Rect($x, $y, $cellW, $cellH);

                if ($logo && $logoRatio) {
                    $logoW = self::LOGO_H * $logoRatio;
                    $pdf->Image($logo, $x + ($cellW - $logoW) / 2, $y + self::LOGO_TOP, $logoW, self::LOGO_H, 'png');
                }

                $pdf->SetFont('Arial', 'B', 8);
                $pdf->SetXY($x, $y + self::HEADER_TOP);
                $pdf->Cell($cellW, 4, self::HEADER, 0, 1, 'C');

                // The code, sized and centred so it keeps its quiet zone.
                $pdf->Image(
                    $this->qrPng((string) $slot->slot_code),
                    $x + ($cellW - self::QR_SIZE) / 2,
                    $y + self::QR_TOP,
                    self::QR_SIZE,
                    self::QR_SIZE,
                    'png'
                );

                $pdf->SetFont('Arial', 'B', 11);
                $pdf->SetXY($x, $y + self::CODE_TOP);
                $pdf->Cell($cellW, 6, (string) $slot->slot_code, 0, 1, 'C');
            }

            return $pdf->Output('S');
        } finally {
            foreach ($this->tempFiles as $file) {
                @unlink($file);
            }
            $this->tempFiles = [];
        }
    }

    // Draw the slot's QR as a PNG on disk and hand back its path — FPDF takes
    // a file, not raw bytes, and caches images by that path, so every code
    // needs a name of its own.
    private function qrPng(string $slotCode): string
    {
        $png = (new Builder(
            data: Crypt::encryptString('guest|' . $slotCode),
            writer: new PngWriter(),
            size: 400,
        ))->build()->getString();

        // tempnam() has already made the file — FPDF only needs the bytes and
        // the type passed alongside, so no extension is needed here.
        $file = tempnam(sys_get_temp_dir(), 'gqr');
        file_put_contents($file, $png);
        $this->tempFiles[] = $file;

        return $file;
    }

    // The university logo — same asset the print page showed. Served from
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
