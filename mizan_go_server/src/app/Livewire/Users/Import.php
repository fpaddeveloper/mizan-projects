<?php

namespace App\Livewire\Users;

use App\Employees\EmployeeFile;
use App\Employees\EmployeeSync;
use App\Imports\XlsxWriter;
use App\Models\Branch;
use App\Models\EmployeeImport;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Upload the monthly HR employee file, see what it changes, then apply it. */
#[Title('Import Employees')]
class Import extends Component
{
    use WithFileUploads;

    private const DIR = 'employee-imports';

    public $file = null;

    /** The uploaded file, kept until it is applied or replaced */
    #[Locked]
    public ?string $stored = null;

    #[Locked]
    public ?string $fileName = null;

    /** @var array<string, string> md5 of an Office name => branch id picked for it (names have dots, which Livewire reads as nesting) */
    public array $offices = [];

    public function updatedFile(): void
    {
        $this->resetErrorBag();
        $this->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:20480']], [], ['file' => 'file']);
        $this->forget();
        $this->stored = $this->file->storeAs(self::DIR, Str::uuid().'.xlsx', 'local');
        $this->fileName = $this->file->getClientOriginalName();
        $this->file = null;
        $this->offices = [];
    }

    public function cancel(): void
    {
        $this->forget();
    }

    /** An example file with the columns the import reads, and the branch names the Office column can use. */
    public function template(): BinaryFileResponse
    {
        $branches = Branch::where('is_active', true)->orderBy('code')->get(['code', 'name']);
        $office = fn (int $i) => $branches[$i]->name ?? 'KC Medan';
        $path = tempnam(sys_get_temp_dir(), 'emp').'.xlsx';
        XlsxWriter::write($path, [
            'Employees' => [
                ['No', 'Emp ID', 'Full Name', 'Position', 'Divisi', 'Office'],
                [1, '22.0001.1.80', 'Contoh Pegawai Satu', 'Relationship Manager', 'Funding', $office(2)],
                [2, '22.0002.1.85', 'Contoh Pegawai Dua', 'Branch Manager', '-', $office(3)],
            ],
            'Branches' => [['Code', 'Office'], ...$branches->map(fn (Branch $b) => [$b->code, $b->name])->all()],
        ]);

        return response()->download($path, 'template-import-employees.xlsx')->deleteFileAfterSend();
    }

    public function apply(EmployeeSync $sync)
    {
        $file = $this->read();
        if (! $file) {
            return;
        }
        $offices = $this->picked($file);
        $summary = $sync->apply($sync->plan($file, $offices), auth()->user(), (string) $this->fileName, $offices);
        $this->forget();

        session()->flash('success', sprintf(
            'Employee data applied: %d new, %d changed.%s',
            $summary['added'], $summary['changed'],
            $summary['failed'] ? " {$summary['failed']} people could not be updated in Keycloak; apply the file again later." : '',
        ));

        return $this->redirectRoute('users.index', navigate: true);
    }

    private function read(): ?EmployeeFile
    {
        if (! $this->isOurs($this->stored) || ! Storage::disk('local')->exists($this->stored)) {
            $this->forget();

            return null;
        }
        try {
            return EmployeeFile::read(Storage::disk('local')->path($this->stored));
        } catch (RuntimeException $e) {
            $this->addError('file', $e->getMessage());
            $this->forget();

            return null;
        }
    }

    private function forget(): void
    {
        if ($this->isOurs($this->stored)) {
            Storage::disk('local')->delete($this->stored);
        }
        $this->stored = null;
        $this->fileName = null;
    }

    /** @return array<string, string> Office name => branch id */
    private function picked(EmployeeFile $file): array
    {
        $out = [];
        foreach ($file->rows as $row) {
            if (filled($this->offices[md5($row->office)] ?? null)) {
                $out[$row->office] = $this->offices[md5($row->office)];
            }
        }

        return $out;
    }

    private function isOurs(?string $path): bool
    {
        return $path !== null && preg_match('#^'.self::DIR.'/[0-9a-f-]{36}\.xlsx$#', $path) === 1;
    }

    public function render(EmployeeSync $sync)
    {
        $file = $this->stored ? $this->read() : null;

        return view('livewire.users.import', [
            'plan' => $file ? $sync->plan($file, $this->picked($file)) : null,
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'branchNames' => Branch::pluck('name', 'id'),
            'recent' => EmployeeImport::with('user:id,name')->latest('id')->limit(5)->get(),
            'timezone' => config('push.timezone'),
        ]);
    }
}
