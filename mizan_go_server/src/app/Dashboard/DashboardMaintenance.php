<?php

namespace App\Dashboard;

use App\Chat\Helpdesk;
use App\Jobs\NotifyDashboardsUpdated;
use App\Live\LiveUpdates;
use App\Models\Dashboard;
use App\Models\DashboardMaintenanceLog;
use App\Models\DashboardReport;
use App\Models\DashboardReportReply;
use App\Models\PushNotification;
use App\Models\User;
use App\Push\Audience;
use App\Push\PushNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Daily dashboard upkeep. Every day at 06:00 WIB each active dashboard that has a maintainer is taken down: users still
 * see its card, but it opens to "not available yet" until it is checked. Maintainers can also take a dashboard down
 * themselves, e.g. after a user's report. Every change is written to the maintenance log for the admin.
 *
 * Dashboards taken down together form a wave (the daily one, or one takedown during the day). Every maintainer a
 * dashboard had at takedown taps Finish for themselves, and it comes back once all of them did (an admin's Finish
 * brings it back at once). Users hear once per wave, when every dashboard of it they see is back
 * (NotifyDashboardsUpdated).
 *
 * A user's report reaches the dashboard's maintainers and the helpdesk. Any of them can write back (the reporter hears
 * each reply), take the dashboard down, or Finish the report.
 *
 * The server runs in UTC; 06:00 WIB is 23:00 UTC the day before (Indonesia has no daylight saving).
 */
class DashboardMaintenance
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const TAKEDOWN_TIME = '06:00';

    /** What finish() did. */
    public const OPENED = 'opened';

    public const CHECKED = 'checked';

    public function __construct(private DashboardService $dashboards, private PushNotifier $push, private Helpdesk $helpdesk) {}

    /** The WIB date whose daily takedown should run now; null before 06:00 WIB or when today's already ran. */
    public function dueDay(): ?string
    {
        $local = now()->setTimezone(self::TIMEZONE);
        if ($local->format('H:i') < self::TAKEDOWN_TIME) {
            return null;
        }
        $day = $local->toDateString();

        return DB::table('dashboard_takedown_runs')->where('day', $day)->exists() ? null : $day;
    }

    /**
     * Takes down every active dashboard that has an active maintainer and is ready, once per WIB day. Checked every few
     * minutes, so a server that was off at 06:00 catches up later the same day. Returns how many went down, or null
     * when nothing was due.
     */
    public function runDailyTakedown(): ?int
    {
        $day = $this->dueDay();
        if ($day === null) {
            return null;
        }

        $downed = DB::transaction(function () use ($day) {
            // The day is the primary key, so a retry or a second server can't run it twice
            $claimed = DB::table('dashboard_takedown_runs')->insertOrIgnore(['day' => $day, 'dashboards_count' => 0, 'created_at' => now()]);
            if ($claimed === 0) {
                return null;
            }

            $wave = $this->newWave('daily', null);
            $downed = collect();
            $ready = Dashboard::where('active', true)->where('maintenance_status', Dashboard::READY)
                ->whereHas('maintainers', fn (Builder $q) => $q->where('is_active', true))
                ->get();
            foreach ($ready as $dashboard) {
                if ($this->markDown($dashboard, null, MaintenanceAction::AUTO_TAKEDOWN, DashboardMaintenanceLog::SOURCE_SYSTEM, null, $wave)) {
                    $downed->push($dashboard);
                }
            }
            if ($downed->isEmpty()) {
                DB::table('dashboard_waves')->where('id', $wave)->delete();
            }
            DB::table('dashboard_takedown_runs')->where('day', $day)->update(['dashboards_count' => $downed->count()]);

            return $downed;
        });

        if ($downed === null) {
            return null;
        }
        $this->notifyMaintainers($downed);

        return $downed->count();
    }

    /** Takes $dashboard down until it is checked. false = it was already down. */
    public function takedown(Dashboard $dashboard, User $by, string $source, ?string $note = null): bool
    {
        $note = $note !== null ? trim($note) : null;
        $note = $note === '' ? null : $note;

        $downed = DB::transaction(function () use ($dashboard, $by, $source, $note) {
            $wave = $this->newWave('midday', $by);
            if ($this->markDown($dashboard, $by, MaintenanceAction::TAKEDOWN, $source, $note, $wave)) {
                return true;
            }
            DB::table('dashboard_waves')->where('id', $wave)->delete();

            return false;
        });
        if ($downed) {
            $this->notifyOtherMaintainers($dashboard, $by);
        }

        return $downed;
    }

    /**
     * $by taps Finish on $dashboard: OPENED when it is shown in the app again, CHECKED when it still waits for its other
     * maintainers, null when it wasn't down. An admin's Finish (or one on a dashboard taken down without a wave)
     * brings it back at once.
     */
    public function finish(Dashboard $dashboard, User $by, string $source): ?string
    {
        $fresh = Dashboard::find($dashboard->id);
        if ($fresh === null || ! $fresh->isDown()) {
            return null;
        }
        $wave = $fresh->wave_id;
        if ($wave === null || $source === DashboardMaintenanceLog::SOURCE_ADMIN) {
            return $this->open($fresh, $by, $source) ? self::OPENED : null;
        }

        $key = ['wave_id' => $wave, 'dashboard_id' => $fresh->id, 'user_id' => $by->id];
        $checked = DB::table('dashboard_wave_checks')->where($key)->whereNotNull('checked_at')->exists();
        // A maintainer added after the takedown wasn't waited for, but their Finish still counts
        DB::table('dashboard_wave_checks')->upsert([$key + ['checked_at' => now()]], array_keys($key), ['checked_at']);

        if ($this->waitingFor($fresh)->isEmpty()) {
            return $this->open($fresh, $by, $source) ? self::OPENED : null;
        }
        if (! $checked) {
            $this->log($fresh, $by, MaintenanceAction::CHECK, $source, null);
        }
        $dashboard->forceFill($fresh->only(['maintenance_status', 'down_since', 'wave_id']))->syncOriginal();

        return self::CHECKED;
    }

    /** Finishes, for $user, every dashboard they maintain that waits for them. Returns how many. */
    public function finishAll(User $user): int
    {
        $count = 0;
        foreach ($this->maintainedBy($user)->where('maintenance_status', Dashboard::DOWN) as $dashboard) {
            if ($this->checkedBy($dashboard, $user)) {
                continue;
            }
            $count += $this->finish($dashboard, $user, DashboardMaintenanceLog::SOURCE_APP) !== null ? 1 : 0;
        }

        return $count;
    }

    /**
     * Brings back dashboards nobody is left to check: their remaining maintainers were deactivated or removed. One
     * that had no maintainer at takedown (an admin took it down) stays down until someone taps Finish. Run every few
     * minutes and after an admin removes a maintainer. Returns how many came back.
     */
    public function settle(): int
    {
        $count = 0;
        $waited = DB::table('dashboard_wave_checks')->whereColumn('dashboard_wave_checks.wave_id', 'dashboards.wave_id')
            ->whereColumn('dashboard_wave_checks.dashboard_id', 'dashboards.id');
        foreach (Dashboard::where('maintenance_status', Dashboard::DOWN)->whereNotNull('wave_id')->whereExists($waited)->get() as $dashboard) {
            if ($this->waitingFor($dashboard)->isEmpty() && $this->open($dashboard, null, DashboardMaintenanceLog::SOURCE_SYSTEM)) {
                $count++;
            }
        }

        return $count;
    }

    /** Active dashboard $id if $user maintains it, else null. */
    public function findForMaintainer(User $user, int $id): ?Dashboard
    {
        return $this->maintainedBy($user)->firstWhere('id', $id);
    }

    /**
     * Dashboards $user maintains, as app cards (they can always open them) with who checked them, plus the open reports
     * they handle: on those dashboards, or every one for the helpdesk.
     *
     * @return array{dashboards: array, reports: array, nextTakedown: string, helpdesk: bool}
     */
    public function forMaintainer(User $user): array
    {
        $maintained = $this->maintainedBy($user);
        $cards = $maintained->map(function (Dashboard $d) use ($user) {
            $card = $this->dashboards->card($d, $this->dashboards->resolve($d, $user), true);

            return $card + ['checks' => $d->isDown() ? $this->checks($d, $user) : []];
        })->values()->all();

        return [
            'dashboards' => $cards,
            'reports' => $this->reportsFor($user, $maintained),
            'nextTakedown' => $this->nextTakedown(),
            'helpdesk' => $this->helpdesk->is($user),
        ];
    }

    /** When the next daily takedown happens, in UTC (ISO 8601). */
    public function nextTakedown(): string
    {
        $local = now()->setTimezone(self::TIMEZONE);
        $next = $local->copy()->setTimeFromTimeString(self::TAKEDOWN_TIME);
        if ($next->lessThanOrEqualTo($local)) {
            $next->addDay();
        }

        return $next->utc()->toIso8601ZuluString();
    }

    /**
     * Maintainers of $dashboard who still have to tap Finish in its wave: those it had at takedown who are still
     * active and still maintain it.
     *
     * @return Collection<int, User>
     */
    public function waitingFor(Dashboard $dashboard): Collection
    {
        if ($dashboard->wave_id === null) {
            return collect();
        }

        return User::query()
            ->whereIn('id', DB::table('dashboard_wave_checks')->select('user_id')
                ->where('wave_id', $dashboard->wave_id)->where('dashboard_id', $dashboard->id)->whereNull('checked_at'))
            ->whereIn('id', DB::table('dashboard_maintainers')->select('user_id')->where('dashboard_id', $dashboard->id))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    // Reports

    /** A user reported $report: the dashboard's maintainers and the helpdesk hear, and a dashboard already down takes it along. */
    public function reported(DashboardReport $report): void
    {
        $dashboard = $report->dashboard;
        if ($dashboard === null) {
            return;
        }
        if ($dashboard->isDown() && $dashboard->wave_id !== null) {
            $report->forceFill(['wave_id' => $dashboard->wave_id])->save();
        }
        $this->maintenanceChanged($dashboard);

        try {
            $handlers = $this->handlersOf($dashboard)->reject(fn ($id) => $id === $report->user_id);
            if ($handlers->isEmpty()) {
                return;
            }
            $note = $report->note !== null ? ': '.mb_strimwidth($report->note, 0, 120, '…') : '';
            $this->push->create([
                'kind' => PushNotification::KIND_DASHBOARD_REPORT,
                'title' => "Laporan untuk “{$dashboard->title}”",
                'body' => $report->reason->pushLabel().$note,
                'target' => 'maintenance',
            ], Audience::people($handlers->all()));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Open report $id that $user handles (the helpdesk, or a maintainer of its dashboard), else null. */
    public function findReportForHandler(User $user, int $id): ?DashboardReport
    {
        $report = DashboardReport::whereNull('resolved_at')->find($id);
        if ($report === null) {
            return null;
        }

        return $this->helpdesk->is($user) || $this->findForMaintainer($user, $report->dashboard_id) ? $report : null;
    }

    /**
     * Whether $user may take $report's dashboard down: its maintainers, and the helpdesk when the dashboard is shown,
     * active and has an active maintainer to check it and bring it back.
     */
    public function canTakedownFor(DashboardReport $report, User $user): bool
    {
        $dashboard = $report->dashboard;
        if ($dashboard === null || ! $dashboard->active) {
            return false;
        }

        return $dashboard->maintainers()->where('is_active', true)->exists()
            && ($this->helpdesk->is($user) || $dashboard->maintainers()->where('users.id', $user->id)->exists());
    }

    /**
     * $user takes the reported dashboard down. The report (and any other open one on it) then closes when the
     * dashboard comes back. A dashboard already down just takes the report along.
     */
    public function takedownForReport(DashboardReport $report, User $user, ?string $note): void
    {
        $dashboard = Dashboard::findOrFail($report->dashboard_id);
        if (! $dashboard->isDown()) {
            $this->takedown($dashboard, $user, DashboardMaintenanceLog::SOURCE_APP, $note);
        } elseif ($dashboard->wave_id !== null) {
            $report->forceFill(['wave_id' => $dashboard->wave_id])->save();
            $this->maintenanceChanged($dashboard);
        }
    }

    /** $user writes back about $report; the reporter hears it, the other handlers see it. */
    public function replyToReport(DashboardReport $report, User $user, string $body): DashboardReportReply
    {
        $reply = $report->replies()->create(['user_id' => $user->id, 'body' => trim($body), 'created_at' => now()]);
        if ($report->dashboard) {
            $this->maintenanceChanged($report->dashboard);
        }
        $this->tellReporter($report, $user, 'Tindak lanjut laporan kamu', $reply->body);

        return $reply;
    }

    /** $user finishes $report, with an optional last word: it closes and the reporter hears. false = already closed. */
    public function finishReport(DashboardReport $report, User $user, ?string $note): bool
    {
        $note = $note !== null ? trim($note) : null;
        $note = $note === '' ? null : $note;

        $closed = DB::transaction(function () use ($report, $user, $note) {
            $closed = DashboardReport::whereKey($report->id)->whereNull('resolved_at')
                ->update(['resolved_at' => now(), 'resolved_by' => $user->id, 'outcome' => 'done']);
            if ($closed > 0 && $note !== null) {
                $report->replies()->create(['user_id' => $user->id, 'body' => $note, 'closing' => true, 'created_at' => now()]);
            }

            return $closed > 0;
        });
        if (! $closed) {
            return false;
        }
        if ($report->dashboard) {
            $this->maintenanceChanged($report->dashboard);
        }
        $title = $report->dashboard?->title ?? 'Dashboard';
        $this->tellReporter($report, $user, 'Laporan kamu sudah selesai', $note ?? "Laporan untuk “{$title}” sudah ditindaklanjuti. Terima kasih sudah melapor.");

        return true;
    }

    // Helpers

    /** @return Collection<int, Dashboard> */
    private function maintainedBy(User $user): Collection
    {
        return $user->maintainedDashboards()->with('filters')->where('active', true)
            ->orderBy('sort_order')->orderBy('dashboards.id')->get();
    }

    private function newWave(string $kind, ?User $by): int
    {
        return DB::table('dashboard_waves')->insertGetId(['kind' => $kind, 'user_id' => $by?->id, 'created_at' => now()]);
    }

    private function markDown(Dashboard $dashboard, ?User $by, MaintenanceAction $action, string $source, ?string $note, int $wave): bool
    {
        $now = now();
        $changed = Dashboard::whereKey($dashboard->id)->where('maintenance_status', Dashboard::READY)
            ->update(['maintenance_status' => Dashboard::DOWN, 'down_since' => $now, 'wave_id' => $wave]);
        if ($changed === 0) {
            return false;
        }

        DB::table('dashboard_wave_items')->insert(['wave_id' => $wave, 'dashboard_id' => $dashboard->id]);
        $maintainers = $dashboard->maintainers()->where('is_active', true)->pluck('users.id');
        DB::table('dashboard_wave_checks')->insert($maintainers->map(fn ($id) => [
            'wave_id' => $wave, 'dashboard_id' => $dashboard->id, 'user_id' => $id, 'checked_at' => null,
        ])->all());
        // Open reports are looked at in this check and close with it
        DashboardReport::where('dashboard_id', $dashboard->id)->whereNull('resolved_at')->whereNull('wave_id')
            ->update(['wave_id' => $wave]);

        $this->log($dashboard, $by, $action, $source, $note);
        $dashboard->forceFill(['maintenance_status' => Dashboard::DOWN, 'down_since' => $now, 'wave_id' => $wave])->syncOriginal();

        return true;
    }

    /** Shows $dashboard again, closes its reports and tells users (queued). false = it wasn't down. */
    private function open(Dashboard $dashboard, ?User $by, string $source): bool
    {
        $result = DB::transaction(function () use ($dashboard, $by, $source) {
            $row = Dashboard::whereKey($dashboard->id)->lockForUpdate()->first();
            if ($row === null || ! $row->isDown()) {
                return null;
            }
            $wave = $row->wave_id;
            Dashboard::whereKey($row->id)->update(['maintenance_status' => Dashboard::READY, 'down_since' => null, 'wave_id' => null]);
            $this->log($row, $by, MaintenanceAction::FINISH, $source, null, $row->down_since);

            $reports = collect();
            if ($wave !== null) {
                DB::table('dashboard_wave_items')->where(['wave_id' => $wave, 'dashboard_id' => $row->id])->update(['opened_at' => now()]);
                $reports = DashboardReport::where('wave_id', $wave)->where('dashboard_id', $row->id)->whereNull('resolved_at')->get();
                DashboardReport::whereKey($reports->modelKeys())
                    ->update(['resolved_at' => now(), 'resolved_by' => $by?->id, 'outcome' => 'fixed']);
                $this->closeWaveIfDone($wave);
            }

            return ['wave' => $wave, 'reports' => $reports];
        });
        if ($result === null) {
            return false;
        }

        $dashboard->forceFill(['maintenance_status' => Dashboard::READY, 'down_since' => null, 'wave_id' => null])->syncOriginal();
        if ($result['wave'] !== null) {
            NotifyDashboardsUpdated::dispatch($result['wave'])->afterCommit();
        }
        $this->tellReporters($result['reports']);

        return true;
    }

    private function closeWaveIfDone(int $wave): void
    {
        $open = DB::table('dashboard_wave_items')
            ->join('dashboards', 'dashboards.id', '=', 'dashboard_wave_items.dashboard_id')
            ->where('dashboard_wave_items.wave_id', $wave)->whereNull('dashboard_wave_items.opened_at')
            ->where('dashboards.active', true)->exists();
        if (! $open) {
            DB::table('dashboard_waves')->where('id', $wave)->whereNull('closed_at')->update(['closed_at' => now()]);
        }
    }

    private function checkedBy(Dashboard $dashboard, User $user): bool
    {
        return $dashboard->wave_id !== null && DB::table('dashboard_wave_checks')
            ->where(['wave_id' => $dashboard->wave_id, 'dashboard_id' => $dashboard->id, 'user_id' => $user->id])
            ->whereNotNull('checked_at')->exists();
    }

    /** Who checks $dashboard in its wave, for the app: name, done, and whether it is $viewer. */
    private function checks(Dashboard $dashboard, User $viewer): array
    {
        if ($dashboard->wave_id === null) {
            return [];
        }
        $waiting = $this->waitingFor($dashboard)->pluck('id')->all();

        return DB::table('dashboard_wave_checks')
            ->join('users', 'users.id', '=', 'dashboard_wave_checks.user_id')
            ->where('dashboard_wave_checks.wave_id', $dashboard->wave_id)
            ->where('dashboard_wave_checks.dashboard_id', $dashboard->id)
            ->orderBy('users.name')
            ->get(['users.id', 'users.name', 'dashboard_wave_checks.checked_at'])
            // Someone not waited for (deactivated or removed) is left out unless they did check
            ->filter(fn ($row) => $row->checked_at !== null || in_array($row->id, $waiting, true))
            ->map(fn ($row) => ['name' => $row->name, 'checked' => $row->checked_at !== null, 'me' => (int) $row->id === $viewer->id])
            ->values()->all();
    }

    /** Open reports $user handles, newest first: on the dashboards they maintain, or every one for the helpdesk. */
    private function reportsFor(User $user, Collection $maintained): array
    {
        $helpdesk = $this->helpdesk->is($user);
        $mine = $maintained->pluck('id')->all();
        // Dashboards with an active maintainer, who can check one the helpdesk takes down
        $checkable = DB::table('dashboard_maintainers')->join('users', 'users.id', '=', 'dashboard_maintainers.user_id')
            ->where('users.is_active', true)->distinct()->pluck('dashboard_id')->all();

        return DashboardReport::with([
            'dashboard:id,title,category,active,maintenance_status,wave_id', 'user:id,name', 'photo:id,report_id', 'replies.user:id,name',
        ])
            ->whereNull('resolved_at')
            ->when(! $helpdesk, fn ($q) => $q->whereIn('dashboard_id', $mine))
            ->orderByDesc('id')->limit(50)->get()
            ->map(fn (DashboardReport $r) => [
                'id' => $r->id,
                'dashboardId' => $r->dashboard_id,
                'dashboardTitle' => $r->dashboard?->title,
                'category' => $r->dashboard?->category,
                'reason' => $r->reason->value,
                'note' => $r->note,
                'reporter' => $r->user?->name,
                'createdAt' => $r->created_at->toIso8601ZuluString(),
                'hasPhoto' => $r->photo !== null,
                // Taken down for this report (or already down): it closes when the dashboard comes back
                'waiting' => $r->wave_id !== null && $r->dashboard?->wave_id === $r->wave_id,
                'canTakedown' => (bool) $r->dashboard?->active && in_array($r->dashboard_id, $checkable, true)
                    && ($helpdesk || in_array($r->dashboard_id, $mine, true)),
                'replies' => $r->replies->map(fn (DashboardReportReply $reply) => [
                    'id' => $reply->id,
                    'name' => $reply->user?->name,
                    'body' => $reply->body,
                    'me' => $reply->user_id === $user->id,
                    'createdAt' => $reply->created_at->toIso8601ZuluString(),
                ])->all(),
            ])->all();
    }

    private function log(Dashboard $dashboard, ?User $by, MaintenanceAction $action, string $source, ?string $note, mixed $downSince = null): void
    {
        DashboardMaintenanceLog::create([
            'dashboard_id' => $dashboard->id,
            'dashboard_title' => $dashboard->title,
            'user_id' => $by?->id,
            'action' => $action,
            'source' => $source,
            'note' => $note !== null ? mb_substr($note, 0, 300) : null,
            'down_since' => $downSince,
            'created_at' => now(),
        ]);

        // Every step of a check goes through here: the maintainers see it at once, and users when it went down or came back
        $this->maintenanceChanged($dashboard);
        if (in_array($action, [MaintenanceAction::TAKEDOWN, MaintenanceAction::AUTO_TAKEDOWN, MaintenanceAction::FINISH], true)) {
            app(LiveUpdates::class)->everyone(LiveUpdates::DASHBOARDS);
        }
    }

    /** The maintainers of $dashboard and the helpdesk load their maintenance page again: who checked it, its reports. */
    private function maintenanceChanged(Dashboard $dashboard): void
    {
        $ids = DB::table('dashboard_maintainers')->where('dashboard_id', $dashboard->id)->pluck('user_id');
        if ($helpdesk = $this->helpdesk->personId()) {
            $ids->push($helpdesk);
        }
        app(LiveUpdates::class)->users($ids, LiveUpdates::MAINTENANCE);
    }

    /**
     * Who handles reports on $dashboard: its active maintainers and the helpdesk.
     *
     * @return Collection<int, int>
     */
    private function handlersOf(Dashboard $dashboard): Collection
    {
        $ids = $dashboard->maintainers()->where('is_active', true)->pluck('users.id');
        if ($helpdesk = $this->helpdesk->personId()) {
            $ids->push($helpdesk);
        }

        return $ids->map(fn ($id) => (int) $id)->unique()->values();
    }

    /**
     * Maintainers $userIds were added to or removed from $dashboard: they now see it on their maintenance page (and
     * may open it while it is down) or no longer, and the others see who is left to check it.
     *
     * @param  list<int>  $userIds
     */
    public function maintainersChanged(Dashboard $dashboard, array $userIds): void
    {
        app(LiveUpdates::class)->users($userIds, LiveUpdates::MAINTENANCE, LiveUpdates::DASHBOARDS);
        $this->maintenanceChanged($dashboard);
    }

    /** Reporters hear their dashboard was checked and is back. Never stops what closed it. */
    private function tellReporters(Collection $reports): void
    {
        try {
            foreach ($reports->load('dashboard:id,title')->groupBy('user_id') as $userId => $own) {
                $title = $own->first()->dashboard?->title ?? 'Dashboard';
                $this->push->create([
                    'kind' => PushNotification::KIND_DASHBOARD_REPORT,
                    'title' => 'Laporan kamu sudah ditindaklanjuti',
                    'body' => "“{$title}” sudah dicek dan diupdate. Terima kasih sudah melapor.",
                    'target' => 'dashboard',
                    'target_id' => $own->first()->dashboard_id,
                ], Audience::people([(int) $userId]));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** One push to $report's reporter (not when they wrote it themselves). Never stops what sent it. */
    private function tellReporter(DashboardReport $report, User $by, string $title, string $body): void
    {
        if ($report->user_id === null || $report->user_id === $by->id) {
            return;
        }

        try {
            $this->push->create([
                'kind' => PushNotification::KIND_DASHBOARD_REPORT,
                'title' => $title,
                'body' => mb_strimwidth($body, 0, 300, '…'),
                'target' => 'dashboard',
                'target_id' => $report->dashboard_id,
            ], Audience::people([$report->user_id]));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** A takedown during the day waits for every maintainer: the others hear they have to check it too. */
    private function notifyOtherMaintainers(Dashboard $dashboard, User $by): void
    {
        try {
            $others = $this->waitingFor($dashboard)->pluck('id')->reject(fn ($id) => $id === $by->id)->values();
            if ($others->isEmpty()) {
                return;
            }
            $this->push->create([
                'kind' => PushNotification::KIND_DASHBOARD_MAINTENANCE,
                'title' => "“{$dashboard->title}” perlu dicek",
                'body' => "{$by->name} menurunkannya. Cek lalu ketuk Selesai supaya tampil lagi untuk pengguna.",
                'target' => 'maintenance',
            ], Audience::people($others->all()), $by);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** One push per maintainer with how many of their dashboards wait for a check. Never stops the takedown. */
    private function notifyMaintainers(Collection $downed): void
    {
        if ($downed->isEmpty()) {
            return;
        }

        try {
            $waiting = DB::table('dashboard_maintainers')
                ->join('dashboards', 'dashboards.id', '=', 'dashboard_maintainers.dashboard_id')
                ->join('users', 'users.id', '=', 'dashboard_maintainers.user_id')
                ->where('dashboards.active', true)
                ->where('dashboards.maintenance_status', Dashboard::DOWN)
                ->where('users.is_active', true)
                ->whereIn('dashboard_maintainers.user_id', DB::table('dashboard_maintainers')->select('user_id')->whereIn('dashboard_id', $downed->pluck('id')))
                ->groupBy('dashboard_maintainers.user_id')
                ->selectRaw('dashboard_maintainers.user_id as user_id, count(*) as total')
                ->pluck('total', 'user_id');

            foreach ($waiting as $userId => $total) {
                $this->push->create([
                    'kind' => PushNotification::KIND_DASHBOARD_MAINTENANCE,
                    'title' => 'Dashboards waiting for your check',
                    'body' => ($total === 1 ? '1 dashboard was' : "$total dashboards were").' taken down at 06:00 WIB. Check and tap Finish to show it to users again.',
                    'target' => 'maintenance',
                ], Audience::people([(int) $userId]));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
