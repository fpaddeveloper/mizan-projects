<?php

namespace App\Livewire\Dashboards;

use App\Models\DashboardReport;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Problems users reported from the app's dashboard viewer. Open ones first; marking one resolved files it away. */
#[Title('Dashboard reports')]
class Reports extends Component
{
    use WithPagination;

    public const TABS = ['open' => 'Open', 'resolved' => 'Resolved'];

    #[Url(except: 'open')]
    public string $tab = 'open';

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'open';
        $this->resetPage();
    }

    public function resolve(int $id): void
    {
        DashboardReport::whereKey($id)->whereNull('resolved_at')
            ->update(['resolved_at' => now(), 'resolved_by' => auth()->id()]);
    }

    public function reopen(int $id): void
    {
        DashboardReport::whereKey($id)->update(['resolved_at' => null, 'resolved_by' => null, 'outcome' => null]);
    }

    public function render()
    {
        $reports = DashboardReport::query()
            ->with(['dashboard:id,title,category', 'user:id,name,email', 'resolver:id,name', 'photo:id,report_id', 'replies.user:id,name'])
            ->when($this->tab === 'open', fn ($q) => $q->whereNull('resolved_at')->orderByDesc('id'))
            ->when($this->tab === 'resolved', fn ($q) => $q->whereNotNull('resolved_at')->orderByDesc('resolved_at'))
            ->paginate(20);

        return view('livewire.dashboards.reports', [
            'reports' => $reports,
            'openCount' => DashboardReport::whereNull('resolved_at')->count(),
            'timezone' => config('push.timezone'),
        ]);
    }
}
