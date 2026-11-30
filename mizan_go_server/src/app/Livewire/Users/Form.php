<?php

namespace App\Livewire\Users;

use App\Access\ScopeType;
use App\Access\UserGroups;
use App\Auth\MegaSyariah\AuthService;
use App\Employees\Names;
use App\Enums\AccountType;
use App\Enums\Role;
use App\Images\InvalidImage;
use App\Keycloak\KeycloakException;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Group;
use App\Models\Religion;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\UserDirectory;
use Closure;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use WithFileUploads;

    public ?User $user = null;

    public string $name = '';

    public string $email = '';

    public string $nip = '';

    public string $job_title = '';

    public string $marketing_name = '';

    public string $division = '';

    public string $role = 'user';

    public ?string $branch_id = null;

    public ?string $religion_id = null;

    public $photo = null;

    /**
     * An AccountType value: the board of directors and outsource staff sign in with a Mizan username and
     * password, never through the bank. Empty for everyone else.
     */
    public string $account_type = '';

    /** For an account without a login and without an email: the username they will sign in with. */
    public string $login_username = '';

    /** Their own password, for an account type that signs in with one. */
    public string $password = '';

    public string $password_confirmation = '';

    /** @var list<array{group_id: string, scope_type: ?string, branch_ids: list<string>, area_ids: list<string>}> */
    public array $assignments = [];

    public string $addGroup = '';

    public function mount(?User $user = null): void
    {
        if ($user?->exists) {
            abort_unless(auth()->user()->can('manage', $user), 403);

            $this->user = $user;
            $this->fill([
                'name' => $user->name,
                'email' => (string) $user->email,
                'nip' => (string) $user->nip,
                'job_title' => (string) $user->job_title,
                'marketing_name' => (string) $user->marketing_name,
                'division' => (string) $user->division,
                'role' => $user->role->value,
                'branch_id' => $user->branch_id ? (string) $user->branch_id : null,
                'religion_id' => $user->religion_id ? (string) $user->religion_id : null,
                'account_type' => (string) $user->account_type?->value,
            ]);
            $this->assignments = UserGroup::with('scopes')->where('user_id', $user->id)->orderBy('id')->get()
                ->map(fn (UserGroup $g) => [
                    'group_id' => (string) $g->group_id,
                    'scope_type' => $g->scope_type?->value,
                    'branch_ids' => $g->scopes->pluck('branch_id')->filter()->map(fn ($id) => (string) $id)->values()->all(),
                    'area_ids' => $g->scopes->pluck('area_id')->filter()->map(fn ($id) => (string) $id)->values()->all(),
                ])->all();
        }
    }

    /** Regular admins cannot grant the super admin role; people managing users through a group give only groups. */
    public function allowedRoles(): array
    {
        return match (auth()->user()->role) {
            Role::SuperAdmin => Role::cases(),
            Role::Admin, Role::AdminUser => [Role::Admin, Role::AdminUser, Role::User],
            default => [Role::User],
        };
    }

    public function addAssignment(): void
    {
        $group = Group::find((int) $this->addGroup);
        if ($group && ! collect($this->assignments)->contains('group_id', (string) $group->id)) {
            // Most groups are given for the person's own branch; change it when it is wider
            $this->assignments[] = [
                'group_id' => (string) $group->id,
                'scope_type' => $group->needsScope() ? ($this->branch_id ? ScopeType::OwnBranch->value : ScopeType::Branches->value) : null,
                'branch_ids' => [],
                'area_ids' => [],
            ];
        }
        $this->addGroup = '';
    }

    public function removeAssignment(int $index): void
    {
        unset($this->assignments[$index]);
        $this->assignments = array_values($this->assignments);
        $this->resetErrorBag();
    }

    protected function rules(): array
    {
        $id = $this->user?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            // Empty for employees who haven't signed up; they get their login when they do, or when an email is added
            'email' => [$this->user?->keycloak_id && ! $this->user->signsInWithUsername() ? 'required' : 'nullable', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($id)],
            'job_title' => ['nullable', 'string', 'max:150'],
            'marketing_name' => ['nullable', 'string', 'max:50', Rule::unique('users', 'marketing_name')->ignore($id)],
            'division' => ['nullable', 'string', 'max:100'],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, $this->allowedRoles()))],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'religion_id' => ['nullable', 'integer', Rule::exists('religions', 'id')],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'account_type' => ['nullable', Rule::enum(AccountType::class)],
            // A new board member or outsource staff needs a password to sign in with at all
            'password' => [$this->signsInWithPassword() && ! $this->user?->password_set_at ? 'required' : 'nullable', 'string', 'min:8', 'max:200', 'confirmed'],
            'login_username' => $this->picksUsername()
                ? ['nullable', 'required_with:password', 'string', 'min:3', 'max:100', 'regex:/^[a-z0-9][a-z0-9._-]*$/', Rule::unique('users', 'username'), Rule::unique('users', 'email'), $this->notSomeonesNip(...)]
                : ['nullable'],
        ];
    }

    protected function validationAttributes(): array
    {
        return ['login_username' => 'username', 'name' => 'full name', 'nip' => 'NIP', 'job_title' => 'job title', 'marketing_name' => 'marketing name', 'branch_id' => 'branch', 'religion_id' => 'religion', 'photo' => 'photo'];
    }

    public function save(UserDirectory $directory, UserGroups $groups)
    {
        $this->nip = Names::nip($this->nip) ?? '';
        $this->login_username = mb_strtolower(trim($this->login_username));
        $data = $this->validate();
        $data['email'] = $data['email'] ?: null;
        $password = $this->signsInWithPassword() ? ($data['password'] ?: null) : null;
        unset($data['photo'], $data['password'], $data['login_username'], $data['account_type']);
        $data['nip'] = $data['nip'] ?: null;
        $data['job_title'] = $data['job_title'] ?: null;
        $data['marketing_name'] = $data['marketing_name'] ?: null;
        $data['division'] = trim($data['division']) ?: null;
        $data['branch_id'] = $data['branch_id'] ? (int) $data['branch_id'] : null;
        $data['religion_id'] = $data['religion_id'] ? (int) $data['religion_id'] : null;

        if ($this->user?->is(auth()->user()) && $data['role'] !== $this->user->role->value) {
            $this->addError('role', 'You cannot change your own role.');

            return;
        }

        $creating = $this->user === null;
        try {
            // Groups and the username are checked first, so nothing changes in Keycloak when they are wrong
            $wanted = $groups->prepare($this->user, $data['branch_id'], $this->assignments, auth()->user());
            if ($password !== null && $this->picksUsername() && $directory->usernameTaken($this->login_username)) {
                $this->addError('login_username', 'This username is already taken in Keycloak.');

                return;
            }
            $saved = $this->user
                ? $directory->update($this->user, $data, $this->photo)
                : $directory->create($data, $this->photo);
            // Saved from here on: trying again after a failure below changes this person, not a new one
            $this->user = $saved;
            $groups->save($saved, $wanted, auth()->user());
            if ($password !== null) {
                $directory->setPassword($saved, $this->login_username, $password);
            }
            // Back to the bank's sign-in: the password goes
            if (! $this->signsInWithPassword() && $saved->password_set_at) {
                $directory->removePassword($saved);
            }
            $saved->forceFill(['account_type' => AccountType::tryFrom($this->account_type)])->save();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return;
        } catch (InvalidImage $e) {
            $this->addError('photo', $e->getMessage());

            return;
        } catch (KeycloakException $e) {
            if ($e->getCode() === 409) {
                $this->addError('email', 'This email is already registered in Keycloak.');

                return;
            }
            report($e);
            session()->flash('error', 'Could not save to Keycloak. Please try again.');

            return;
        }

        session()->flash('success', $data['name'].' was '.($creating ? 'registered' : 'updated').' successfully.');

        return $this->redirectRoute('users.index', navigate: true);
    }

    /**
     * The bank's sign-in names people after their NIP in Keycloak, and links someone to the Keycloak user with
     * that name. A username given here that is someone else's NIP would let that person in as them, so
     * it can't be a NIP of anyone in Mizan, nor look like one (digits and dots), except their own.
     */
    private function notSomeonesNip(string $attribute, mixed $value, Closure $fail): void
    {
        $value = (string) $value;
        if (Names::nip($value) === Names::nip($this->nip)) {
            return;
        }
        $owner = User::employeeWithNip($value);
        if (($owner && ! $owner->is($this->user)) || preg_match('/^[0-9.]+$/', $value)) {
            $fail('This username is a NIP. Pick a name, e.g. budi.santoso, or their own NIP.');
        }
    }

    /** The board of directors and outsource staff sign in with a password given here, not through the bank. */
    public function signsInWithPassword(): bool
    {
        return AccountType::tryFrom($this->account_type) !== null;
    }

    /** Someone with neither a login nor an email signs in with a username picked here, once. */
    public function picksUsername(): bool
    {
        return $this->user?->keycloak_id === null && trim($this->email) === '';
    }

    public function removePassword(UserDirectory $directory): void
    {
        if (! $this->user?->password_set_at) {
            return;
        }
        try {
            $directory->removePassword($this->user);
        } catch (KeycloakException $e) {
            report($e);
            session()->flash('error', 'Could not remove the password in Keycloak. Please try again.');

            return;
        }
        $this->user->forceFill(['account_type' => null])->save();
        $this->account_type = '';
        session()->flash('success', 'The password was removed; '.$this->user->name.' signs in through the bank again.');
    }

    /** How many active people work at the branches an assignment covers, so the admin sees if it is right. */
    private function coveredPeople(array $a): ?int
    {
        $branchIds = match (ScopeType::tryFrom((string) ($a['scope_type'] ?? ''))) {
            ScopeType::All => null,
            ScopeType::OwnBranch => $this->branch_id ? [(int) $this->branch_id] : [],
            ScopeType::OwnArea => ($area = $this->branch_id ? Branch::whereKey($this->branch_id)->value('area_id') : null) ? Branch::where('area_id', $area)->pluck('id')->all() : [],
            ScopeType::Branches => array_map('intval', $a['branch_ids'] ?? []),
            ScopeType::Areas => Branch::whereIn('area_id', array_map('intval', $a['area_ids'] ?? []))->pluck('id')->all(),
            default => [],
        };

        return User::where('is_active', true)->when($branchIds !== null, fn ($q) => $q->whereIn('branch_id', $branchIds))->count();
    }

    public function render()
    {
        return view('livewire.users.form', [
            'branches' => Branch::with('area')->where('is_active', true)->orWhere('id', $this->branch_id)->orderBy('name')->get(),
            // Suggestions from divisions already in use
            'religions' => Religion::where('is_active', true)->orWhere('id', $this->religion_id)->ordered()->get(),
            'divisions' => User::whereNotNull('division')->distinct()->orderBy('division')->pluck('division'),
            'area' => $this->branch_id ? Branch::with('area')->find($this->branch_id)?->area?->name : null,
            'roles' => $this->allowedRoles(),
            'groups' => $allGroups = Group::orderBy('name')->get()->keyBy('id'),
            'givable' => $allGroups->filter(fn (Group $g) => app(UserGroups::class)->mayHandOut(auth()->user(), $g)),
            'needsScope' => $allGroups->map(fn (Group $g) => $g->needsScope()),
            'areas' => Area::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'scopeTypes' => ScopeType::cases(),
            'covered' => collect($this->assignments)->map(fn ($a) => $this->coveredPeople($a)),
            'editingSelf' => $this->user?->is(auth()->user()) ?? false,
            // The username field of a brand-new login, or the name an existing one signs in with
            'picksUsername' => $this->picksUsername(),
            'accountTypes' => AccountType::cases(),
            'signInName' => $this->user?->keycloak_id ? ($this->user->username ?? $this->user->email) : (trim($this->email) ?: null),
            'passwordFormShown' => app(AuthService::class)->enabled() || config('keycloak.login.password'),
            'positions' => $this->user ? $this->user->positions()->with(['branch', 'employeeImport', 'changer'])->get() : collect(),
        ])->title($this->user ? 'Edit User' : 'Add User');
    }
}
