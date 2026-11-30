<div>
    <x-page-header title="Religions" description="People pick their religion in the app, which keeps asking until they do. Adzan rings the call to prayer at prayer times for that religion. Turn religions off instead of deleting them.">
        <x-slot:actions>
            <button wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Add Religion</button>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="flex items-center gap-2 border-b border-line px-5 py-3 text-sm text-ink-muted">
            <x-icon name="users" class="h-4 w-4" />
            <span><span class="font-semibold text-ink">{{ number_format($unset) }}</span> {{ $unset === 1 ? 'user has' : 'users have' }} not picked a religion yet</span>
        </div>
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Order</th>
                        <th class="table-head">Religion</th>
                        <th class="table-head">Adzan</th>
                        <th class="table-head">Users</th>
                        <th class="table-head">Status</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($religions as $religion)
                        <tr wire:key="religion-{{ $religion->id }}" class="table-row">
                            <td class="table-cell text-xs text-ink-muted">{{ $religion->sort_order }}</td>
                            <td class="table-cell font-semibold">{{ $religion->name }}</td>
                            <td class="table-cell">
                                @if ($religion->plays_adzan)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-mint px-2 py-1 text-xs font-semibold text-teal"><x-icon name="bell" class="h-3.5 w-3.5" /> On</span>
                                @else
                                    <span class="text-sm text-ink-faint">Off</span>
                                @endif
                            </td>
                            <td class="table-cell">{{ number_format($religion->users_count) }}</td>
                            <td class="table-cell"><x-status-badge :status="$religion->is_active ? 'Active' : 'Inactive'" /></td>
                            <td class="table-cell text-right">
                                <button wire:click="edit({{ $religion->id }})" title="Edit" class="icon-btn">
                                    <x-icon name="pencil" class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty-state icon="tag" title="No religions yet" description="Add the religions people can pick in the app.">
                                    <button wire:click="create" class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> Add Religion</button>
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
                        <h2 class="font-semibold">{{ $editingId ? 'Edit religion' : 'Add religion' }}</h2>
                        <p class="text-xs text-ink-muted">Shown in the app in this order.</p>
                    </div>
                    <button type="button" wire:click="cancel" class="rounded-lg p-1.5 text-ink-faint hover:bg-canvas hover:text-ink" aria-label="Close"><x-icon name="x" /></button>
                </div>
                <div class="space-y-4 p-5">
                    <div class="grid grid-cols-[1fr_6rem] gap-4">
                        <div>
                            <label for="rname" class="field-label">Name <span class="text-danger">*</span></label>
                            <input id="rname" wire:model="name" class="field" placeholder="Islam" autofocus>
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="rorder" class="field-label">Order</label>
                            <input id="rorder" type="number" min="0" max="999" wire:model="sort_order" class="field">
                            @error('sort_order') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <label class="flex cursor-pointer items-center justify-between gap-4 rounded-lg border border-line px-4 py-3">
                        <span>
                            <span class="block text-sm font-medium">Adzan</span>
                            <span class="block text-xs text-ink-muted">Ring the call to prayer at prayer times</span>
                        </span>
                        <input type="checkbox" wire:model="plays_adzan" class="peer sr-only">
                        <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-primary peer-checked:after:translate-x-5"></span>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between rounded-lg border border-line px-3.5 py-2.5">
                        <span class="text-sm font-medium">Active religion</span>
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
