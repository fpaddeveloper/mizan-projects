{{-- Picks one dashboard, in the same list everywhere: grouped by category in the app's order, searchable.
     model: the Livewire property; live: send each pick right away; numeric: the property is ?int, not a string;
     placeholder: the "nothing picked" choice (null = a dashboard must be picked). --}}
@props(['dashboards', 'model', 'live' => false, 'numeric' => false, 'placeholder' => 'All dashboards', 'label' => 'Dashboard', 'id' => null])
@php
    $groups = (new \App\Dashboard\CategoryGroups)->of($dashboards)->values()->map(fn ($g) => [
        'name' => $g['name'] ?: 'Uncategorized',
        'color' => $g['color'] ?? '#8a94a8',
        'items' => $g['items']->map(fn ($d) => [
            'id' => (string) $d->id,
            'title' => $d->title,
            'off' => array_key_exists('active', $d->getAttributes()) && ! $d->active,
        ])->values(),
    ]);
    $id ??= 'dp-'.str_replace('.', '-', $model);
@endphp
<div x-data="dashboardPicker({ value: $wire.entangle(@js($model)){{ $live ? '.live' : '' }}, groups: @js($groups), placeholder: @js($placeholder), numeric: @js($numeric) })"
     @keydown.escape.stop="close()" @click.outside="close(false)" {{ $attributes->class('relative') }}>
    <button type="button" id="{{ $id }}" x-ref="button" @click="toggle()" @keydown.arrow-down.prevent="show()"
            :aria-expanded="open" aria-haspopup="listbox" aria-label="{{ $label }}"
            class="field flex items-center gap-2.5 text-left" :class="open && 'border-primary bg-surface ring-4 ring-primary-soft'">
        <template x-if="picked">
            <span class="flex min-w-0 flex-1 items-center gap-2.5">
                <span class="h-2.5 w-2.5 shrink-0 rounded-full" :style="`background: ${picked.color}`"></span>
                <span class="truncate font-medium" x-text="picked.title"></span>
                <span class="hidden shrink-0 truncate text-xs text-ink-faint sm:inline" x-text="picked.group"></span>
            </span>
        </template>
        <template x-if="!picked">
            <span class="flex min-w-0 flex-1 items-center gap-2.5 text-ink-muted">
                <x-icon name="chart" class="h-4 w-4 shrink-0 text-ink-faint" />
                <span class="truncate" x-text="placeholder ?? 'Choose a dashboard'"></span>
            </span>
        </template>
        <x-icon name="chevron-down" class="h-4 w-4 shrink-0 text-ink-faint transition-transform duration-200" x-bind:class="open && 'rotate-180'" />
    </button>

    <div x-show="open" x-cloak x-transition.origin.top.duration.150ms
         class="absolute left-0 right-0 z-30 mt-2 min-w-72 overflow-hidden rounded-2xl border border-line bg-surface shadow-pop">
        <div class="border-b border-line p-2">
            <div class="relative">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                <input type="search" x-ref="search" x-model="query" placeholder="Find a dashboard or category" aria-label="Find a dashboard"
                       @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="enter()" @keydown.tab="close(false)"
                       class="field py-1.5 pl-9">
            </div>
        </div>
        <ul x-ref="list" role="listbox" aria-labelledby="{{ $id }}" class="max-h-80 overflow-y-auto py-1.5">
            <template x-if="placeholder !== null && query === ''">
                <li role="option" data-id="" :aria-selected="isPicked('')" @click="choose('')" @mouseenter="cursor = ''"
                    :class="cursor === '' && 'bg-primary-soft'"
                    class="mx-1.5 flex cursor-pointer items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-ink-muted">
                    <x-icon name="list-check" class="h-4 w-4 text-ink-faint" />
                    <span class="flex-1" x-text="placeholder"></span>
                    <x-icon name="check-circle" class="h-4 w-4 text-primary" x-show="isPicked('')" />
                </li>
            </template>
            <template x-for="g in shown" :key="g.name">
                <li role="presentation" class="pt-1.5">
                    <p class="flex items-center gap-2 px-4.5 pb-1 pt-1.5 text-xs font-semibold text-ink-muted">
                        <span class="h-2 w-2 rounded-full" :style="`background: ${g.color}`"></span>
                        <span x-text="g.name"></span>
                        <span class="font-normal text-ink-faint" x-text="g.items.length"></span>
                    </p>
                    <ul role="group" :aria-label="g.name">
                        <template x-for="d in g.items" :key="d.id">
                            <li role="option" :data-id="d.id" :aria-selected="isPicked(d.id)" @click="choose(d.id)" @mouseenter="cursor = d.id"
                                :class="cursor === d.id && 'bg-primary-soft'"
                                class="mx-1.5 flex cursor-pointer items-center gap-2.5 rounded-xl py-2 pl-7 pr-3 text-sm">
                                <span class="min-w-0 flex-1 truncate" :class="isPicked(d.id) ? 'font-semibold text-primary-deep' : 'text-ink'" x-text="d.title"></span>
                                <span x-show="d.off" class="shrink-0 text-xs text-ink-faint">Off</span>
                                <x-icon name="check-circle" class="h-4 w-4 shrink-0 text-primary" x-show="isPicked(d.id)" />
                            </li>
                        </template>
                    </ul>
                </li>
            </template>
            <li x-show="shown.length === 0" class="px-4 py-6 text-center text-sm text-ink-faint">No dashboard matches.</li>
        </ul>
    </div>
</div>
