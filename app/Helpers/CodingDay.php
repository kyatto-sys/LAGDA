<?php

namespace App\Helpers;

/**
 * CodingDay — ang "coding day calculator" ng website.
 *
 * Ang coding scheme (number coding ng Batangas area):
 *   Monday    -> sticker endings na 0, 9
 *   Tuesday   -> sticker endings na 7, 8
 *   Wednesday -> sticker endings na 5, 6
 *   Thursday  -> sticker endings na 3, 4
 *   Friday    -> sticker endings na 1, 2
 *   Weekend   -> walang coding
 *
 * Ang Pi kiosk ay may sariling kopya ng logic na ito
 * (pi-kiosk/coding_day.py) — para maipakita ang coding day sa LCD
 * kahit offline. I-SYNC ito kapag may binago! (Dapat pareho ang logic)
 */
class CodingDay
{
    // Ang mapa: araw -> anong huling digit ang bawal (naka-code)
    protected static $map = [
        'Monday'    => [0, 9],
        'Tuesday'   => [7, 8],
        'Wednesday' => [5, 6],
        'Thursday'  => [3, 4],
        'Friday'    => [1, 2],
    ];

    /**
     * Alamin ang coding day ng isang sasakyan batay sa sticker number nito.
     *
     * @param string $stickerNumber hal. "S26-001"
     * @return string ang araw ng coding (hal. "Monday") o "No coding on ..."
     *
     * Logic:
     *   1. Kunin ang huling DIGIT ng sticker (mga letra ay hindi pinapansin).
     *   2. Kung weekend -> walang coding.
     *   3. Kung ang huling digit ay nasa coding map NGAYONG araw -> coding today.
     *   4. Kung hindi, hanapin kung saang araw na-coding ang digit na ito.
     *   5. Fallback: ngayong araw.
     */
    public static function forSticker(string $stickerNumber): string
    {
        // Kunin ang huling digit: alisin ang lahat ng hindi-number, tapos kunin
        // ang huling character (hal. "S26-001" -> "1").
        $last = (int) substr(preg_replace('/[^0-9]/', '', $stickerNumber), -1);
        $today = now()->format('l');   // kasalukuyang araw (hal. "Thursday")

        // Weekend — walang coding.
        if (in_array($today, ['Saturday', 'Sunday'])) {
            return "No coding on $today";
        }

        // Coding ba NGAYON? (hal. sticker na nagtatapos sa 3 o 4 sa Miyerkules)
        $todayDigits = self::$map[$today] ?? [];

        if (in_array($last, $todayDigits)) {
            return $today;
        }

        // Hindi ngayon — hanapin saang araw na-coding ang digit na ito.
        foreach (self::$map as $day => $digits) {
            if (in_array($last, $digits)) {
                return $day;
            }
        }

        return $today;   // fallback (hindi dapat maabot, pero ligtas lang)
    }
}
