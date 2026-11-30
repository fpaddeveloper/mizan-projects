<?php

namespace App\LoginScreen;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * The Hijri date from the myQuran calendar (https://api.myquran.com/v3/doc#tag/Kalender),
 * the same service and method (Umm al-Qura) the app uses, so the admin preview matches the
 * phone. Answers are cached for a day; when the service can't be reached the local sum is
 * shown and asked again a few minutes later.
 */
class HijriCalendar
{
    public const METHOD = 'islamic-umalqura';

    private const URL = 'https://api.myquran.com/v3/cal/hijr/';

    public function format(CarbonInterface $date, int $offsetDays = 0): string
    {
        $day = $date->format('Y-m-d');
        $key = "hijri:$day:$offsetDays";
        if (($cached = Cache::get($key)) !== null) {
            return $cached;
        }

        $fromApi = $this->ask($day, $offsetDays);
        $value = $fromApi ?? HijriDate::format($date, $offsetDays);
        Cache::put($key, $value, $fromApi !== null ? now()->addDay() : now()->addMinutes(10));

        return $value;
    }

    private function ask(string $day, int $offsetDays): ?string
    {
        try {
            $json = Http::acceptJson()->timeout(4)
                ->get(self::URL.$day, array_filter(['method' => self::METHOD, 'adj' => $offsetDays ?: null]))
                ->throw()
                ->json();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
        $hijr = ($json['status'] ?? false) ? ($json['data']['hijr'] ?? null) : null;

        return is_array($hijr) && isset($hijr['day'], $hijr['monthName'], $hijr['year'])
            ? "{$hijr['day']} {$hijr['monthName']} {$hijr['year']}"
            : null;
    }
}
