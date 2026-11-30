<?php

namespace App\Livewire;

use App\Branches\BranchFile;
use App\Branches\BranchImport as Importer;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;

/** Upload the bank's branch list, see what it changes, then apply it. */
#[Title('Import Branches')]
class BranchImport extends Component
{
    use WithFileUploads;

    private const DIR = 'branch-imports';

    public $file = null;

    /** The uploaded file, kept until it is applied or replaced */
    #[Locked]
    public ?string $stored = null;

    #[Locked]
    public ?string $fileName = null;

    public bool $deactivateMissing = false;

    public function updatedFile(): void
    {
        $this->resetErrorBag();
        $this->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120']], [], ['file' => 'file']);
        $extension = strtolower($this->file->getClientOriginalExtension()) === 'csv' ? 'csv' : 'xlsx';
        $this->forget();
        $this->stored = $this->file->storeAs(self::DIR, Str::uuid().'.'.$extension, 'local');
        $this->fileName = $this->file->getClientOriginalName();
        $this->file = null;
        $this->deactivateMissing = false;
    }

    public function cancel(): void
    {
        $this->forget();
    }

    public function apply(Importer $importer)
    {
        $file = $this->read();
        if (! $file) {
            return;
        }
        $result = $importer->apply($importer->plan($file), $this->deactivateMissing);
        $this->forget();

        session()->flash('success', sprintf(
            'Branch list applied: %d new, %d changed%s.',
            $result['added'], $result['changed'], $result['deactivated'] ? ", {$result['deactivated']} deactivated" : '',
        ));
        if ($result['warning']) {
            session()->flash('error', $result['warning']);
        }

        return $this->redirectRoute('branches.index', navigate: true);
    }

    private function read(): ?BranchFile
    {
        if (! $this->isOurs($this->stored) || ! Storage::disk('local')->exists($this->stored)) {
            $this->forget();

            return null;
        }
        try {
            return BranchFile::read(Storage::disk('local')->path($this->stored), pathinfo($this->stored, PATHINFO_EXTENSION));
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

    private function isOurs(?string $path): bool
    {
        return $path !== null && preg_match('#^'.self::DIR.'/[0-9a-f-]{36}\.(xlsx|csv)$#', $path) === 1;
    }

    public function render(Importer $importer)
    {
        $file = $this->stored ? $this->read() : null;

        return view('livewire.branch-import', ['plan' => $file ? $importer->plan($file) : null]);
    }
}
