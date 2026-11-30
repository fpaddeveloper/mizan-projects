<div>
    <x-page-header title="Areas" description="Users get the area of their branch automatically. Open a branch count to see that area's branches.">
        <x-slot:actions>
            <a href="{{ route('branches.index') }}" wire:navigate class="btn-ghost"><x-icon name="building" class="h-4 w-4" /> Branches</a>
            <button wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Area</button>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Area</th>
                        <th class="table-head text-right">Branches</th>
                        <th class="table-head text-right">Users</th>
                        <th class="table-head">Status</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($areas as $area)
                        <tr wire:key="area-{{ $area->id }}" class="table-row">
                            <td class="table-cell font-semibold">{{ $area->name }}</td>
                            <td class="table-cell text-right">
                                <a href="{{ route('branches.index', ['area' => $area->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-deep">{{ number_format($area->branches_count, 0, ',', '.') }}</a>
                            </td>
                            <td class="table-cell text-right text-ink-muted">{{ number_format($area->users_count, 0, ',', '.') }}</td>
                            <td class="table-cell"><x-status-badge :status="$area->is_active ? 'Active' : 'Inactive'" /></td>
                            <td class="table-cell w-px text-right">
                                <button wire:click="edit({{ $area->id }})" title="Edit {{ $area->name }}" class="icon-btn">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="map-pin" title="No areas yet" description="Add an area, then assign branches to it.">
                                    <button wire:click="create" class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> Add Area</button>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showForm)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data @keydown.escape.window="$wire.cancel()">
            <div class="absolute inset-0 bg-ink/50" wire:click="cancel"></div>
            <form wire:submit="save" class="relative w-full max-w-md rounded-card bg-surface shadow-pop">
                <div class="flex items-start justify-between border-b border-line px-5 py-4">
                    <div>
                        <h2 class="font-semibold">{{ $editingId ? 'Edit area' : 'Add area' }}</h2>
                        <p class="text-xs text-ink-muted">{{ $editingId ? 'Renaming also updates every user in this area.' : 'The name is copied exactly to users (letter case matters).' }}</p>
                    </div>
                    <button type="button" wire:click="cancel" class="rounded-lg p-1.5 text-ink-faint hover:bg-canvas hover:text-ink" aria-label="Close"><x-icon name="x" /></button>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="aname" class="field-label">Name <span class="text-danger">*</span></label>
                        <input id="aname" wire:model="name" class="field" placeholder="AREA 1" autofocus>
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex cursor-pointer items-center justify-between rounded-lg border border-line px-3.5 py-2.5">
                        <span class="text-sm font-medium">Active area</span>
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
