@php
    $roleInfo = [
        'super_admin' => ['Full access, including managing other admins', 'shield'],
        'admin' => ['Manages users and branches in the admin console', 'briefcase'],
        'admin_user' => ['Only manages admin accounts and the groups that give permissions', 'users'],
        'user' => ['Uses the MIZAN apps without admin access', 'user'],
    ];
@endphp
<div>
    <x-page-header :title="$user ? 'Edit User' : 'Add User'"
                   :description="$user ? 'Changes apply immediately to every MIZAN service.' : 'Registered users can sign in with SSO using this email.'">
        <x-slot:actions>
            <a href="{{ route('users.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Back</a>
            @if ($user)
                <a href="{{ route('activity', ['user' => $user->id]) }}" wire:navigate class="btn-ghost"><x-icon name="clock" class="h-4 w-4" /> Activity</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <form wire:submit="save" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-1">
            <div class="card p-5 text-center lg:sticky lg:top-6">
                <div class="relative mx-auto w-fit">
                    @if ($photo && method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                        <img src="{{ $photo->temporaryUrl() }}" class="h-28 w-28 rounded-full object-cover ring-4 ring-primary-soft" alt="">
                    @elseif ($user)
                        <x-avatar :user="$user" size="h-28 w-28" text="text-3xl" class="ring-4! ring-primary-soft!" />
                    @else
                        <span class="flex h-28 w-28 items-center justify-center rounded-full bg-canvas text-ink-faint ring-4 ring-primary-soft">
                            <x-icon name="user" class="h-12 w-12" />
                        </span>
                    @endif
                    <label class="absolute bottom-0 right-0 flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-primary text-white ring-4 ring-white hover:bg-primary-deep" title="Upload photo">
                        <x-icon name="camera" class="h-4 w-4" />
                        <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                </div>
                <div wire:loading wire:target="photo" class="mt-3 text-xs font-medium text-primary">Uploading...</div>
                <p class="mt-4 text-sm font-semibold">{{ $name ?: 'Full name' }}</p>
                <p class="text-xs text-ink-muted">{{ $email ?: 'name@example.com' }}</p>
                @error('photo') <p class="field-error">{{ $message }}</p> @enderror
                <p class="mt-4 rounded-xl bg-canvas px-4 py-3 text-left text-xs leading-relaxed text-ink-muted">
                    Photo is optional (JPG/PNG/WebP, max 2 MB). If empty, the SSO account photo is used on first sign-in.
                </p>
                @if ($user)
                    <dl class="mt-4 space-y-2 border-t border-line pt-4 text-left text-xs">
                        <div class="flex justify-between"><dt class="text-ink-muted">Status</dt><dd><x-status-badge :status="$user->status()" /></dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">Last sign-in</dt><dd class="font-medium">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">Registered</dt><dd class="font-medium">{{ $user->created_at->format('M j, Y') }}</dd></div>
                    </dl>
                @endif
            </div>
        </div>

        <div class="space-y-5 lg:col-span-2">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Identity</h2>
                    <p class="text-xs text-ink-muted">Must match the Mega Syariah / Google account used to sign in.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="field-label">Full name <span class="text-danger">*</span></label>
                        <input id="name" type="text" wire:model.blur="name" class="field" placeholder="e.g. Budi Santoso">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="email" class="field-label">Email @if ($user?->keycloak_id) <span class="text-danger">*</span> @else <span class="font-normal text-ink-muted">(optional until they sign in)</span> @endif</label>
                        <div class="relative">
                            <x-icon name="mail" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <input id="email" type="email" wire:model.blur="email" class="field pl-9" placeholder="nama@megasyariah.co.id">
                        </div>
                        @error('email') <p class="field-error">{{ $message }}</p> @enderror
                        @unless ($user?->keycloak_id)
                            <p class="field-hint">Without an email they can't sign in yet. They link their own login when they sign up with their NIP and name, or with their name and branch. The board of directors and outsource staff get a username and password below.</p>
                        @endunless
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Sign-in</h2>
                    <p class="text-xs text-ink-muted">The board of directors and outsource staff sign in with a MIZAN username and password. Everyone else signs in through the bank.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line px-3.5 py-3 has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                            <input type="radio" wire:model.live="account_type" value="" class="mt-0.5 h-4 w-4 accent-primary">
                            <span>
                                <span class="block text-sm font-medium">Employee</span>
                                <span class="block text-xs text-ink-muted">Signs in through the bank with their NIP.</span>
                            </span>
                        </label>
                        @foreach ($accountTypes as $type)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line px-3.5 py-3 has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                                <input type="radio" wire:model.live="account_type" value="{{ $type->value }}" class="mt-0.5 h-4 w-4 accent-primary">
                                <span>
                                    <span class="block text-sm font-medium">{{ $type->label() }}</span>
                                    <span class="block text-xs text-ink-muted">{{ $type->hint() }} Username and password below.</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('account_type') <p class="field-error">{{ $message }}</p> @enderror
                    @if ($user?->password_set_at && $account_type === '')
                        <p class="text-xs text-ink-muted">Saving as an employee removes their password and signs them out.</p>
                    @endif
                    @if ($account_type !== '')
                    @unless ($passwordFormShown)
                        <p class="flex gap-2 rounded-xl bg-warning-soft px-4 py-3 text-xs text-ink">
                            <x-icon name="alert" class="h-4 w-4 shrink-0" />
                            The app shows no username and password form on this server yet. Set MOBILE_PASSWORD_LOGIN=true or the bank's auth-service at deploy.
                        </p>
                    @endunless
                    @if ($user?->password_set_at)
                        <div class="flex flex-wrap items-center gap-3 rounded-xl bg-canvas px-4 py-3 text-sm">
                            <x-icon name="lock" class="h-4 w-4 text-primary" />
                            <span>Signs in as <span class="font-semibold">{{ $signInName }}</span> with a password set {{ $user->password_set_at->format('M j, Y') }}</span>
                            <button type="button" wire:click="removePassword" wire:confirm="Remove the password? {{ $user->name }} is signed out and can't sign in with it any more."
                                    class="btn-ghost ml-auto text-danger"><x-icon name="trash" class="h-4 w-4" /> Remove password</button>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="login_username" class="field-label">Username</label>
                            @if ($picksUsername)
                                <div class="relative">
                                    <x-icon name="user" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                                    <input id="login_username" type="text" wire:model.blur="login_username" class="field pl-9" placeholder="e.g. {{ $account_type === 'outsource' ? 'budi.santoso' : 'direktur.utama' }}" autocomplete="off" autocapitalize="none">
                                </div>
                                <p class="field-hint">Lowercase letters, digits, dots and dashes, not someone's NIP. It can't be changed once the password is set.</p>
                                @error('login_username') <p class="field-error">{{ $message }}</p> @enderror
                            @else
                                <div class="flex items-center gap-2 rounded-xl border border-dashed border-line bg-canvas px-3.5 py-2.5 text-sm">
                                    <x-icon name="user" class="h-4 w-4 text-ink-faint" />
                                    <span class="font-semibold">{{ $signInName }}</span>
                                    <span class="ml-auto text-xs text-ink-muted">{{ $user?->signsInWithUsername() ? 'Set when the login was made' : 'Their email' }}</span>
                                </div>
                            @endif
                        </div>
                        <div>
                            <label for="password" class="field-label">{{ $user?->password_set_at ? 'New password' : 'Password' }}</label>
                            <input id="password" type="password" wire:model="password" class="field" autocomplete="new-password">
                            <p class="field-hint">At least 8 characters.{{ $user?->password_set_at ? ' Leave empty to keep the one they have.' : '' }}</p>
                            @error('password') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="field-label">Repeat password</label>
                            <input id="password_confirmation" type="password" wire:model="password_confirmation" class="field" autocomplete="new-password">
                        </div>
                    </div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Employment</h2>
                    <p class="text-xs text-ink-muted">Shared with every service through the sign-in token.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <label for="nip" class="field-label">NIP</label>
                        <div class="relative">
                            <x-icon name="id-card" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <input id="nip" type="text" wire:model="nip" class="field pl-9">
                        </div>
                        @error('nip') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="marketing_name" class="field-label">Marketing name <span class="font-normal text-ink-muted">(sales code)</span></label>
                        <div class="relative">
                            <x-icon name="tag" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <input id="marketing_name" type="text" wire:model="marketing_name" class="field pl-9">
                        </div>
                        @error('marketing_name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="division" class="field-label">Division</label>
                        <div class="relative">
                            <x-icon name="users" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <input id="division" type="text" wire:model="division" list="division-options" class="field pl-9" placeholder="e.g. Sales">
                            <datalist id="division-options">
                                @foreach ($divisions as $d)
                                    <option value="{{ $d }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <p class="field-hint">Matched exactly by dashboard filters (letter case matters).</p>
                        @error('division') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="job_title" class="field-label">Job title <span class="font-normal text-ink-muted">(position)</span></label>
                        <div class="relative">
                            <x-icon name="briefcase" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <input id="job_title" type="text" wire:model="job_title" class="field pl-9" placeholder="e.g. PBRM">
                        </div>
                        @error('job_title') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="branch_id" class="field-label">Branch</label>
                        <div class="relative">
                            <x-icon name="map-pin" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <select id="branch_id" wire:model.live="branch_id" class="field pl-9">
                                <option value="">No branch</option>
                                @foreach ($branches as $b)
                                    <option value="{{ $b->id }}">{{ $b->code }} · {{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('branch_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <span class="field-label">Area</span>
                        <div class="flex items-center gap-2 rounded-xl border border-dashed border-line bg-canvas px-3.5 py-2.5 text-sm">
                            <x-icon name="map-pin" class="h-4 w-4 text-ink-faint" />
                            @if ($area)
                                <span class="font-semibold">{{ $area }}</span>
                            @else
                                <span class="text-ink-muted">{{ $branch_id ? 'This branch has no area yet' : 'Pick a branch' }}</span>
                            @endif
                            <span class="ml-auto text-xs text-ink-muted">Follows the branch</span>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="religion_id" class="field-label">Religion</label>
                        <div class="relative">
                            <x-icon name="tag" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                            <select id="religion_id" wire:model="religion_id" class="field pl-9">
                                <option value="">Not set (the app will ask)</option>
                                @foreach ($religions as $r)
                                    <option value="{{ $r->id }}">{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('religion_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            @if ($positions->isNotEmpty())
                <section class="card">
                    <div class="border-b border-line px-5 py-3.5">
                        <h2 class="font-semibold">Position history</h2>
                        <p class="text-xs text-ink-muted">Every job title, division and branch they have held, from the HR employee file or changed here.</p>
                    </div>
                    <ol class="divide-y divide-line">
                        @foreach ($positions as $p)
                            <li wire:key="position-{{ $p->id }}" class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold">{{ $p->job_title ?? 'No job title' }}</p>
                                    <p class="text-xs text-ink-muted">{{ collect([$p->division, $p->branch?->name])->filter()->join(' · ') ?: 'No division or branch' }}</p>
                                    <p class="mt-0.5 text-xs text-ink-faint">
                                        @if ($p->employeeImport)
                                            From {{ $p->employeeImport->file_name }}
                                        @elseif ($p->changer)
                                            Changed by {{ $p->changer->name }}
                                        @endif
                                    </p>
                                </div>
                                <p class="shrink-0 text-xs text-ink-muted sm:text-right">
                                    {{ $p->started_at->translatedFormat('j M Y') }} –
                                    @if ($p->ended_at)
                                        {{ $p->ended_at->translatedFormat('j M Y') }}
                                    @else
                                        <span class="font-medium text-primary">now</span>
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Access</h2>
                    <p class="text-xs text-ink-muted">The role decides what the user can do in MIZAN.</p>
                </div>
                <div class="grid grid-cols-1 gap-3 p-5 {{ count($roles) === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                    @foreach ($roles as $r)
                        <label wire:key="role-{{ $r->value }}"
                               class="relative flex cursor-pointer flex-col rounded-xl border p-4 transition
                                      {{ $role === $r->value ? 'border-primary bg-primary-soft ring-2 ring-primary-light' : 'border-line hover:border-primary-light' }}">
                            <input type="radio" wire:model.live="role" value="{{ $r->value }}" class="sr-only">
                            <span class="flex items-center justify-between">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $role === $r->value ? 'bg-primary text-white' : 'bg-canvas text-ink-muted' }}">
                                    <x-icon :name="$roleInfo[$r->value][1]" class="h-5 w-5" />
                                </span>
                                @if ($role === $r->value)
                                    <x-icon name="check-circle" class="h-5 w-5 text-primary" />
                                @endif
                            </span>
                            <span class="mt-3 text-sm font-semibold">{{ $r->label() }}</span>
                            <span class="mt-1 text-xs leading-relaxed text-ink-muted">{{ $roleInfo[$r->value][0] }}</span>
                        </label>
                    @endforeach
                </div>
                @error('role') <p class="field-error px-6 pb-4">{{ $message }}</p> @enderror
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Groups</h2>
                    <p class="text-xs text-ink-muted">What they may do in the admin. Groups that show the RM Workstation also need the branches they cover.</p>
                </div>
                <div class="space-y-3 p-5">
                    @if ($role === 'admin_user')
                        <p class="rounded-xl bg-canvas px-4 py-3 text-xs text-ink-muted">Admin users only see Users and Groups; groups add nothing for them.</p>
                    @elseif ($role !== 'user')
                        <p class="rounded-xl bg-canvas px-4 py-3 text-xs text-ink-muted">{{ $role === 'super_admin' ? 'Super admins' : 'Admins' }} may already do everything for every branch; groups add nothing for them.</p>
                    @endif
                    @forelse ($assignments as $i => $a)
                        @php
                            $g = $groups[$a['group_id']] ?? null;
                            $locked = $g && ! $givable->has($g->id);
                        @endphp
                        <div wire:key="assign-{{ $a['group_id'] }}" class="rounded-xl border border-line p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-semibold">{{ $g?->name ?? 'Removed group' }}</p>
                                    @if ($locked)
                                        <p class="text-xs text-ink-muted">Only someone with all of this group's permissions can change it.</p>
                                    @endif
                                </div>
                                @unless ($locked || $editingSelf)
                                    <button type="button" wire:click="removeAssignment({{ $i }})" class="rounded-lg p-1.5 text-ink-muted hover:bg-danger-soft hover:text-danger" title="Remove"><x-icon name="x" class="h-4 w-4" /></button>
                                @endunless
                            </div>
                            @error("assignments.$i.group_id") <p class="field-error">{{ $message }}</p> @enderror
                            @if ($g && ($needsScope[$g->id] ?? false))
                                <div class="mt-3 space-y-3">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                        <label for="scope-{{ $i }}" class="text-xs font-medium text-ink-muted sm:w-24">Covers</label>
                                        <select id="scope-{{ $i }}" wire:model.live="assignments.{{ $i }}.scope_type" class="field sm:flex-1" @disabled($locked || $editingSelf)>
                                            <option value="">Pick...</option>
                                            @foreach ($scopeTypes as $t)
                                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if (($a['scope_type'] ?? null) === 'branches')
                                        <select multiple size="6" wire:model.live="assignments.{{ $i }}.branch_ids" class="field" @disabled($locked || $editingSelf) aria-label="Branches">
                                            @foreach ($branches as $b)
                                                <option value="{{ $b->id }}">{{ $b->code }} · {{ $b->name }}{{ $b->area ? ' · '.$b->area->name : '' }}</option>
                                            @endforeach
                                        </select>
                                        <p class="field-hint">Hold Ctrl (Cmd on Mac) to pick more than one.</p>
                                    @elseif (($a['scope_type'] ?? null) === 'areas')
                                        <div class="flex flex-wrap gap-2">
                                            @foreach ($areas as $ar)
                                                <label class="flex cursor-pointer items-center gap-2 rounded-full border border-line px-3 py-1.5 text-sm has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                                                    <input type="checkbox" wire:model.live="assignments.{{ $i }}.area_ids" value="{{ $ar->id }}" class="h-4 w-4 accent-primary" @disabled($locked || $editingSelf)>
                                                    {{ $ar->name }}
                                                </label>
                                            @endforeach
                                        </div>
                                    @elseif ($a['scope_type'] ?? null)
                                        <p class="text-xs text-ink-muted">{{ \App\Access\ScopeType::from($a['scope_type'])->hint() }}</p>
                                    @endif
                                    @error("assignments.$i.scope_type") <p class="field-error">{{ $message }}</p> @enderror
                                    @if ($a['scope_type'] ?? null)
                                        <p class="text-xs font-medium text-primary-deep">Covers {{ number_format($covered[$i] ?? 0) }} active people</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-ink-muted">No groups yet.</p>
                    @endforelse
                    @error('assignments') <p class="field-error">{{ $message }}</p> @enderror

                    @if ($editingSelf)
                        <p class="text-xs text-ink-muted">You can't change your own groups.</p>
                    @elseif ($givable->isNotEmpty())
                        <div class="flex gap-2">
                            <select wire:model="addGroup" class="field flex-1" aria-label="Group to add">
                                <option value="">Add a group...</option>
                                @foreach ($givable as $g)
                                    @unless (collect($assignments)->contains('group_id', (string) $g->id))
                                        <option value="{{ $g->id }}">{{ $g->name }}</option>
                                    @endunless
                                @endforeach
                            </select>
                            <button type="button" wire:click="addAssignment" class="btn-ghost"><x-icon name="plus" class="h-4 w-4" /> Add</button>
                        </div>
                    @endif
                </div>
            </section>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" wire:navigate class="btn-ghost">Cancel</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="save,photo" class="btn-primary min-w-36">
                    <span wire:loading.remove wire:target="save">{{ $user ? 'Save changes' : 'Register user' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>
        </div>
    </form>
</div>
