<?php

namespace App\Livewire\Dashboards;

use App\Dashboard\CategoryGroups;
use App\Dashboard\DashboardMaintenance;
use App\Dashboard\MaintenanceAction;
use App\Models\Dashboard;
use App\Models\DashboardMaintenanceLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Who maintains each dashboard, whether it is down, and the log of every takedown and finish. Admins can finish or
 * take down a dashboard here too, e.g. when its maintainer is away.
 */
#[Title('Dashboard maintenance')]
class Maintenance extends Component
{
    use WithPagination;

    public const TABS = ['dashboards' => 'Dashboards', 'log' => 'Log'];

    #[Url(except: 'dashboards')]
    public string $tab = 'dashboards';

    #[Url(except: '')]
    public string $search = '';

    /** A category name, or Index::NO_CATEGORY; '' = all. */
    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '')]
    public string $logDashboard = '';

    #[Url(except: '')]
    public string $logAction = '';

    /** WIB date, Y-m-d. */
    #[Url(except: '')]
    public string $logDay = '';

    public ?int $managingId = null;

    public string $userSearch = '';

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'dashboards';
        $this->resetPage();
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'log')) {
            $this->resetPage();
        }
    }

    public function clearLogFilters(): void
    {
        $this->reset('logDashboard', 'logAction', 'logDay');
        $this->resetPage();
    }

    public function finish(int $id, DashboardMaintenance $maintenance): void
    {
        $dashboard = Dashboard::findOrFail($id);
        if ($maintenance->finish($dashboard, auth()->user(), DashboardMaintenanceLog::SOURCE_ADMIN)) {
            session()->flash('success', "“{$dashboard->title}” is shown in the app again.");
        }
    }

    public function takedown(int $id, DashboardMaintenance $maintenance): void
    {
        $dashboard = Dashboard::findOrFail($id);
        if ($maintenance->takedown($dashboard, auth()->user(), DashboardMaintenanceLog::SOURCE_ADMIN)) {
            session()->flash('success', "“{$dashboard->title}” is taken down until its maintainers tap Finish.");
        }
    }

    public function manage(int $id): void
    {
        $this->managingId = Dashboard::findOrFail($id)->id;
        $this->userSearch = '';
    }

    public function closeMaintainers(): void
    {
        $this->managingId = null;
    }

    public function addMaintainer(int $userId): void
    {
        $dashboard = Dashboard::findOrFail($this->managingId);
        $user = User::where('is_active', true)->findOrFail($userId);
        $dashboard->maintainers()->syncWithoutDetaching([$user->id]);
        app(DashboardMaintenance::class)->maintainersChanged($dashboard, [$user->id]);
        $this->userSearch = '';
    }

    public function removeMaintainer(int $userId, DashboardMaintenance $maintenance): void
    {
        $dashboard = Dashboard::findOrFail($this->managingId);
        $dashboard->maintainers()->detach($userId);
        $maintenance->maintainersChanged($dashboard, [$userId]);
        // It may have been waiting only for them
        $maintenance->settle();
    }

    public function render()
    {
        $timezone = DashboardMaintenance::TIMEZONE;
        $managing = $this->managingId
            ? Dashboard::with(['maintainers' => fn ($q) => $q->orderBy('name')])->find($this->managingId)
            : null;
        $results = collect();
        if ($managing && mb_strlen(trim($this->userSearch)) >= 2) {
            $results = User::search($this->userSearch)
                ->where('is_active', true)
                ->whereNotIn('id', $managing->maintainers->pluck('id'))
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        $logs = null;
        if ($this->tab === 'log') {
            $action = MaintenanceAction::tryFrom($this->logAction);
            $day = rescue(fn () => $this->logDay !== '' ? CarbonImmutable::createFromFormat('Y-m-d', $this->logDay, $timezone)->startOfDay() : null, null, false);
            $logs = DashboardMaintenanceLog::query()
                ->with('user:id,name,email')
                ->when(ctype_digit($this->logDashboard), fn ($q) => $q->where('dashboard_id', (int) $this->logDashboard))
                ->when($action, fn ($q) => $q->where('action', $action))
                ->when($day, fn ($q) => $q->whereBetween('created_at', [$day->utc(), $day->addDay()->utc()]))
                ->orderByDesc('created_at')->orderByDesc('id')
                ->paginate(25);
        }

        $dashboards = Dashboard::with(['maintainers' => fn ($q) => $q->orderBy('name')])
            ->orderBy('sort_order')->orderBy('id')->get();
        $term = mb_strtolower(trim($this->search));
        $shown = $dashboards
            ->when($this->category === Index::NO_CATEGORY, fn ($c) => $c->filter(fn ($d) => blank($d->category)))
            ->when(! in_array($this->category, ['', Index::NO_CATEGORY], true), fn ($c) => $c->where('category', $this->category))
            ->when($term !== '', fn ($c) => $c->filter(fn ($d) => str_contains(
                mb_strtolower($d->title.' '.$d->category.' '.$d->maintainers->pluck('name')->join(' ')), $term,
            )));
        $groups = new CategoryGroups;

        return view('livewire.dashboards.maintenance', [
            'dashboards' => $dashboards,
            'groups' => $groups->of($shown),
            'shownCount' => $shown->count(),
            'categoryCounts' => $dashboards->groupBy(fn ($d) => $d->category ?: Index::NO_CATEGORY)->map->count()
                ->sortBy(fn ($n, $name) => $groups->rank($name === Index::NO_CATEGORY ? null : $name)),
            'managing' => $managing,
            'results' => $results,
            'logs' => $logs,
            'timezone' => $timezone,
            'actions' => MaintenanceAction::cases(),
            'downCount' => Dashboard::where('active', true)->where('maintenance_status', Dashboard::DOWN)->count(),
            // Dashboard id => maintainers who tapped Finish in its current wave
            'checked' => DB::table('dashboard_wave_checks')
                ->join('dashboards', fn ($j) => $j->on('dashboards.id', '=', 'dashboard_wave_checks.dashboard_id')
                    ->on('dashboards.wave_id', '=', 'dashboard_wave_checks.wave_id'))
                ->whereNotNull('dashboard_wave_checks.checked_at')
                ->get(['dashboard_wave_checks.dashboard_id', 'dashboard_wave_checks.user_id'])
                ->groupBy('dashboard_id')->map(fn ($rows) => $rows->pluck('user_id')->map(fn ($id) => (int) $id)->all())->all(),
        ]);
    }
}
