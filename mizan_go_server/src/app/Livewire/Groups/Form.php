<?php

namespace App\Livewire\Groups;

use App\Access\Permission;
use App\Access\UserGroups;
use App\Models\Group;
use App\Models\UserGroup;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** A group's name and the permissions it gives; its members with the branches each one covers. */
class Form extends Component
{
    public ?int $groupId = null;

    public string $name = '';

    public string $description = '';

    /** @var list<string> permission values */
    public array $permissions = [];

    public function mount(?int $id = null): void
    {
        if ($id) {
            $group = Group::findOrFail($id);
            abort_unless(app(UserGroups::class)->mayHandOut(auth()->user(), $group), 403);
            $this->groupId = $group->id;
            $this->name = $group->name;
            $this->description = (string) $group->description;
            $this->permissions = array_map(fn (Permission $p) => $p->value, $group->permissions());
        }
    }

    public function save()
    {
        $access = auth()->user()->access();
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('groups', 'name')->ignore($this->groupId)],
            'description' => ['nullable', 'string', 'max:300'],
            'permissions' => ['array', 'min:1'],
            'permissions.*' => [Rule::enum(Permission::class)],
        ], ['permissions.min' => 'Tick at least one permission.']);

        $picked = array_map(fn ($p) => Permission::from($p), $data['permissions']);
        // Nobody makes a group that does more than they may do themselves, except those who manage access
        $beyond = array_filter($picked, fn (Permission $p) => ! $access->mayGrant($p));
        if ($beyond !== []) {
            $this->addError('permissions', 'You can only give permissions you have: not '.implode(', ', array_map(fn ($p) => $p->label(), $beyond)).'.');

            return;
        }

        $group = Group::updateOrCreate(['id' => $this->groupId], [
            'name' => trim($data['name']),
            'description' => trim((string) $data['description']) ?: null,
        ]);
        $group->setPermissions($picked);
        if (! $group->needsScope()) {
            // Nothing scoped is left, so the members' scopes don't apply
            UserGroup::where('group_id', $group->id)->update(['scope_type' => null]);
        }

        session()->flash('success', "{$group->name} is saved.");

        return $this->redirectRoute('groups.index', navigate: true);
    }

    public function render()
    {
        $members = $this->groupId
            ? UserGroup::with('user.branch', 'scopes.branch', 'scopes.area')->where('group_id', $this->groupId)->get()->sortBy('user.name')
            : collect();
        $scoped = collect($this->permissions)->contains(fn ($p) => Permission::tryFrom($p)?->scoped());

        return view('livewire.groups.form', [
            'features' => Permission::byFeature(),
            'mine' => auth()->user()->access(),
            'members' => $members,
            'scoped' => $scoped,
            'unscopedMembers' => $scoped ? $members->whereNull('scope_type')->count() : 0,
        ])->title($this->groupId ? 'Edit Group' : 'New Group');
    }
}
