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
 *   Weekend   -> no coding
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
     * @return string the coding day (e.g. "Monday") or "No coding on ..."
     *
     * Logic:
     *   1. Get the last DIGIT of the sticker (letters are ignored).
     *   2. If weekend -> no coding.
     *   3. If the last digit is in the coding map TODAY -> coding today.
     *   4. Otherwise, find which day this digit is coded.
     *   5. Fallback: today.
     */
    public static function forSticker(string $stickerNumber): string
    {
        // Get the last digit: remove all non-numbers, then take
        // the last character (e.g. "S26-001" -> "1").
        $last = (int) substr(preg_replace('/[^0-9]/', '', $stickerNumber), -1);
        $today = now()->format('l');   // current day (e.g. "Thursday")

        // Weekend — no coding.
        if (in_array($today, ['Saturday', 'Sunday'])) {
            return "No coding on $today";
        }

        // Is it coding TODAY? (e.g. a sticker ending in 3 or 4 on Wednesday)
        $todayDigits = self::$map[$today] ?? [];

        if (in_array($last, $todayDigits)) {
            return $today;
        }

        // Not today — find which day this digit is coded.
        foreach (self::$map as $day => $digits) {
            if (in_array($last, $digits)) {
                return $day;
            }
        }

        return $today;   // fallback (should not be reached, but just to be safe)
    }
}
