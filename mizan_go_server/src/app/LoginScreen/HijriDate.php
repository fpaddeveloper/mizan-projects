<?php

namespace App\LoginScreen;

use Carbon\CarbonInterface;

/**
 * The tabular Hijri date the app shows on the login screen (same arithmetic as
 * `HijriDate` in the app), so the admin can see whether it needs an offset to
 * match the official date.
 */
final class HijriDate
{
    private const MONTHS = [
        'Muharram', 'Safar', 'Rabiul Awal', 'Rabiul Akhir', 'Jumadil Awal', 'Jumadil Akhir',
        'Rajab', "Sya'ban", 'Ramadan', 'Syawal', "Dzulqa'dah", 'Dzulhijjah',
    ];

    public static function format(CarbonInterface $date, int $offsetDays = 0): string
    {
        $day = $date->copy()->startOfDay()->addDays($offsetDays);
        $julian = intdiv(gmmktime(0, 0, 0, $day->month, $day->day, $day->year), 86400) + 2440588;

        $l = $julian - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = intdiv(10985 - $l, 5316) * intdiv(50 * $l, 17719) + intdiv($l, 5670) * intdiv(43 * $l, 15238);
        $l = $l - intdiv(30 - $j, 15) * intdiv(17719 * $j, 50) - intdiv($j, 16) * intdiv(15238 * $j, 43) + 29;
        $month = intdiv(24 * $l, 709);

        return sprintf('%d %s %d', $l - intdiv(709 * $month, 24), self::MONTHS[$month - 1], 30 * $n + $j - 30);
    }
}
