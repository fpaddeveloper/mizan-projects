<?php

namespace App\Push;

use App\Models\SalesPerson;
use App\Models\User;
use App\Race\RaceBoardService;
use App\Race\RaceMetric;
use Illuminate\Support\Collection;

/**
 * Fills a reminder's words for one person. Besides {name}, the race words come from
 * the ranking the app opens on: today's acquisition among people with the same role.
 * One instance keeps each role's ranking, so a whole send loads each ranking once.
 */
class ReminderText
{
    public const WORDS = [
        '{name}' => 'their first name',
        '{rank}' => 'their place in the race',
        '{top_name}' => 'who is #1 in their race',
        '{gap}' => 'the Rupiah they need to pass the next person',
    ];

    private const RACE_WORDS = ['{rank}', '{top_name}', '{gap}'];

    /** @var array<string, Collection> */
    private array $rankings = [];

    public function __construct(private RaceBoardService $race) {}

    /**
     * Title and body for $user, or null when they need race numbers this person doesn't
     * have (not in the race, or {gap} for whoever is #1), so they don't get it at all.
     *
     * @return array{0: string, 1: string}|null
     */
    public function render(string $title, string $body, User $user): ?array
    {
        $first = strtok(trim($user->name), ' ') ?: $user->name;
        $words = ['{name}' => $first, '{nama}' => $first];

        if (str_contains($title.$body, '{rank}') || str_contains($title.$body, '{top_name}') || str_contains($title.$body, '{gap}')) {
            $words += $this->race($user) ?? [];
        }
        $filled = [strtr($title, $words), strtr($body, $words)];
        foreach (self::RACE_WORDS as $word) {
            if (str_contains($filled[0].$filled[1], $word)) {
                return null;
            }
        }

        return $filled;
    }

    /** Sample words for the admin preview. */
    public static function sample(string $text): string
    {
        return strtr($text, ['{name}' => 'Budi', '{nama}' => 'Budi', '{rank}' => '12', '{top_name}' => 'Siti Nurhaliza', '{gap}' => 'Rp 12,5 jt']);
    }

    /** "Rp 850 rb", "Rp 12,5 jt", "Rp 1,2 M". */
    public static function rupiah(float $amount): string
    {
        [$value, $unit] = match (true) {
            $amount >= 1e9 => [$amount / 1e9, 'M'],
            $amount >= 1e6 => [$amount / 1e6, 'jt'],
            default => [$amount / 1e3, 'rb'],
        };
        $text = number_format($value, $value >= 100 ? 0 : 1, ',', '.');

        return 'Rp '.(str_ends_with($text, ',0') ? substr($text, 0, -2) : $text).' '.$unit;
    }

    /** @return array<string, string>|null */
    private function race(User $user): ?array
    {
        $code = $user->marketing_name;
        if (! $code) {
            return null;
        }
        $role = SalesPerson::where('marketing_name', $code)->value('kode_jabatan');
        $ranking = $this->rankings[$role ?? ''] ??= $this->race->todayRanking(RaceMetric::Acquisition, $role);
        $i = $ranking->search(fn (array $row) => $row['marketing_name'] === $code);
        if ($i === false) {
            return null;
        }

        $mine = $ranking[$i];
        $words = ['{rank}' => (string) $mine['rank'], '{top_name}' => $ranking[0]['name']];
        // To the nearest person with more: people with the same amount are passed together
        for ($j = $i - 1; $j >= 0; $j--) {
            if ($ranking[$j]['value'] > $mine['value']) {
                $words['{gap}'] = self::rupiah($ranking[$j]['value'] - $mine['value']);
                break;
            }
        }

        return $words;
    }
}
