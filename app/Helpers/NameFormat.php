<?php

namespace App\Helpers;

// ONE formatting of a student's name for the printed / downloaded QR card.
//
// "DATINGALING, JANNICE E." — surname first, and the WHOLE name in capitals.
// The card is read at a glance at the gate, and mixed case crowds a small
// print. The print and the download must also spell a student the same way,
// so the rule lives here instead of being repeated in each view.
class NameFormat
{
    /**
     * "Jannice Elarmo Datingaling" -> "DATINGALING, JANNICE E."
     *
     * A single-word name comes back as-is (just upper-cased), and a missing
     * name becomes an em dash rather than an empty line on the card.
     */
    public static function forQr(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '—';
        }

        $parts = preg_split('/\s+/', $name);
        $lastName = array_pop($parts);
        $firstName = array_shift($parts);
        $middleInitial = $parts ? strtoupper(substr($parts[0], 0, 1)) . '.' : '';

        return strtoupper(trim($lastName . ', ' . $firstName . ' ' . $middleInitial));
    }
}