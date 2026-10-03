<?php

namespace App\Helpers;

// PROVINCE HELPER — maps the 3-letter province codes stored in the
// registration forms (e.g. "BTG") to full names ("Batangas").
// Shared by the admin account detail page and the formal print form
// so both always show the same names.
class PhilippineProvinces
{
    public const MAP = [
        'MM' => 'Metro Manila', 'ABR' => 'Abra', 'APA' => 'Apayao', 'BEN' => 'Benguet', 'IFU' => 'Ifugao',
        'KAL' => 'Kalinga', 'MOU' => 'Mountain Province', 'ILN' => 'Ilocos Norte', 'ILS' => 'Ilocos Sur',
        'LUN' => 'La Union', 'PAN' => 'Pangasinan', 'BTN' => 'Batanes', 'CAG' => 'Cagayan', 'ISA' => 'Isabela',
        'NUV' => 'Nueva Vizcaya', 'QUI' => 'Quirino', 'AUR' => 'Aurora', 'BAN' => 'Bataan', 'BUL' => 'Bulacan',
        'NUE' => 'Nueva Ecija', 'PAM' => 'Pampanga', 'TAR' => 'Tarlac', 'ZMB' => 'Zambales', 'BTG' => 'Batangas',
        'CAV' => 'Cavite', 'LAG' => 'Laguna', 'QUE' => 'Quezon', 'RIZ' => 'Rizal', 'MAD' => 'Marinduque',
        'MDC' => 'Occidental Mindoro', 'MDR' => 'Oriental Mindoro', 'PLW' => 'Palawan', 'ROM' => 'Romblon',
        'ALB' => 'Albay', 'CAN' => 'Camarines Norte', 'CAS' => 'Camarines Sur', 'CAT' => 'Catanduanes',
        'MAS' => 'Masbate', 'SOR' => 'Sorsogon', 'AKL' => 'Aklan', 'ANT' => 'Antique', 'CAP' => 'Capiz',
        'GUI' => 'Guimaras', 'ILI' => 'Iloilo', 'NEC' => 'Negros Occidental', 'BOH' => 'Bohol', 'CEB' => 'Cebu',
        'NER' => 'Negros Oriental', 'SIG' => 'Siquijor', 'BIL' => 'Biliran', 'EAS' => 'Eastern Samar',
        'LEY' => 'Leyte', 'NSA' => 'Northern Samar', 'WSA' => 'Samar', 'SLE' => 'Southern Leyte',
        'ZAN' => 'Zamboanga del Norte', 'ZAS' => 'Zamboanga del Sur', 'ZSI' => 'Zamboanga Sibugay',
        'BUK' => 'Bukidnon', 'CAM' => 'Camiguin', 'LAN' => 'Lanao del Norte', 'MSC' => 'Misamis Occidental',
        'MSR' => 'Misamis Oriental', 'COM' => 'Compostela Valley', 'DAV' => 'Davao del Norte',
        'DAS' => 'Davao del Sur', 'DAC' => 'Davao Occidental', 'DAO' => 'Davao Oriental', 'NCO' => 'Cotabato',
        'SAR' => 'Sarangani', 'SCO' => 'South Cotabato', 'SUK' => 'Sultan Kudarat', 'AGN' => 'Agusan del Norte',
        'AGS' => 'Agusan del Sur', 'DIN' => 'Dinagat Islands', 'SUN' => 'Surigao del Norte',
        'SUR' => 'Surigao del Sur', 'BAS' => 'Basilan', 'LAS' => 'Lanao del Sur', 'MAG' => 'Maguindanao',
        'SLU' => 'Sulu', 'TAW' => 'Tawi-tawi',
    ];

    // Full province name for a code ("btg" -> "Batangas").
    // Unknown or empty values are returned as-is.
    public static function name(?string $code): string
    {
        if (!$code) {
            return '';
        }

        return self::MAP[strtoupper($code)] ?? $code;
    }
}
