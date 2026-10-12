<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use FPDF;
use Illuminate\Support\Facades\Crypt;

// The QR card as a PDF — what the Download button saves.
//
// WHY IT IS JUST THE PICTURE: the card is already DRAWN as one image by
// StudentQrCardImage (the seal, the university line, the student's name,
// then the code), and that same picture is what the Print button shows. So
// the PDF places that exact image on the page instead of drawing the layout
// a second time. Print and download are then guaranteed to match — the only
// thing that differs between two students' cards is the QR code itself,
// which is exactly what is wanted. Drawing the layout twice in two
// different engines is how they drift apart in the first place.
//
// The page is the card's own shape (a 100mm-wide sticker), so the file
// holds nothing but the card.
class StudentQrCardPdf
{
    // The card's width on paper, in millimetres. The height follows the
    // picture, so the page is exactly the sticker and no more.
    private const PAGE_W = 100.0;

    /** @var string[] */
    private array $tempFiles = [];

    /**
     * Build the card for one vehicle and hand back the PDF bytes.
     */
    public function build(string $srCode, string $studentName, ?string $stickerNumber): string
    {
        // The one drawing, shared with Print.
        $png = (new StudentQrCardImage())->build($srCode, $studentName, $stickerNumber);

        $size = @getimagesizefromstring($png);
        $cardW = ($size && $size[0]) ? $size[0] : 420;
        $cardH = ($size && $size[1]) ? $size[1] : 600;

        $pageH = self::PAGE_W * ($cardH / $cardW);

        $pdf = new FPDF('P', 'mm', [self::PAGE_W, $pageH]);
        $pdf->SetTitle('Student QR Card');
        $pdf->SetAutoPageBreak(false);
        $pdf->AddPage();

        try {
            $pdf->Image($this->tempPng($png), 0, 0, self::PAGE_W, $pageH, 'png');

            return $pdf->Output('S');
        } finally {
            foreach ($this->tempFiles as $file) {
                @unlink($file);
            }
            $this->tempFiles = [];
        }
    }

    // FPDF reads images off disk, not out of memory, so the bytes are put
    // in a temporary file for the length of the build and removed after.
    private function tempPng(string $png): string
    {
        $file = tempnam(sys_get_temp_dir(), 'sqr');
        file_put_contents($file, $png);
        $this->tempFiles[] = $file;

        return $file;
    }
}