<?php

namespace App\Helpers;

class CodingDay
{
    protected static $map = [
        'Monday'    => [8, 7],
        'Tuesday'   => [6, 5],
        'Wednesday' => [4, 3],
        'Thursday'  => [2, 1],
        'Friday'    => [0, 9],
    ];

    public static function forSticker(string $stickerNumber): string
    {
        $last = (int) substr(preg_replace('/[^0-9]/', '', $stickerNumber), -1);
        $today = now()->format('l');

        if (in_array($today, ['Saturday', 'Sunday'])) {
            return "No coding on $today";
        }

        $todayDigits = self::$map[$today] ?? [];

        if (in_array($last, $todayDigits)) {
            return $today;
        }

        foreach (self::$map as $day => $digits) {
            if (in_array($last, $digits)) {
                return $day;
            }
        }

        return $today;
    }
}
