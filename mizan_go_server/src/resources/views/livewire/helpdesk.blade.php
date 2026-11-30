<div>
    <x-page-header title="Helpdesk" description="One person answers every chat in the app and receives every dashboard report, next to each dashboard's maintainers. Employees never see who it is, only the name below.">
        <x-slot:actions>
            <a href="{{ route('help.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Help Center</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <form wire:submit="saveName" class="card space-y-4 p-5">
            <div>
                <h2 class="font-semibold">Name in the app</h2>
                <p class="text-xs text-ink-muted">Shown on every reply and chat instead of the person's name.</p>
            </div>
            <div>
                <label for="hname" class="field-label">Name <span class="text-danger">*</span></label>
                <input id="hname" wire:model="name" maxlength="100" class="field" placeholder="Human Agent">
                @error('name') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end">
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="saveName">Save</button>
            </div>
        </form>

        <div class="card">
            <div class="border-b border-line px-5 py-4">
                <h2 class="font-semibold">Person</h2>
                <p class="text-xs text-ink-muted">{{ $open }} open chats{{ $waiting ? " · {$waiting} waiting for someone" : '' }} · {{ $reports }} open reports</p>
            </div>

            @if ($person)
                <div class="flex items-center gap-3 px-5 py-3">
                    <x-avatar :user="$person" size="h-9 w-9" text="text-xs" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $person->pickerLabel() }}</p>
                        <p class="truncate text-xs text-ink-muted">{{ $person->division ?: $person->email }}</p>
                    </div>
                    <button wire:click="clear" wire:confirm="Remove {{ $person->name }} as the helpdesk? New chats will wait until you pick someone." title="Remove" class="icon-btn-danger">
                        <x-icon name="trash" class="h-4 w-4" />
                    </button>
                </div>
            @else
                <p class="px-5 py-3 text-sm text-warning">Nobody yet. Chats wait and reports only reach the maintainers.</p>
            @endif

            <div class="border-t border-line p-5">
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                    <input type="search" wire:model.live.debounce.300ms="userSearch" placeholder="{{ $person ? 'Change to: search name, email, or NIP' : 'Search name, email, or NIP' }}" class="field pl-9">
                </div>
                @if ($results->isNotEmpty())
                    <ul class="mt-2 divide-y divide-line rounded-lg border border-line">
                        @foreach ($results as $user)
                            <li wire:key="result-{{ $user->id }}" class="flex items-center gap-3 px-4 py-2.5">
                                <x-avatar :user="$user" size="h-8 w-8" text="text-xs" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium">{{ $user->pickerLabel() }}</p>
                                    <p class="truncate text-xs text-ink-muted">{{ $user->division ?: $user->email }}</p>
                                </div>
                                <button wire:click="pick({{ $user->id }})" @if ($person) wire:confirm="Make {{ $user->name }} the helpdesk? The {{ $open }} open chats move to them." @endif class="btn-secondary">Choose</button>
                            </li>
                        @endforeach
                    </ul>
                @elseif (mb_strlen(trim($userSearch)) >= 2)
                    <p class="mt-2 text-sm text-ink-faint">No active user matches.</p>
                @endif
            </div>
        </div>
    </div>
</div>
