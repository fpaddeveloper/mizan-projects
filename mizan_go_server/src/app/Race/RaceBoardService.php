<?php

namespace App\Race;

use App\Models\SalesPerson;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Builds the sales race leaderboard for the mobile app.
 *
 * - Today: values at the latest month-end in the data.
 * - Season: the calendar year of that month. Position uses the latest
 *   month-end (it's a balance); Acquisition adds up the months since January.
 * - My Role: only people with the same kode_jabatan as the user.
 * - Top Person: everybody, labelled with the roles found in the data
 *   ("GBRM & PBRM"), so new role codes need no change here.
 * - The ranking is paged with $offset/$limit; "me" is always included and the
 *   trend only comes with the first page.
 * - A ranking is the same for everyone in it, so it is kept in the cache for
 *   ten minutes or until the next CSV upload (dataChanged()). Photos are read
 *   apart and may show up to a minute late.
 */
class RaceBoardService
{
    private const VERSION_KEY = 'race:version';

    /** The uploaded race data changed: every cached ranking is dropped. */
    public static function dataChanged(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::ulid());
    }

    public function board(?string $myCode, RaceScope $scope, RacePeriod $period, RaceMetric $metric, int $offset = 0, ?int $limit = null): array
    {
        $limit ??= config('race.list_limit');
        $latest = $this->latest($metric);
        $me = $myCode ? SalesPerson::where('marketing_name', $myCode)->first() : null;
        $role = $scope === RaceScope::MyRole ? $me?->kode_jabatan : null;

        $base = [
            'metric' => $metric->value,
            'scope' => $scope->value,
            'period' => $period->value,
            'scope_label' => $role ? "{$role} only" : 'All roles',
            'as_of' => $latest ? CarbonImmutable::parse($latest)->toDateString() : null,
            'season_year' => $latest ? CarbonImmutable::parse($latest)->year : null,
        ];
        if ($latest === null) {
            return $base + ['participants' => 0, 'offset' => $offset, 'standings' => [], 'me' => null, 'trend' => []];
        }

        $asOf = CarbonImmutable::parse($latest);
        $seasonStart = $asOf->startOfYear();
        $ranked = $this->ranked($metric, $period, $asOf, $seasonStart, $role);

        $mine = $myCode ? $ranked->firstWhere('marketing_name', $myCode) : null;
        if ($role === null) {
            $base['scope_label'] = $this->rolesLabel($ranked);
        }

        return $base + [
            'participants' => $ranked->count(),
            'offset' => $offset,
            'standings' => $ranked->slice($offset, $limit)->values()->all(),
            'me' => $mine,
            'trend' => $period === RacePeriod::Season && $offset === 0
                ? $this->trend($metric, $ranked, $mine, $seasonStart, $asOf)
                : [],
        ];
    }

    /**
     * People in the same ranking as board() whose name or sales code contains
     * $term (any case), best first. Ranks are their place in the full ranking.
     */
    public function search(?string $myCode, RaceScope $scope, RacePeriod $period, RaceMetric $metric, string $term, int $limit = 20): array
    {
        $needle = mb_strtolower(trim($term));
        $latest = $this->latest($metric);
        if ($needle === '' || $latest === null) {
            return ['results' => []];
        }

        $me = $myCode ? SalesPerson::where('marketing_name', $myCode)->first() : null;
        $role = $scope === RaceScope::MyRole ? $me?->kode_jabatan : null;
        $asOf = CarbonImmutable::parse($latest);

        return [
            'results' => $this->ranked($metric, $period, $asOf, $asOf->startOfYear(), $role)
                ->filter(fn (array $row) => str_contains(mb_strtolower($row['name']), $needle)
                    || str_contains(mb_strtolower($row['marketing_name']), $needle))
                ->take($limit)
                ->values()
                ->all(),
        ];
    }

    /**
     * The user's own numbers for every metric: this month, last month, the season,
     * their rank (within their role and overall) and the last 12 month-ends.
     */
    public function portfolio(?string $myCode): array
    {
        $me = $myCode ? SalesPerson::where('marketing_name', $myCode)->first() : null;

        return [
            'marketing_name' => $myCode,
            'role' => $me?->kode_jabatan,
            'metrics' => array_values(array_filter(array_map(
                fn (RaceMetric $metric) => $this->metricPortfolio($metric, $me),
                RaceMetric::cases(),
            ))),
        ];
    }

    private function metricPortfolio(RaceMetric $metric, ?SalesPerson $me): ?array
    {
        $latest = $this->latest($metric);
        if ($latest === null) {
            return null;
        }

        $asOf = CarbonImmutable::parse($latest);
        $from = $asOf->subMonthsNoOverflow(11)->startOfMonth();
        $byMonth = [];
        if ($me) {
            foreach (DB::table('sales_volumes')
                ->where('metric', $metric->value)
                ->where('marketing_name', $me->marketing_name)
                ->whereBetween('date', [$from->toDateString(), $asOf->toDateString()])
                ->get(['date', 'volume']) as $row) {
                $byMonth[CarbonImmutable::parse($row->date)->format('Y-m')] = (float) $row->volume;
            }
        }

        $months = [];
        for ($month = $from; $month <= $asOf; $month = $month->addMonthNoOverflow()) {
            $key = $month->format('Y-m');
            $months[] = ['month' => $key, 'value' => $byMonth[$key] ?? null];
        }

        $current = $byMonth[$asOf->format('Y-m')] ?? null;
        $previous = $byMonth[$asOf->subMonthNoOverflow()->format('Y-m')] ?? null;
        $season = $metric->isCumulative()
            ? array_sum(array_filter(
                $byMonth,
                fn (string $key) => str_starts_with($key, (string) $asOf->year),
                ARRAY_FILTER_USE_KEY,
            ))
            : $current;

        $rank = function (?string $role) use ($metric, $asOf, $me) {
            $ranked = $this->ranked($metric, RacePeriod::Today, $asOf, $asOf->startOfYear(), $role);
            $mine = $me ? $ranked->firstWhere('marketing_name', $me->marketing_name) : null;

            return ['rank' => $mine['rank'] ?? null, 'of' => $ranked->count()];
        };

        return [
            'metric' => $metric->value,
            'label' => $metric->label(),
            'cumulative' => $metric->isCumulative(),
            'as_of' => $asOf->toDateString(),
            'season_year' => $asOf->year,
            'current' => $current,
            'previous' => $previous,
            'season' => $me ? $season : null,
            'rank_role' => $me?->kode_jabatan ? $rank($me->kode_jabatan) + ['label' => $me->kode_jabatan] : null,
            'rank_all' => $rank(null),
            'months' => $months,
        ];
    }

    /** The ranking the app opens on (latest day) for one role, or everyone when $role is null. */
    public function todayRanking(RaceMetric $metric, ?string $role): Collection
    {
        $latest = $this->latest($metric);
        if ($latest === null) {
            return collect();
        }
        $asOf = CarbonImmutable::parse($latest);

        return $this->ranked($metric, RacePeriod::Today, $asOf, $asOf->startOfYear(), $role);
    }

    /**
     * The roles in a ranking, most people first: "GBRM & PBRM", "Senior, Junior & Trainee",
     * or the first three and "+N" when there are more. "All roles" when nobody has one.
     */
    private function rolesLabel(Collection $ranked): string
    {
        $roles = $ranked->pluck('role')
            ->filter(fn ($role) => is_string($role) && trim($role) !== '')
            ->map(fn (string $role) => trim($role))
            ->countBy()
            ->sortKeys()
            ->sortDesc()
            ->keys();

        if ($roles->isEmpty()) {
            return 'All roles';
        }
        if ($roles->count() > 3) {
            return $roles->take(3)->implode(', ').' +'.($roles->count() - 3);
        }
        if ($roles->count() === 1) {
            return $roles->first();
        }

        return $roles->slice(0, -1)->implode(', ').' & '.$roles->last();
    }

    /** Everybody in scope, best first, with rank, name, role and photo. */
    private function ranked(RaceMetric $metric, RacePeriod $period, CarbonImmutable $asOf, CarbonImmutable $seasonStart, ?string $role): Collection
    {
        $rows = Cache::remember(
            $this->key('ranked', $metric->value, $period->value, $asOf->toDateString(), $seasonStart->toDateString(), $role === null ? '*' : "role:$role"),
            now()->addMinutes(10),
            fn () => $this->rankedRows($metric, $period, $asOf, $seasonStart, $role),
        );
        $photos = $this->photos();

        return collect($rows)->map(fn (array $row) => $row + [
            // Built here, not cached: the URL follows the host the app reaches the server on
            'photo_url' => User::avatarUrlOf($photos[$row['marketing_name']] ?? null),
        ]);
    }

    /** @return list<array{rank:int, marketing_name:string, name:string, role:?string, value:float}> */
    private function rankedRows(RaceMetric $metric, RacePeriod $period, CarbonImmutable $asOf, CarbonImmutable $seasonStart, ?string $role): array
    {
        $query = DB::table('sales_volumes as v')
            ->leftJoin('sales_people as p', 'p.marketing_name', '=', 'v.marketing_name')
            ->where('v.metric', $metric->value)
            ->when($role, fn ($q) => $q->where('p.kode_jabatan', $role))
            // Only people with a name are ranked; CSV rows with just a code are left out
            ->whereNotNull('p.sales_name')
            ->where('p.sales_name', '!=', '')
            ->groupBy('v.marketing_name', 'p.sales_name', 'p.kode_jabatan')
            ->select('v.marketing_name', 'p.sales_name', 'p.kode_jabatan');

        if ($period === RacePeriod::Season && $metric->isCumulative()) {
            $query->whereBetween('v.date', [$seasonStart->toDateString(), $asOf->toDateString()])
                ->selectRaw('SUM(v.volume) as value');
        } else {
            $query->where('v.date', $asOf->toDateString())
                ->selectRaw('MAX(v.volume) as value');
        }

        return $query->get()
            ->sortBy([['value', 'desc'], ['marketing_name', 'asc']])
            ->values()
            ->map(fn ($row, $i) => [
                'rank' => $i + 1,
                'marketing_name' => $row->marketing_name,
                'name' => $row->sales_name ?: $row->marketing_name,
                'role' => $row->kode_jabatan,
                'value' => (float) $row->value,
            ])
            ->all();
    }

    /** Date of the newest values of $metric, null when none were uploaded. */
    private function latest(RaceMetric $metric): ?string
    {
        return Cache::remember(
            $this->key('latest', $metric->value),
            now()->addMinutes(10),
            fn () => DB::table('sales_volumes')->where('metric', $metric->value)->max('date'),
        );
    }

    private function key(string ...$parts): string
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn () => (string) Str::ulid());

        return implode(':', ['race', $version, ...$parts]);
    }

    /** Monthly values (January first) for #1–#3 and the user. */
    private function trend(RaceMetric $metric, Collection $ranked, ?array $mine, CarbonImmutable $seasonStart, CarbonImmutable $asOf): array
    {
        $picks = $ranked->take(3)->values();
        if ($mine && ! $picks->contains('marketing_name', $mine['marketing_name'])) {
            $picks->push($mine);
        }
        if ($picks->isEmpty()) {
            return [];
        }

        $rows = DB::table('sales_volumes')
            ->where('metric', $metric->value)
            ->whereIn('marketing_name', $picks->pluck('marketing_name'))
            ->whereBetween('date', [$seasonStart->toDateString(), $asOf->toDateString()])
            ->get(['marketing_name', 'date', 'volume'])
            ->groupBy('marketing_name');

        return $picks->map(function (array $person) use ($rows, $metric, $asOf) {
            $byMonth = [];
            foreach ($rows[$person['marketing_name']] ?? [] as $row) {
                $byMonth[CarbonImmutable::parse($row->date)->month] = (float) $row->volume;
            }

            $monthly = [];
            $running = 0.0;
            for ($month = 1; $month <= $asOf->month; $month++) {
                $value = $byMonth[$month] ?? null;
                $running = $metric->isCumulative()
                    ? $running + ($value ?? 0)
                    : ($value ?? $running);
                $monthly[] = $running;
            }

            return [
                'marketing_name' => $person['marketing_name'],
                'name' => $person['name'],
                'role' => $person['role'],
                'monthly' => $monthly,
            ];
        })->all();
    }

    /** Profile photo paths of app users, keyed by sales code. */
    private function photos(): array
    {
        return Cache::remember('race:photos', now()->addMinute(), fn () => User::whereNotNull('marketing_name')
            ->whereNotNull('avatar_path')
            ->pluck('avatar_path', 'marketing_name')
            ->all());
    }
}
