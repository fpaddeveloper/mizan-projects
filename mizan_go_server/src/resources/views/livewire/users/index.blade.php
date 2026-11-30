<div wire:poll.10s.visible>
    <x-page-header title="Users" description="Register employees and manage their access to MIZAN services.">
        <x-slot:actions>
            <a href="{{ route('users.import') }}" wire:navigate class="btn-ghost"><x-icon name="list-check" class="h-4 w-4" /> Import employees</a>
            <a href="{{ route('users.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add User</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="tab-bar" role="tablist">
            @foreach (['' => 'All', 'signups' => 'Sign-ups', 'active' => 'Active', 'pending' => 'Never signed in', 'unlinked' => 'Not signed up', 'inactive' => 'Inactive'] as $key => $label)
                <x-tab :active="$status === $key" wire:click="setStatus('{{ $key }}')" :count="$counts[$key]">{{ $label }}</x-tab>
            @endforeach
        </div>

        <div class="toolbar">
            <div class="relative flex-1 lg:max-w-sm">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search name, email, NIP, or sales code" class="field pl-9">
            </div>
            <select wire:model.live="branch" class="field lg:w-56">
                <option value="">All branches</option>
                @foreach ($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->code }} · {{ $b->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="role" class="field lg:w-44">
                <option value="">All roles</option>
                @foreach ($roles as $r)
                    <option value="{{ $r->value }}">{{ $r->label() }}</option>
                @endforeach
            </select>
            @if ($groups->isNotEmpty())
                <select wire:model.live="group" class="field lg:w-48">
                    <option value="">All groups</option>
                    @foreach ($groups as $g)
                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                    @endforeach
                </select>
            @endif
            <div wire:loading.delay class="text-xs font-medium text-ink-muted lg:ml-auto">Loading...</div>
        </div>

        {{-- Card list for small screens --}}
        <div class="divide-y divide-line md:hidden">
            @forelse ($users as $user)
                <div wire:key="m-user-{{ $user->id }}" class="flex items-start gap-3 p-4">
                    <x-avatar :user="$user" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate font-semibold">{{ $user->name }}</p>
                                <p class="truncate text-xs text-ink-muted">{{ $user->email ?? 'No login yet' }}</p>
                            </div>
                            @can('manage', $user)
                                <a href="{{ route('users.edit', $user) }}" wire:navigate class="icon-btn" title="Edit">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </a>
                            @endcan
                        </div>
                        <p class="mt-1 text-xs text-ink-muted">
                            {{ $user->job_title ?? 'No job title' }} · {{ $user->branch?->code ?? 'No branch' }}
                            @if ($user->nip) · <span class="font-semibold">{{ $user->nip }}</span> @endif
                        </p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <x-role-badge :role="$user->role" />
                            <x-status-badge :status="$user->status()" />
                        </div>
                        @if ($user->signup_status === \App\Enums\SignupStatus::Waiting)
                            <div class="mt-2 flex gap-2">
                                <button wire:click="startReject({{ $user->id }})" class="btn-ghost px-3 py-1.5 text-xs text-danger">Reject</button>
                                <button wire:click="approve({{ $user->id }})" wire:confirm="Approve {{ $user->name }}?" class="btn-primary px-3 py-1.5 text-xs">Approve</button>
                            </div>
                            @if ($rejecting === $user->id)
                                <form wire:submit="reject" class="mt-2 space-y-2">
                                    <input wire:model="rejectNote" maxlength="300" class="field" placeholder="Why, e.g. wrong branch">
                                    @error('rejectNote') <p class="field-error">{{ $message }}</p> @enderror
                                    <button class="btn-danger w-full justify-center">Reject sign-up</button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            @empty
                <x-empty-state icon="users" title="No users found" description="Try a different keyword or filter." />
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">User</th>
                        <th class="table-head">NIP</th>
                        <th class="table-head">Position</th>
                        <th class="table-head">Branch</th>
                        <th class="table-head">Role</th>
                        <th class="table-head">Status</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr wire:key="user-{{ $user->id }}" class="table-row">
                            <td class="table-cell">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$user" size="h-8 w-8" text="text-xs" />
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold">{{ $user->name }}</p>
                                        <p class="truncate text-xs text-ink-muted">{{ $user->email ?? 'No login yet' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-cell text-xs text-ink-muted">{{ $user->nip ?? '-' }}</td>
                            <td class="table-cell">
                                <p class="font-medium">{{ $user->job_title ?? '-' }}</p>
                                @if ($user->division)
                                    <p class="mt-0.5 text-xs text-ink-muted">{{ $user->division }}</p>
                                @endif
                                @if ($user->marketing_name)
                                    <p class="mt-0.5 inline-flex items-center gap-1 text-xs text-ink-muted"><x-icon name="tag" class="h-3.5 w-3.5" /> {{ $user->marketing_name }}</p>
                                @endif
                                @if ($user->groups->isNotEmpty())
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach ($user->groups as $ug)
                                            <span class="badge bg-primary-soft text-primary-deep">{{ $ug->group->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="table-cell">
                                @if ($user->branch)
                                    <p class="font-medium">{{ $user->branch->name }}</p>
                                    <p class="text-xs text-ink-faint"><span class="font-semibold">{{ $user->branch->code }}</span>{{ $user->area ? ' · '.$user->area : '' }}</p>
                                @else
                                    <span class="text-ink-faint">-</span>
                                @endif
                            </td>
                            <td class="table-cell"><x-role-badge :role="$user->role" /></td>
                            <td class="table-cell">
                                <x-status-badge :status="$user->status()" />
                                @if ($user->signupMatch)
                                    <p class="mt-1 max-w-56 text-xs font-medium text-success-text">Matches employee {{ $user->signupMatch->name }} ({{ $user->signupMatch->nip }}); approving links this login to them</p>
                                @elseif ($user->signup_status === \App\Enums\SignupStatus::Waiting)
                                    <p class="mt-1 max-w-56 text-xs text-ink-muted">Not found in the employee data; approving makes a new user</p>
                                @endif
                                @if ($user->signup_status)
                                    <p class="mt-1 text-xs text-ink-faint">Signed up with Google {{ $user->created_at->diffForHumans() }}{{ $user->signup_sent_at ? ' · sent '.$user->signup_sent_at->diffForHumans() : '' }}</p>
                                    @if ($user->signup_note) <p class="mt-1 max-w-56 text-xs text-danger">{{ $user->signup_note }}</p> @endif
                                @else
                                    <p class="mt-1 text-xs text-ink-faint">{{ $user->last_login_at ? 'Signed in '.$user->last_login_at->diffForHumans() : ($user->hr_seen_at ? 'From HR data '.$user->hr_seen_at->diffForHumans() : 'Registered '.$user->created_at->diffForHumans()) }}</p>
                                @endif
                            </td>
                            <td class="table-cell">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($user->signup_status === \App\Enums\SignupStatus::Waiting)
                                        <button wire:click="startReject({{ $user->id }})" class="btn-ghost px-3 py-1.5 text-xs text-danger">Reject</button>
                                        <button wire:click="approve({{ $user->id }})" wire:confirm="Approve {{ $user->name }}? They can use MIZAN right away." class="btn-primary px-3 py-1.5 text-xs"><x-icon name="check-circle" class="h-4 w-4" /> Approve</button>
                                    @endif
                                    @can('manage', $user)
                                        <a href="{{ route('users.edit', $user) }}" wire:navigate title="Edit"
                                           class="icon-btn"><x-icon name="pencil" class="h-4 w-4" /></a>
                                        @unless ($user->is(auth()->user()))
                                            <button wire:click="toggleActive({{ $user->id }})"
                                                    wire:confirm="{{ $user->is_active ? 'Deactivate' : 'Activate' }} {{ $user->name }}? {{ $user->is_active ? 'Their access to every service will be revoked immediately.' : '' }}"
                                                    title="{{ $user->is_active ? 'Deactivate' : 'Activate' }}"
                                                    class="rounded-lg p-2 {{ $user->is_active ? 'text-ink-muted hover:bg-danger-soft hover:text-danger' : 'text-success hover:bg-success-soft' }}">
                                                <x-icon name="power" class="h-4 w-4" />
                                            </button>
                                        @endunless
                                    @else
                                        <span class="p-2 text-ink-faint" title="Super admin only"><x-icon name="lock" class="h-4 w-4" /></span>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                        @if ($rejecting === $user->id)
                            <tr wire:key="reject-{{ $user->id }}" class="bg-danger-soft/40">
                                <td colspan="7" class="px-5 py-3">
                                    <form wire:submit="reject" class="flex flex-wrap items-start gap-2">
                                        <div class="min-w-64 flex-1">
                                            <label for="rnote" class="sr-only">Why</label>
                                            <input id="rnote" wire:model="rejectNote" maxlength="300" class="field" placeholder="Why, e.g. wrong branch or not an employee" autofocus>
                                            @error('rejectNote') <p class="field-error">{{ $message }}</p> @enderror
                                        </div>
                                        <button type="button" wire:click="$set('rejecting', null)" class="btn-ghost">Cancel</button>
                                        <button class="btn-danger">Reject sign-up</button>
                                    </form>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty-state icon="users" title="No users found" description="Try a different keyword or filter, or register a new user." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>
</div>
