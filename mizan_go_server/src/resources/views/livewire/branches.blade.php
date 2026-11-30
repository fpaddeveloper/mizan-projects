<div>
    <x-page-header title="Branches" description="Branch master data. The branch code is shared with every service.">
        <x-slot:actions>
            <a href="{{ route('branches.import') }}" wire:navigate class="btn-ghost"><x-icon name="list-check" class="h-4 w-4" /> Import branches</a>
            <button wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Branch</button>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="toolbar">
            <div class="relative flex-1 sm:max-w-xs">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search code or name" class="field pl-9">
            </div>
            <select wire:model.live="area" class="field sm:w-48" aria-label="Area">
                <option value="">All areas</option>
                @foreach ($areas as $a)
                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                @endforeach
            </select>
            <div wire:loading.delay class="ml-auto text-xs font-medium text-ink-muted">Loading...</div>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Code</th>
                        <th class="table-head">Branch</th>
                        <th class="table-head">Area</th>
                        <th class="table-head text-right">Users</th>
                        <th class="table-head">Status</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($branches as $branch)
                        <tr wire:key="branch-{{ $branch->id }}" class="table-row">
                            <td class="table-cell w-px whitespace-nowrap"><span class="code-tag">{{ $branch->code }}</span></td>
                            <td class="table-cell font-semibold">{{ $branch->name }}</td>
                            <td class="table-cell text-ink-muted">{{ $branch->area?->name ?? '-' }}</td>
                            <td class="table-cell text-right">
                                <a href="{{ route('users.index', ['branch' => $branch->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-deep">{{ number_format($branch->users_count, 0, ',', '.') }}</a>
                            </td>
                            <td class="table-cell"><x-status-badge :status="$branch->is_active ? 'Active' : 'Inactive'" /></td>
                            <td class="table-cell w-px text-right">
                                <button wire:click="edit({{ $branch->id }})" title="Edit {{ $branch->name }}" class="icon-btn">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state icon="building" :title="$search || $area ? 'No branches match' : 'No branches yet'" :description="$search || $area ? 'Try another keyword or area.' : 'Add a branch so it can be selected when registering users.'">
                                    <button wire:click="create" class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> Add Branch</button>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $branches->links() }}
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data @keydown.escape.window="$wire.cancel()">
            <div class="absolute inset-0 bg-ink/50" wire:click="cancel"></div>
            <form wire:submit="save" class="relative w-full max-w-lg rounded-card bg-surface shadow-pop">
                <div class="flex items-start justify-between border-b border-line px-5 py-4">
                    <div>
                        <h2 class="font-semibold">{{ $editingId ? 'Edit branch' : 'Add branch' }}</h2>
                        <p class="text-xs text-ink-muted">{{ $editingId ? 'Changing the code or area also updates its users in Keycloak.' : 'The code is used as the branch attribute in sign-in tokens.' }}</p>
                    </div>
                    <button type="button" wire:click="cancel" class="rounded-lg p-1.5 text-ink-faint hover:bg-canvas hover:text-ink" aria-label="Close">
                        <x-icon name="x" />
                    </button>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
                    <div>
                        <label for="code" class="field-label">Code <span class="text-danger">*</span></label>
                        <input id="code" wire:model="code" class="field uppercase" placeholder="JKT01" autofocus>
                        @error('code') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="bname" class="field-label">Name <span class="text-danger">*</span></label>
                        <input id="bname" wire:model="name" class="field" placeholder="Jakarta Branch">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-3">
                        <label for="area_id" class="field-label">Area <span class="text-danger">*</span></label>
                        <select id="area_id" wire:model="area_id" class="field">
                            <option value="">Choose an area</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }}{{ $area->is_active ? '' : ' (inactive)' }}</option>
                            @endforeach
                        </select>
                        <p class="field-hint">Users of this branch get this area automatically. <a href="{{ route('areas.index') }}" wire:navigate class="font-semibold text-primary">Manage areas</a></p>
                        @error('area_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex cursor-pointer items-center justify-between rounded-lg border border-line px-3.5 py-2.5 sm:col-span-3">
                        <span>
                            <span class="block text-sm font-medium">Active branch</span>
                            <span class="block text-xs text-ink-muted">Inactive branches cannot be assigned to new users.</span>
                        </span>
                        <input type="checkbox" wire:model="is_active" class="peer sr-only">
                        <span class="relative h-6 w-11 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-primary peer-checked:after:translate-x-5"></span>
                    </label>
                </div>
                <div class="flex justify-end gap-3 border-t border-line px-5 py-3">
                    <button type="button" wire:click="cancel" class="btn-ghost">Cancel</button>
                    <button class="btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
                </div>
            </form>
        </div>
    @endif
</div>
