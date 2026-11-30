<?php

namespace App\Livewire\Groups;

use App\Access\UserGroups;
use App\Models\Group;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Groups of permissions and how many people have each. */
#[Title('Groups')]
class Index extends Component
{
    public function delete(int $id, UserGroups $userGroups): void
    {
        $group = Group::withCount('members')->findOrFail($id);
        abort_unless($userGroups->mayHandOut(auth()->user(), $group), 403);
        $group->delete();
        session()->flash('success', "{$group->name} is deleted; {$group->members_count} people lost it.");
    }

    public function render(UserGroups $userGroups)
    {
        $groups = Group::withCount('members')->orderBy('name')->get();

        return view('livewire.groups.index', [
            'groups' => $groups,
            'editable' => $groups->filter(fn (Group $g) => $userGroups->mayHandOut(auth()->user(), $g))->keys()->flip(),
        ]);
    }
}
