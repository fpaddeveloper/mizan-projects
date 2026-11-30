<?php

namespace App\Livewire\Customers;

use App\Jobs\ImportCustomerData;
use App\Models\Customer;
use App\Models\CustomerFormat;
use App\Models\CustomerUpload;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Customer data: the upload that feeds the pop-up after a CIF, and the approvers' warnings, and a look at any customer as the pop-up shows them.
 */
#[Title('Customer Data')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public $file = null;

    /** For a .csv file: which sheet it is */
    public string $csvSource = '';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $cif = '';

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function upload(): void
    {
        $this->resetErrorBag();
        $this->validate(['file' => ['required', 'file', 'max:102400', 'extensions:xlsx,csv']], [
            'file.required' => 'Choose the file first.',
            'file.extensions' => 'Upload an .xlsx or .csv file.',
        ]);
        $name = $this->file->getClientOriginalName();
        $csv = str_ends_with(mb_strtolower($name), '.csv');
        if ($csv && ! CustomerFormat::where('source', $this->csvSource)->exists()) {
            $this->addError('file', 'Choose which sheet this CSV file is.');

            return;
        }
        if (CustomerUpload::whereIn('status', [CustomerUpload::QUEUED, CustomerUpload::PROCESSING])->exists()) {
            $this->addError('file', 'Another upload is still being read. Wait until it is done.');

            return;
        }

        $path = $this->file->storeAs('customer-uploads', uniqid('', true).($csv ? '.csv' : '.xlsx'), 'local');
        $upload = CustomerUpload::create([
            'filename' => mb_substr($name, 0, 250),
            'path' => $path,
            'status' => CustomerUpload::QUEUED,
            'sources' => $csv ? [$this->csvSource] : null,
            'uploaded_by' => auth()->id(),
        ]);
        ImportCustomerData::dispatch($upload->id);
        $this->file = null;
        session()->flash('success', 'The file is being read. This page updates when it is done.');
    }

    public function show(string $cif): void
    {
        $this->cif = $this->cif === $cif ? '' : $cif;
    }

    public function render()
    {
        $search = trim($this->search);
        $uploads = CustomerUpload::with('uploader:id,name')->latest('id')->limit(6)->get();

        $formats = CustomerFormat::orderBy('position')->get();

        return view('livewire.customers.index', [
            'formats' => $formats,
            'undecided' => $formats->sum(fn ($f) => collect($f->columns)->where('role', 'unmapped')->count()),
            'customers' => Customer::with('branch:id,name')
                ->whereNotNull('summary')
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('cif', 'like', '%'.strtoupper($search).'%')
                    ->orWhere('name', 'like', "%$search%")
                    ->orWhere('sales_codes', 'like', "%$search%")))
                ->orderBy('name')
                ->paginate(30),
            'total' => Customer::whereNotNull('summary')->count(),
            'accounts' => DB::table('customer_accounts')->selectRaw('source, count(*) as n')->groupBy('source')->pluck('n', 'source'),
            'uploads' => $uploads,
            'running' => $uploads->contains(fn (CustomerUpload $u) => $u->isRunning()),
            'opened' => $this->cif !== '' ? Customer::with('branch:id,name')->where('cif', $this->cif)->first() : null,
            'timezone' => config('push.timezone'),
        ]);
    }
}
