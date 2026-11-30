@php
    // Needs the PicksAudience trait on the component and its audienceOptions() in the view data
    $groups = [
        ['divisions', 'Division', $divisionOptions->mapWithKeys(fn ($v) => [$v => $v])],
        ['areas', 'Area', $areaOptions->mapWithKeys(fn ($v) => [$v => $v])],
        ['branches', 'Branch', $branchOptions->mapWithKeys(fn ($b) => [$b->id => $b->code.' · '.$b->name])],
        ['jobTitles', 'Job title', $jobTitleOptions->mapWithKeys(fn ($v) => [$v => $v])],
        ['roles', 'Role', collect($roleOptions)->mapWithKeys(fn ($r) => [$r->value => $r->label()])],
    ];
@endphp
<label class="flex cursor-pointer items-center justify-between rounded-lg border border-line px-3.5 py-2.5">
    <span>
        <span class="block text-sm font-medium">Everyone</span>
        <span class="block text-xs text-ink-muted">{{ $everyoneHint ?? 'All active employees.' }}</span>
    </span>
    <input type="checkbox" wire:model.live="everyone" class="peer sr-only">
    <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-primary peer-checked:after:translate-x-5"></span>
</label>

@unless ($everyone)
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        @foreach ($groups as [$model, $label, $options])
            <div wire:key="group-{{ $model }}" x-data="{ q: '' }">
                <p class="field-label">{{ $label }}
                    @if (count($this->{$model}) > 0)
                        <span class="ml-1 rounded-full bg-primary-soft px-2 py-0.5 text-xs text-primary">{{ count($this->{$model}) }}</span>
                    @endif
                </p>
                <div class="rounded-lg border border-line">
                    @if (count($options) > 8)
                        <div class="relative border-b border-line">
                            <x-icon name="search" class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-ink-faint" />
                            <input type="search" x-model="q" placeholder="Filter {{ strtolower($label) }}" aria-label="Filter {{ strtolower($label) }}" class="w-full rounded-t-lg bg-transparent py-1.5 pl-8 pr-2 text-sm placeholder:text-ink-faint focus:outline-none">
                        </div>
                    @endif
                <div class="max-h-44 space-y-0.5 overflow-y-auto p-1.5">
                    @forelse ($options as $value => $text)
                        <label x-show="!q || @js(mb_strtolower($text)).includes(q.toLowerCase())" class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1 text-sm hover:bg-canvas">
                            <input type="checkbox" wire:model.live="{{ $model }}" value="{{ $value }}" class="h-4 w-4 rounded border-line text-primary">
                            <span class="truncate">{{ $text }}</span>
                        </label>
                    @empty
                        <p class="px-2 py-1.5 text-sm text-ink-faint">None yet.</p>
                    @endforelse
                </div>
                </div>
            </div>
        @endforeach
    </div>

    <div>
        <p class="field-label">Specific people</p>
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
            <input type="search" wire:model.live.debounce.300ms="userSearch" placeholder="Search name, email, NIP, or sales code" class="field pl-9">
        </div>
        @if ($results->isNotEmpty())
            <ul class="mt-2 divide-y divide-line rounded-lg border border-line">
                @foreach ($results as $user)
                    <li wire:key="r-{{ $user->id }}" class="flex items-center gap-3 px-3 py-2">
                        <x-avatar :user="$user" size="h-8 w-8" text="text-xs" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $user->pickerLabel() }}</p>
                            <p class="truncate text-xs text-ink-muted">{{ $user->division ?: $user->email }}</p>
                        </div>
                        <button type="button" wire:click="addUser({{ $user->id }})" class="btn-secondary"><x-icon name="plus" class="h-4 w-4" /> Add</button>
                    </li>
                @endforeach
            </ul>
        @elseif (mb_strlen(trim($userSearch)) >= 2)
            <p class="mt-2 text-sm text-ink-faint">No active user matches.</p>
        @endif
        @if ($picked->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($picked as $user)
                    <span wire:key="p-{{ $user->id }}" class="inline-flex items-center gap-1.5 rounded-lg border border-line py-1 pl-2.5 pr-1 text-xs">
                        {{ $user->pickerLabel() }}
                        <button type="button" wire:click="removeUser({{ $user->id }})" class="rounded p-0.5 text-ink-faint hover:bg-danger-soft hover:text-danger" aria-label="Remove {{ $user->name }}"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                    </span>
                @endforeach
            </div>
        @endif
    </div>
@endunless
@error('audience') <p class="field-error">{{ $message }}</p> @enderror
