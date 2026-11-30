<?php

namespace App\Livewire;

use App\Models\Area;
use App\Services\UserDirectory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Area master data. Each branch belongs to one area; a user's area follows their branch.
 * Renaming an area updates every user in it (database + Keycloak). Areas are turned off instead of deleted.
 */
#[Title('Areas')]
class Areas extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'name');
        $this->is_active = true;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $area = Area::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $area->id;
        $this->name = $area->name;
        $this->is_active = $area->is_active;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->showForm = false;
    }

    public function save(UserDirectory $directory): void
    {
        $this->name = trim($this->name);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('areas', 'name')->ignore($this->editingId)],
            'is_active' => ['boolean'],
        ]);

        $area = $this->editingId ? Area::findOrFail($this->editingId) : new Area;
        $renamed = $area->exists && $area->name !== $data['name'];
        $area->fill($data)->save();

        $this->showForm = false;
        session()->flash('success', "Area {$area->name} saved.");

        if ($renamed && ($warning = $directory->syncBranchUsers($area->branches()->pluck('id')->all()))) {
            session()->flash('error', $warning);
        }
    }

    public function render()
    {
        return view('livewire.areas', [
            'areas' => Area::withCount(['branches', 'users'])->orderBy('name')->get(),
        ]);
    }
}
