<?php

namespace App\Helpers;

/**
 * CodingDay — the website's "coding day calculator".
 *
 * The coding scheme (number coding of the Batangas area):
 *   Monday    -> sticker endings 0, 9
 *   Tuesday   -> sticker endings 7, 8
 *   Wednesday -> sticker endings 5, 6
 *   Thursday  -> sticker endings 3, 4
 *   Friday    -> sticker endings 1, 2
 *
 * The Pi kiosk has its own copy of this logic
 * (pi-kiosk/coding_day.py) — to display the coding day on the LCD
 * even offline. SYNC it when anything changes! (The logic must match)
 */
class CodingDay
{
    // The map: day -> which last digit is banned (coded)
    protected static $map = [
        'Monday'    => [0, 9],
        'Tuesday'   => [7, 8],
        'Wednesday' => [5, 6],
        'Thursday'  => [3, 4],
        'Friday'    => [1, 2],
    ];

    /**
     * Determine the coding day of a vehicle based on its sticker number.
     *
     * @param string $stickerNumber e.g. "S26-001"
     * @return string the coding day (e.g. "Friday")
     */
    public static function forSticker(string $stickerNumber): string
    {
        // Get the last digit: remove all non-numbers, then take
        // the last character (e.g. "S26-001" -> "1").
        $digits = preg_replace('/[^0-9]/', '', $stickerNumber);

        if ($digits === '') {
            return 'None';
        }

        $last = (int) substr($digits, -1);

        foreach (self::$map as $day => $digits) {
            if (in_array($last, $digits)) {
                return $day;
            }
        }

        return 'None';
    }
}
