<?php

namespace App\Services;

use setasign\Fpdi\Fpdi;

// FILLS the official Vehicle Registration Form PDF (BatStateU-FO-SEC-04)
// with a student's approved registration data.
//
// How it works: the blank template is imported as a background page
// (FPDI) and each value is written in Times-Bold exactly on top of the
// form's write-on lines. Coordinates below are in PDF points measured
// from the template itself (page is 612 x 1008 pt, origin bottom-left).
//
// The sheet holds TWO identical copies (top: sections I-IV, bottom:
// sections V-VIII), but only the FIRST one is ever written. It carries
// exactly ONE vehicle: Vehicle 1 in the VEHICLE 1 column, or a later
// vehicle (or a verify-page application) in the VEHICLE 2 (Optional)
// column beside it. The second copy stays exactly as the blank template
// prints it, so the first table is the only one that ever holds values.
class VehicleRegistrationPdf
{
    // Blank template (tracked in git, deployed with the project).
    public const TEMPLATE = 'forms/vehicle-registration-form.pdf';

    // Value font.
    private const FONT = 'Times';

    private const SIZE = 11.0;

    private const MIN_SIZE = 7.5;

    // [x_pt, baseline_pt, max_width_pt] per field, per copy.
    // Copy 1 = top form (I-IV), Copy 2 = bottom form (V-VIII).
    private const COPY1 = [
        'v1_sticker' => [117.0, 885.5, 92],
        'v2_sticker' => [240.8, 885.5, 105],
        'v1_plate'   => [117.0, 870.9, 92],
        'v2_plate'   => [240.8, 870.9, 105],
        'v1_state'   => [117.0, 855.7, 92],
        'v2_state'   => [240.8, 855.7, 105],
        'v1_model'   => [117.0, 840.3, 92],
        'v2_model'   => [240.8, 840.3, 105],
        'v1_color'   => [117.0, 825.1, 92],
        'v2_color'   => [240.8, 825.1, 105],
        'student_id' => [520.0, 809.7, 46],
        'full_name'  => [103.6, 779.6, 124],
        'curr_addr'  => [315.1, 779.6, 250],
        'city'       => [76.6, 764.9, 150],
        'prov'       => [290.6, 764.9, 148],
        'postal'     => [506.6, 764.9, 58],
        'cell'       => [128.5, 749.5, 100],
        'owner'      => [166.6, 734.3, 395],
        'perm_addr'  => [142.1, 719.5, 170],
        'owner_city' => [353.6, 719.5, 86],
        'owner_prov' => [497.6, 719.5, 68],
        'req_name'   => [62.0, 651.0, 128],
        'req_date'   => [62.0, 624.8, 150],
    ];

    private const COPY2 = [
        'v1_sticker' => [117.0, 431.5, 92],
        'v2_sticker' => [240.8, 431.5, 105],
        'v1_plate'   => [117.0, 417.2, 92],
        'v2_plate'   => [240.8, 417.2, 105],
        'v1_state'   => [117.0, 401.8, 92],
        'v2_state'   => [240.8, 401.8, 105],
        'v1_model'   => [117.0, 386.6, 92],
        'v2_model'   => [240.8, 386.6, 105],
        'v1_color'   => [117.0, 371.2, 92],
        'v2_color'   => [240.8, 371.2, 105],
        'student_id' => [520.0, 356.0, 46],
        'full_name'  => [103.6, 325.9, 124],
        'curr_addr'  => [315.1, 325.9, 250],
        'city'       => [76.6, 311.0, 150],
        'prov'       => [290.6, 311.0, 148],
        'postal'     => [506.6, 311.0, 58],
        'cell'       => [128.5, 296.2, 100],
        'owner'      => [160.0, 272.7, 407],
        'perm_addr'  => [142.1, 249.1, 170],
        'owner_city' => [353.6, 249.1, 86],
        'owner_prov' => [497.6, 249.1, 68],
        'req_name'   => [62.0, 180.5, 128],
        'req_date'   => [62.0, 154.6, 150],
    ];

    // 9.2pt checkbox squares for the "Student" option, both copies.
    private const STUDENT_BOX = [
        [159.4, 793.8],
        [159.4, 339.9],
    ];

    private const PAGE_W_PT = 612.0;

    private const PAGE_H_PT = 1008.0;

    /**
     * Copy 1 (sections I-IV) carries ONE vehicle: the primary one in its
     * VEHICLE 1 column, or an optional one in the VEHICLE 2 (Optional)
     * column beside it — one or the other, never both, so the sheet itself
     * states which vehicle is being printed. Copy 2 (sections V-VIII) is
     * written only when a $d['v2'] is handed in, and nothing passes one
     * today: Manage Account prints a single vehicle onto the first copy.
     */
    /**
     * $d keys: full_name, sr_code, contact, street, city, prov, postal,
     * owner, owner_street, owner_city, owner_prov, req_date,
     * v1 => [sticker, plate, model, color], v2 => same|null,
     * v1_optional => same|null (one application, top copy only).
     */
    public function fill(array $d): string
    {
        // Resolved from this file's location so it works with or
        // without a booted Laravel app (also handy for tests).
        $template = dirname(__DIR__, 2) . '/resources/' . self::TEMPLATE;
        if (!is_file($template)) {
            throw new \RuntimeException('Registration form template missing: ' . self::TEMPLATE);
        }

        $pdf = new Fpdi('P', 'mm', 'Legal');
        $pdf->setSourceFile($template);
        $tpl = $pdf->importPage(1);
        $pdf->AddPage();
        $pdf->useTemplate($tpl);

        $pdf->SetTextColor(0, 0, 0);

        $v1 = $d['v1'];
        $v2 = $d['v2'] ?? null;
        // Form 1's Optional column, used by both print paths: a verify
        // application claims it alone — VEHICLE 1 is left exactly as the
        // blank template prints it — and Manage Account reaches it through
        // the Vehicle 2 tab. Either way the sheet names the column this
        // vehicle belongs to instead of implying a second one.
        $v1opt = $d['v1_optional'] ?? null;
        if ($v1opt) {
            $v1 = null;
        }

        // Copy 1: the primary vehicle, or the application's Optional column.
        $this->writeCopy($pdf, self::COPY1, $d, $v1, $v1opt);
        $this->checkBox($pdf, self::STUDENT_BOX[0]);

        // Copy 2: only when a second vehicle exists (optional column).
        if ($v2) {
            $this->writeCopy($pdf, self::COPY2, $d, null, $v2);
            $this->checkBox($pdf, self::STUDENT_BOX[1]);
        }

        return $pdf->Output('S');
    }

    // Check one "Student" box: [$boxX_pt, $boxY_pt] (9.2pt square).
    private function checkBox(Fpdi $pdf, array $box): void
    {
        $pdf->SetFont('ZapfDingbats', '', 10);
        $pdf->Text(
            ($box[0] + (9.2 - $pdf->GetStringWidth('4')) / 2) * 25.4 / 72,
            (self::PAGE_H_PT - $box[1] - 1.8) * 25.4 / 72,
            '4'
        );
    }

    private function writeCopy(Fpdi $pdf, array $copy, array $d, ?array $primary, ?array $secondary): void
    {
        $values = [
            'v1_sticker' => $primary['sticker'] ?? '',
            'v2_sticker' => $secondary['sticker'] ?? '',
            'v1_plate'   => $primary['plate'] ?? '',
            'v2_plate'   => $secondary['plate'] ?? '',
            // Province/State follows the applicant's address province and
            // only fills a column that actually holds a vehicle.
            'v1_state'   => $primary ? ($d['vehicle_prov'] ?? '') : '',
            'v2_state'   => $secondary ? ($d['vehicle_prov'] ?? '') : '',
            'v1_model'   => $primary['model'] ?? '',
            'v2_model'   => $secondary['model'] ?? '',
            'v1_color'   => $primary['color'] ?? '',
            'v2_color'   => $secondary['color'] ?? '',
            'student_id' => $d['sr_code'] ?? '',
            'full_name'  => $d['full_name'] ?? '',
            'curr_addr'  => $d['street'] ?? '',
            'city'       => $d['city'] ?? '',
            'prov'       => $d['prov'] ?? '',
            'postal'     => $d['postal'] ?? '',
            'cell'       => $d['contact'] ?? '',
            'owner'      => $d['owner'] ?? '',
            'perm_addr'  => $d['owner_street'] ?? '',
            'owner_city' => $d['owner_city'] ?? '',
            'owner_prov' => $d['owner_prov'] ?? '',
            'req_name'   => $d['full_name'] ?? '',
            'req_date'   => $d['req_date'] ?? '',
        ];

        foreach ($values as $key => $text) {
            $text = $this->safe((string) $text);
            if ($text === '' || !isset($copy[$key])) {
                continue;
            }
            [$xPt, $basePt, $maxPt] = $copy[$key];
            $this->fitText(
                $pdf,
                $xPt * 25.4 / 72,
                (self::PAGE_H_PT - $basePt) * 25.4 / 72,
                $text,
                $maxPt * 25.4 / 72
            );
        }
    }

    // Write text, shrinking the font until it fits the max width.
    private function fitText(Fpdi $pdf, float $xMm, float $yMm, string $text, float $maxWMm): void
    {
        $size = self::SIZE;
        $pdf->SetFont(self::FONT, 'B', $size);
        while ($size > self::MIN_SIZE && $pdf->GetStringWidth($text) > $maxWMm) {
            $size -= 0.5;
            $pdf->SetFont(self::FONT, 'B', $size);
        }
        $pdf->Text($xMm, $yMm, $text);
    }

    // FPDF core fonts are WinAnsi — transliterate anything outside it.
    private function safe(string $text): string
    {
        $out = @iconv('UTF-8', 'WINDOWS-1252//TRANSLIT', $text);

        return $out === false ? '' : $out;
    }
}
