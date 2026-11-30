<?php

namespace App\Livewire;

use App\Activity\ActivityEvent;
use App\Models\ActivityLog;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Who signed in, which dashboards people opened, and other activity. Times are shown and filtered in WIB. */
#[Title('Activity')]
class Activity extends Component
{
    use WithPagination;

    public const TIMEZONE = 'Asia/Jakarta';

    public const EXPORT_LIMIT = 50000;

    #[Url(except: '')]
    public string $event = '';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $dashboard = '';

    #[Url(except: '')]
    public string $user = '';

    #[Url(except: '')]
    public string $from = '';

    #[Url(except: '')]
    public string $to = '';

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function setEvent(string $event): void
    {
        $this->event = ActivityEvent::tryFrom($event)?->value ?? '';
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('event', 'search', 'dashboard', 'user', 'from', 'to');
        $this->resetPage();
    }

    public function export(): StreamedResponse
    {
        $rows = $this->filtered()->with(['user:id,name,email,nip,branch_id', 'user.branch:id,code'])->limit(self::EXPORT_LIMIT)->lazyByIdDesc(1000, 'id');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['time_wib', 'event', 'name', 'email', 'nip', 'branch', 'dashboard', 'channel', 'ip', 'device', 'details']);
            foreach ($rows as $log) {
                fputcsv($out, [
                    $log->created_at->timezone(self::TIMEZONE)->format('Y-m-d H:i:s'),
                    $log->event->label(),
                    $log->user?->name,
                    $log->user?->email ?? $log->subject,
                    $log->user?->nip,
                    $log->user?->branch?->code,
                    $log->dashboard_id ? $log->subject : null,
                    $log->channelLabel(),
                    $log->ip,
                    $log->user_agent,
                    $log->details ? json_encode($log->details, JSON_UNESCAPED_UNICODE) : null,
                ]);
            }
            fclose($out);
        }, 'activity-'.now(self::TIMEZONE)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(): Builder
    {
        $from = $this->day($this->from)?->startOfDay()->utc();
        $to = $this->day($this->to)?->endOfDay()->utc();

        return ActivityLog::query()
            ->when($this->event !== '', fn ($q) => $q->where('event', $this->event))
            ->when($this->dashboard !== '', fn ($q) => $q->where('dashboard_id', (int) $this->dashboard))
            ->when($this->user !== '', fn ($q) => $q->where('user_id', (int) $this->user))
            ->when(filled($this->search), fn ($q) => $q->where(fn ($q) => $q
                ->whereHas('user', fn ($u) => $u->search($this->search))
                ->orWhereRaw('lower(subject) like ?', ['%'.mb_strtolower($this->search).'%'])))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to));
    }

    private function day(string $value): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $value, self::TIMEZONE);
        } catch (\Throwable) {
            return null;
        }
    }

    public function render()
    {
        $since = now()->subDays(7);

        return view('livewire.activity', [
            'logs' => $this->filtered()->with(['user:id,name,email,avatar_path,branch_id', 'user.branch:id,code,name'])->latest('id')->paginate(30),
            'events' => ActivityEvent::cases(),
            'dashboards' => Dashboard::orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'category', 'active']),
            'pickedUser' => $this->user !== '' ? User::find((int) $this->user, ['id', 'name']) : null,
            'filtering' => $this->event !== '' || $this->search !== '' || $this->dashboard !== '' || $this->user !== '' || $this->from !== '' || $this->to !== '',
            'week' => [
                'logins' => ActivityLog::where('event', ActivityEvent::Login)->where('created_at', '>=', $since)->count(),
                'people' => ActivityLog::where('event', ActivityEvent::Login)->where('created_at', '>=', $since)->distinct()->count('user_id'),
                'opens' => ActivityLog::where('event', ActivityEvent::DashboardOpened)->where('created_at', '>=', $since)->count(),
                'refused' => ActivityLog::where('event', ActivityEvent::LoginRejected)->where('created_at', '>=', $since)->count(),
            ],
            'topDashboards' => ActivityLog::query()
                ->where('event', ActivityEvent::DashboardOpened)->where('created_at', '>=', $since)->whereNotNull('dashboard_id')
                ->select('dashboard_id', DB::raw('max(subject) as title'), DB::raw('count(*) as opens'), DB::raw('count(distinct user_id) as people'))
                ->groupBy('dashboard_id')->orderByDesc('opens')->limit(5)->get(),
        ]);
    }
}
