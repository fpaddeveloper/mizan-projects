<div>
    <x-page-header :title="$groupId ? 'Edit Group' : 'New Group'" description="Tick what members of this group may do in the admin. Highlighted permissions also need the branches they cover, set per person.">
        <x-slot:actions>
            <a href="{{ route('groups.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Back</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="card">
                <div class="grid grid-cols-1 gap-4 p-5">
                    <div>
                        <label for="name" class="field-label">Name <span class="text-danger">*</span></label>
                        <input id="name" type="text" wire:model="name" maxlength="100" class="field" placeholder="e.g. RM Workstation Viewer">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="description" class="field-label">Description</label>
                        <input id="description" type="text" wire:model="description" maxlength="300" class="field" placeholder="e.g. Branch managers who follow their RMs' numbers">
                        @error('description') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Permissions</h2>
                </div>
                <div class="divide-y divide-line">
                    @foreach ($features as $feature => $perms)
                        <div class="px-5 py-4">
                            <p class="mb-2 text-xs font-semibold tracking-wide text-ink-muted">{{ $feature }}</p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($perms as $p)
                                    @php $allowed = $mine->mayGrant($p); @endphp
                                    <label wire:key="perm-{{ $p->value }}"
                                           class="flex items-start gap-3 rounded-xl border px-3 py-2.5 {{ $allowed ? 'cursor-pointer' : 'cursor-not-allowed opacity-60' }} {{ $p->scoped() ? 'border-primary-light' : 'border-line' }} has-[:checked]:border-primary has-[:checked]:bg-primary-soft">
                                        <input type="checkbox" wire:model.live="permissions" value="{{ $p->value }}" class="mt-0.5 h-4 w-4 accent-primary" @disabled(! $allowed)>
                                        <span class="min-w-0 text-sm">
                                            {{ $p->label() }}
                                            @if ($p->scoped())
                                                <span class="block text-xs text-primary-deep">Within the branches set per person</span>
                                            @endif
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @error('permissions') <p class="field-error px-5 pb-4">{{ $message }}</p> @enderror
                @error('permissions.*') <p class="field-error px-5 pb-4">{{ $message }}</p> @enderror
            </section>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('groups.index') }}" wire:navigate class="btn-ghost">Cancel</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="btn-primary min-w-36">Save group</button>
            </div>
        </div>

        <div class="lg:col-span-1">
            <section class="card lg:sticky lg:top-6">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Members <span class="text-sm font-normal text-ink-muted">{{ $members->count() }}</span></h2>
                    <p class="text-xs text-ink-muted">Give this group to someone on their user page.</p>
                </div>
                @if ($unscopedMembers)
                    <p class="mx-5 mt-4 rounded-xl bg-warning-soft px-3 py-2 text-xs text-warning">{{ $unscopedMembers }} members have no branches set yet, so the highlighted permissions cover nobody for them until you set them on their user page.</p>
                @endif
                <div class="max-h-[32rem] divide-y divide-line overflow-y-auto">
                    @forelse ($members as $m)
                        <a href="{{ route('users.edit', $m->user) }}" wire:navigate class="block px-5 py-3 hover:bg-canvas">
                            <p class="text-sm font-medium">{{ $m->user->name }}</p>
                            <p class="text-xs text-ink-muted">{{ $m->user->job_title ?? '-' }}{{ $m->user->branch ? ' · '.$m->user->branch->name : '' }}</p>
                            @if ($scoped)
                                <p class="mt-0.5 text-xs text-primary-deep">{{ $m->scopeLabel() ?: 'No branches set' }}</p>
                            @endif
                        </a>
                    @empty
                        <p class="px-5 py-4 text-sm text-ink-muted">Nobody yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </form>
</div>
