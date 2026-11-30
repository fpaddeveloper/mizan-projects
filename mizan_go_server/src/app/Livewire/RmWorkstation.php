<?php

namespace App\Livewire;

use App\Access\Permission;
use App\Models\User;
use App\Models\WorkstationUpload;
use App\Workstation\WorkstationImporter;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;

/**
 * RM Workstation: upload the bank's summary workbook and see its lines. Each sheet is a tab in the app; column A
 * (sales code) or, without one, column B (NIP) says whose line it is.
 */
#[Title('RM Workstation')]
class RmWorkstation extends Component
{
    use WithFileUploads;
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public ?int $sheet = null;

    public $file = null;

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function show(int $sheet): void
    {
        $this->sheet = $sheet;
        $this->resetPage();
    }

    public function import(WorkstationImporter $importer): void
    {
        abort_unless(auth()->user()->access()->has(Permission::CustomerData), 403);
        $this->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:51200']], [], ['file' => 'workbook']);
        try {
            $upload = $importer->import($this->file->getRealPath(), $this->file->getClientOriginalName(), auth()->user());
        } catch (RuntimeException $e) {
            $this->addError('file', $e->getMessage());

            return;
        }
        $this->reset('file', 'sheet', 'search');
        $this->resetPage();
        session()->flash('success', sprintf(
            '%s: %s %s, %s lines.%s%s',
            $upload->filename,
            $upload->sheet_count,
            $upload->sheet_count === 1 ? 'sheet' : 'sheets',
            number_format($upload->line_count),
            $upload->skipped_count ? ' '.number_format($upload->skipped_count).' lines without a sales code or NIP were left out.' : '',
            $upload->notes ? ' '.implode(' ', $upload->notes) : '',
        ));
    }

    public function render()
    {
        $sheets = DB::table('rm_workstation_sheets')->orderBy('position')->get();
        $current = $sheets->firstWhere('id', $this->sheet) ?? $sheets->first();

        // Only the lines of people at a branch in their scope; everyone for admins
        $ids = auth()->user()->access()->branchIds(Permission::WorkstationView);
        $people = $ids === null ? null : User::whereIn('branch_id', $ids)->get(['marketing_name', 'nip']);
        $scoped = fn (Builder $q) => $people === null ? $q : $q->where(fn (Builder $q) => $q
            ->whereIn('sales_code', $people->pluck('marketing_name')->filter()->values())
            ->orWhere(fn (Builder $q) => $q->whereNull('sales_code')->whereIn('nip', $people->pluck('nip')->filter()->values())));

        $search = trim($this->search);
        $lines = $current === null ? null : DB::table('rm_workstation_lines')
            ->where('sheet_id', $current->id)
            ->where($scoped)
            ->when($search !== '', function (Builder $q) use ($search) {
                $named = User::where('name', 'like', "%$search%")->limit(200)->get(['marketing_name', 'nip']);
                $q->where(fn (Builder $q) => $q
                    ->where('sales_code', 'like', "%$search%")
                    ->orWhere('nip', 'like', "%$search%")
                    ->orWhereIn('sales_code', $named->pluck('marketing_name')->filter()->values())
                    ->orWhere(fn (Builder $q) => $q->whereNull('sales_code')->whereIn('nip', $named->pluck('nip')->filter()->values())));
            })
            ->orderBy('position')
            ->paginate(50);

        $owners = $this->owners(collect($lines?->items() ?? []));

        return view('livewire.rm-workstation', [
            'sheets' => $sheets,
            'current' => $current,
            'columns' => $current ? json_decode($current->columns, true) : [],
            'lines' => $lines,
            'owners' => $owners,
            'unknown' => $this->unknown($scoped),
            'lastUpload' => WorkstationUpload::with('uploader')->latest('id')->first(),
            'canUpload' => auth()->user()->access()->has(Permission::CustomerData),
            'timezone' => config('push.timezone'),
        ]);
    }

    /** The user of each line: "code:…" or "nip:…" => name */
    private function owners($lines): array
    {
        $codes = $lines->pluck('sales_code')->filter()->unique()->values();
        $nips = $lines->whereNull('sales_code')->pluck('nip')->filter()->unique()->values();
        $owners = [];
        foreach (User::whereIn('marketing_name', $codes)->get(['name', 'marketing_name']) as $u) {
            $owners['code:'.$u->marketing_name] = $u->name;
        }
        foreach (User::whereIn('nip', $nips)->get(['name', 'nip']) as $u) {
            $owners['nip:'.$u->nip] = $u->name;
        }

        return $owners;
    }

    /** Sales codes and NIPs in the data that match no user, so nobody sees those lines */
    private function unknown(callable $scoped): array
    {
        $codes = DB::table('rm_workstation_lines')->whereNotNull('sales_code')->where($scoped)->distinct()->pluck('sales_code');
        $nips = DB::table('rm_workstation_lines')->whereNull('sales_code')->where($scoped)->distinct()->pluck('nip');
        $knownCodes = $codes->chunk(1000)->flatMap(fn ($c) => User::whereIn('marketing_name', $c->values())->pluck('marketing_name'));
        $knownNips = $nips->chunk(1000)->flatMap(fn ($c) => User::whereIn('nip', $c->values())->pluck('nip'));

        return [
            'codes' => $codes->diff($knownCodes)->values()->all(),
            'nips' => $nips->diff($knownNips)->values()->all(),
        ];
    }
}
