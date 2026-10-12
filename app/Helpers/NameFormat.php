<?php

namespace App\Helpers;

// ONE formatting of a student's name for the printed / downloaded QR card.
//
// "DATINGALING, JANNICE E." — surname first in caps, then the given name and
// the middle initial. The guard scan card and the print card must spell a
// student the same way, so the rule lives here instead of being repeated in
// each view.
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

        $given = trim(ucfirst($firstName) . ' ' . $middleInitial);

        return strtoupper($lastName) . ', ' . $given;
    }
}