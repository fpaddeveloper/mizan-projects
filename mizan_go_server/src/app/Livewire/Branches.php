<?php

namespace App\Livewire;

use App\Models\Area;
use App\Models\Branch;
use App\Services\UserDirectory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Branches')]
class Branches extends Component
{
    use WithPagination;

    public string $search = '';

    #[Url]
    public string $area = '';

    public ?int $editingId = null;

    public bool $showForm = false;

    public string $code = '';

    public string $name = '';

    public ?string $area_id = null;

    public bool $is_active = true;

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedArea(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'code', 'name');
        $this->area_id = $this->area !== '' ? $this->area : null;
        $this->is_active = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $branch = Branch::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $branch->id;
        $this->code = $branch->code;
        $this->name = $branch->name;
        $this->area_id = $branch->area_id ? (string) $branch->area_id : null;
        $this->is_active = $branch->is_active;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->showForm = false;
    }

    public function save(UserDirectory $directory): void
    {
        $data = $this->validate([
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('branches', 'code')->ignore($this->editingId)],
            'name' => ['required', 'string', 'max:255'],
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'is_active' => ['boolean'],
        ], [], ['code' => 'code', 'name' => 'name', 'area_id' => 'area']);
        $data['code'] = strtoupper($data['code']);

        $branch = $this->editingId ? Branch::findOrFail($this->editingId) : new Branch;
        // Code or area changed: users of this branch follow (database + Keycloak)
        $changed = $branch->exists && ($branch->code !== $data['code'] || (int) $branch->area_id !== (int) $data['area_id']);
        $branch->fill($data)->save();

        if ($changed && ($warning = $directory->syncBranchUsers([$branch->id]))) {
            session()->flash('error', $warning);
        }

        $this->showForm = false;
        session()->flash('success', "Branch {$branch->name} saved.");
    }

    public function render()
    {
        $like = '%'.mb_strtolower($this->search).'%';

        return view('livewire.branches', [
            'areas' => Area::orderBy('name')->get(),
            'branches' => Branch::with('area')->withCount('users')
                ->when($this->area !== '', fn ($q) => $q->where('area_id', (int) $this->area))
                ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                    ->whereRaw('lower(code) like ?', [$like])->orWhereRaw('lower(name) like ?', [$like])))
                ->orderBy('code')
                ->paginate(25),
        ]);
    }
}
