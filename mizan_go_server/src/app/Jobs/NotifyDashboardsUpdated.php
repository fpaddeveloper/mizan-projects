<?php

namespace App\Jobs;

use App\Dashboard\DashboardService;
use App\Dashboard\DashboardsUpdatedMessage;
use App\Models\Dashboard;
use App\Models\User;
use App\Push\Audience;
use App\Push\PushNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;

/**
 * After a dashboard of a wave came back: tells each user whose dashboards in that wave are now all back, once. A user
 * is only told about the dashboards they see (the same filters as their dashboard list), never about those they
 * maintain themselves, and waits only for those. Users with the same dashboards share one notification.
 */
class NotifyDashboardsUpdated implements ShouldQueue
{
    use Queueable;

    // Released while another run for the same wave is going; that counts as a try
    public int $tries = 20;

    public function __construct(public int $waveId) {}

    /** One run per wave at a time, so two dashboards coming back together can't tell someone twice. */
    public function middleware(): array
    {
        return [(new WithoutOverlapping((string) $this->waveId))->releaseAfter(5)->expireAfter(600)];
    }

    public function handle(DashboardService $dashboards, PushNotifier $push): void
    {
        $items = DB::table('dashboard_wave_items')->where('wave_id', $this->waveId)->pluck('opened_at', 'dashboard_id');
        // A dashboard turned off since is shown to nobody, so nobody waits for it
        $inWave = Dashboard::with('filters')->whereIn('id', $items->keys())->where('active', true)->get()->keyBy('id');
        $opened = $inWave->filter(fn (Dashboard $d) => $items[$d->id] !== null);
        if ($opened->isEmpty()) {
            return;
        }

        $maintainers = DB::table('dashboard_maintainers')->whereIn('dashboard_id', $inWave->keys())->get()
            ->groupBy('user_id')->map(fn ($rows) => $rows->pluck('dashboard_id')->map(fn ($id) => (int) $id)->all());
        $told = DB::table('dashboard_wave_notified')->where('wave_id', $this->waveId)->pluck('user_id');

        /** @var array<string, int[]> $groups dashboard ids => users */
        $groups = [];
        User::where('is_active', true)->whereNotIn('id', $told)
            ->chunkById(500, function ($users) use ($dashboards, $inWave, $opened, $maintainers, &$groups) {
                foreach ($users as $user) {
                    $own = $maintainers[$user->id] ?? [];
                    $seen = $inWave->filter(fn (Dashboard $d) => ! in_array($d->id, $own, true)
                        && $dashboards->resolve($d, $user) !== null);
                    if ($seen->isEmpty() || $seen->keys()->diff($opened->keys())->isNotEmpty()) {
                        continue;
                    }
                    $groups[$seen->keys()->sort()->implode(',')][] = $user->id;
                }
            });

        foreach ($groups as $ids => $userIds) {
            DB::table('dashboard_wave_notified')->insertOrIgnore(array_map(
                fn (int $id) => ['wave_id' => $this->waveId, 'user_id' => $id],
                $userIds,
            ));
            $shown = $inWave->only(array_map('intval', explode(',', $ids)))->sortBy('id')->sortBy('sort_order');
            $push->create(DashboardsUpdatedMessage::for($shown), Audience::people($userIds));
        }
    }
}
