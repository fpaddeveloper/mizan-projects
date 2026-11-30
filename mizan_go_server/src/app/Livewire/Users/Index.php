<?php

namespace App\Livewire\Users;

use App\Enums\Role;
use App\Keycloak\KeycloakException;
use App\Models\Branch;
use App\Models\Group;
use App\Models\User;
use App\Services\Signups;
use App\Services\UserDirectory;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Users')]
class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $branch = '';

    #[Url(except: '')]
    public string $role = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $group = '';

    /** The sign-up being rejected, and why */
    public ?int $rejecting = null;

    public string $rejectNote = '';

    public function updated($property): void
    {
        if (in_array($property, ['search', 'branch', 'role', 'status', 'group'])) {
            $this->resetPage();
        }
    }

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function setStatus(string $status): void
    {
        $this->status = in_array($status, ['signups', 'active', 'pending', 'unlinked', 'inactive'], true) ? $status : '';
        $this->resetPage();
    }

    public function toggleActive(int $id, UserDirectory $directory): void
    {
        $user = User::findOrFail($id);
        $me = auth()->user();

        abort_if($user->is($me), 403, 'You cannot deactivate your own account.');
        abort_unless($me->can('manage', $user), 403);

        try {
            $directory->setActive($user, ! $user->is_active);
            session()->flash('success', "{$user->name} is now ".($user->is_active ? 'active' : 'inactive').'.');
        } catch (KeycloakException $e) {
            report($e);
            session()->flash('error', 'Could not update the status in Keycloak. Please try again.');
        }
    }

    public function approve(int $id, Signups $signups): void
    {
        $user = User::findOrFail($id);
        try {
            $signups->approve($user, auth()->user());
        } catch (ValidationException $e) {
            session()->flash('error', collect($e->errors())->flatten()->first());

            return;
        }
        session()->flash('success', "{$user->name} is approved and can use MIZAN now.");
    }

    public function startReject(int $id): void
    {
        $this->rejecting = $id;
        $this->rejectNote = '';
        $this->resetErrorBag();
    }

    public function reject(Signups $signups): void
    {
        $this->resetErrorBag();
        $user = User::findOrFail($this->rejecting);
        try {
            $signups->reject($user, auth()->user(), $this->rejectNote);
        } catch (ValidationException $e) {
            $this->addError('rejectNote', collect($e->errors())->flatten()->first());

            return;
        }
        $this->rejecting = null;
        session()->flash('success', "{$user->name}'s sign-up is rejected. They can fix it and send it again.");
    }

    public function render()
    {
        $users = User::with('branch', 'signupMatch', 'groups.group')
            ->search($this->search)
            ->when($this->branch, fn ($q) => $q->where('branch_id', $this->branch))
            ->when($this->role, fn ($q) => $q->where('role', $this->role))
            ->when($this->status === 'signups', fn ($q) => $q->whereNotNull('signup_status')->orderByRaw("case signup_status when 'waiting' then 0 when 'profile' then 1 else 2 end"))
            ->when($this->status === 'active', fn ($q) => $q->where('is_active', true)->whereNotNull('last_login_at')->whereNull('signup_status'))
            ->when($this->status === 'pending', fn ($q) => $q->where('is_active', true)->whereNotNull('keycloak_id')->whereNull('last_login_at'))
            ->when($this->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($this->status === 'unlinked', fn ($q) => $q->where('is_active', true)->whereNull('keycloak_id'))
            ->when($this->group, fn ($q) => $q->whereHas('groups', fn ($q) => $q->where('group_id', $this->group)))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.users.index', [
            'users' => $users,
            'counts' => [
                '' => User::count(),
                'signups' => User::where('signup_status', 'waiting')->count(),
                'active' => User::where('is_active', true)->whereNotNull('last_login_at')->whereNull('signup_status')->count(),
                'pending' => User::where('is_active', true)->whereNotNull('keycloak_id')->whereNull('last_login_at')->count(),
                'unlinked' => User::where('is_active', true)->whereNull('keycloak_id')->count(),
                'inactive' => User::where('is_active', false)->count(),
            ],
            'groups' => Group::orderBy('name')->get(['id', 'name']),
            'branches' => Branch::orderBy('name')->get(),
            'roles' => Role::cases(),
        ]);
    }
}
