<?php

namespace App\Livewire\Dashboards;

use App\Activity\ActivityEvent;
use App\Dashboard\CategoryGroups;
use App\Dashboard\DashboardCsv;
use App\Dashboard\DashboardException;
use App\Dashboard\DashboardImportException;
use App\Dashboard\DashboardService;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Title('Dashboards')]
class Index extends Component
{
    use WithFileUploads;

    /** Category filter value for dashboards without a category. */
    public const NO_CATEGORY = '-';

    public $csvFile = null;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    /** Problems from the last failed CSV upload. */
    public array $importProblems = [];

    public function toggleActive(int $id, bool $active, DashboardService $service): void
    {
        try {
            $service->setActive($id, $active);
        } catch (DashboardException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function importCsv(DashboardCsv $csv): void
    {
        $this->importProblems = [];
        $this->validate([
            'csvFile' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [], ['csvFile' => 'CSV file']);

        try {
            $result = $csv->import($this->csvFile->getRealPath(), auth()->user());
        } catch (DashboardImportException $e) {
            $this->importProblems = [$e->getMessage(), ...$e->problems];

            return;
        }

        $this->reset('csvFile');
        session()->flash('success', sprintf('Import done: %d dashboards added, %d updated.', $result['created'], $result['updated']));
    }

    public function downloadExample(DashboardCsv $csv)
    {
        return response()->streamDownload(fn () => print ($csv->example()), 'dashboard-import-example.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function downloadAll(DashboardCsv $csv)
    {
        return response()->streamDownload(fn () => print ($csv->export()), 'dashboards-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(DashboardService $service)
    {
        $all = $service->adminList();
        $term = mb_strtolower(trim($this->search));

        $shown = $all
            ->when($this->category === self::NO_CATEGORY, fn ($c) => $c->filter(fn ($d) => blank($d->category)))
            ->when(! in_array($this->category, ['', self::NO_CATEGORY], true), fn ($c) => $c->where('category', $this->category))
            ->when($term !== '', fn ($c) => $c->filter(fn ($d) => str_contains(mb_strtolower($d->title.' '.$d->description.' '.$d->category), $term)));

        $groups = new CategoryGroups;

        return view('livewire.dashboards.index', [
            'dashboards' => $all,
            'groups' => $groups->of($shown),
            'shownCount' => $shown->count(),
            'categoryCounts' => $all->groupBy(fn ($d) => $d->category ?: self::NO_CATEGORY)->map->count()
                ->sortBy(fn ($n, $name) => $groups->rank($name === self::NO_CATEGORY ? null : $name)),
            'visits' => ActivityLog::where('event', ActivityEvent::DashboardOpened)->where('created_at', '>=', now()->subDays(7))
                ->whereNotNull('dashboard_id')->groupBy('dashboard_id')->select('dashboard_id', DB::raw('count(*) as total'))
                ->pluck('total', 'dashboard_id'),
        ]);
    }
}
