<?php

namespace App\Livewire;

use App\Models\Religion;
use App\Models\User;
use App\Services\UserDirectory;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The religions people pick from in the app. "Adzan" makes the app ring the call to prayer
 * at prayer times for its followers. Religions are turned off instead of deleted, so
 * people who already picked one keep it.
 */
#[Title('Religions')]
class Religions extends Component
{
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public bool $plays_adzan = false;

    public bool $is_active = true;

    public int $sort_order = 0;

    public function create(): void
    {
        $this->resetValidation();
        $this->reset('editingId', 'name', 'plays_adzan');
        $this->is_active = true;
        $this->sort_order = (int) Religion::max('sort_order') + 1;
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $religion = Religion::findOrFail($id);
        $this->resetValidation();
        $this->editingId = $religion->id;
        $this->name = $religion->name;
        $this->plays_adzan = $religion->plays_adzan;
        $this->is_active = $religion->is_active;
        $this->sort_order = $religion->sort_order;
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
            'name' => ['required', 'string', 'max:50', Rule::unique('religions', 'name')->ignore($this->editingId)],
            'plays_adzan' => ['boolean'],
            'is_active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
        ]);

        $religion = $this->editingId ? Religion::findOrFail($this->editingId) : new Religion;
        $renamed = $religion->exists && $religion->name !== $data['name'];
        $religion->fill($data)->save();

        $this->showForm = false;
        session()->flash('success', "Religion {$religion->name} saved.");

        // Keycloak keeps the name, so renaming updates everyone who follows it
        if ($renamed && ($warning = $directory->syncReligionUsers($religion))) {
            session()->flash('error', $warning);
        }
    }

    public function render()
    {
        return view('livewire.religions', [
            'religions' => Religion::withCount('users')->ordered()->get(),
            'unset' => User::whereNull('religion_id')->count(),
        ]);
    }
}
