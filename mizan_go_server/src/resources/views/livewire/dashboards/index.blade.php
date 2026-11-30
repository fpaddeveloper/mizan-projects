<div wire:poll.10s.visible>
    <x-page-header title="Dashboards" description="Looker Studio reports listed as cards in the app's Dashboard tab. Filters are added to the URL per user, from their profile.">
        <x-slot:actions>
            @php $openReports = \App\Models\DashboardReport::whereNull('resolved_at')->count(); @endphp
            <a href="{{ route('dashboards.reports') }}" wire:navigate class="btn-ghost">
                <x-icon name="bell" class="h-4 w-4" /> Reports
                @if ($openReports > 0)
                    <span class="rounded-full bg-danger px-1.5 py-0.5 text-[11px] font-semibold text-white">{{ $openReports }}</span>
                @endif
            </a>
            @php $downDashboards = \App\Models\Dashboard::where('active', true)->where('maintenance_status', \App\Models\Dashboard::DOWN)->count(); @endphp
            <a href="{{ route('dashboards.maintenance') }}" wire:navigate class="btn-ghost">
                <x-icon name="clock" class="h-4 w-4" /> Maintenance
                @if ($downDashboards > 0)
                    <span class="rounded-full bg-warning px-1.5 py-0.5 text-[11px] font-semibold text-white">{{ $downDashboards }}</span>
                @endif
            </a>
            <a href="{{ route('dashboards.categories') }}" wire:navigate class="btn-ghost"><x-icon name="list-check" class="h-4 w-4" /> Categories</a>
            <a href="{{ route('dashboards.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New dashboard</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card mb-5">
        <form wire:submit="importCsv" class="space-y-4 px-5 py-4">
            <div class="flex flex-wrap items-center gap-3">
                <div class="min-w-0 flex-1">
                    <p class="font-semibold">Import from CSV</p>
                    <p class="text-xs text-ink-muted">Add or update many dashboards at once. One row per filter; rows with the same title are one dashboard.</p>
                </div>
                <button type="button" wire:click="downloadExample" class="btn-ghost"><x-icon name="download" class="h-4 w-4" /> Download example</button>
                @if ($dashboards->isNotEmpty())
                    <button type="button" wire:click="downloadAll" class="btn-ghost"><x-icon name="download" class="h-4 w-4" /> Download all</button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <label class="btn-ghost cursor-pointer">
                    <x-icon name="list-check" class="h-4 w-4" />
                    {{ $csvFile ? 'Change file' : 'Choose CSV' }}
                    <input type="file" wire:model="csvFile" accept=".csv,text/csv,text/plain" class="sr-only">
                </label>
                <span wire:loading wire:target="csvFile" class="text-xs text-primary">Uploading...</span>
                @if ($csvFile)
                    <span class="truncate text-xs text-ink-muted">{{ $csvFile->getClientOriginalName() }}</span>
                @endif
                {{-- Separate buttons, so the loading state never keeps the ready button disabled --}}
                @if ($csvFile)
                    <button type="submit" wire:key="import-ready" class="btn-primary ml-auto" wire:loading.attr="disabled" wire:target="importCsv, csvFile">
                        <span wire:loading.remove wire:target="importCsv">Import</span>
                        <span wire:loading wire:target="importCsv">Importing...</span>
                    </button>
                @else
                    <button type="button" wire:key="import-empty" class="btn-primary ml-auto" disabled>Import</button>
                @endif
            </div>
            @error('csvFile') <p class="field-error">{{ $message }}</p> @enderror

            @if ($importProblems)
                <div class="rounded-lg border border-danger bg-danger-soft px-4 py-3 text-sm text-danger-text" role="alert">
                    <p class="font-medium">{{ $importProblems[0] }}</p>
                    @if (count($importProblems) > 1)
                        <ul class="mt-2 list-disc space-y-0.5 pl-5 text-xs">
                            @foreach (array_slice($importProblems, 1) as $problem)
                                <li>{{ $problem }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endif

            <p class="text-xs text-ink-faint">
                Dashboards are matched by title: a new title is added, a known one is updated and its filters replaced.
                Dashboards not in the file stay as they are, and thumbnails are kept.
                yes/no columns: <span class="font-semibold">is_active, hide_if_no_match, show_button</span>.
                Several positions in <span class="font-semibold">button_positions</span> are separated by <span class="font-semibold">|</span>.
            </p>
        </form>
    </div>

    @if ($dashboards->isNotEmpty())
        <div class="card mb-5 p-3">
            <div class="flex flex-col gap-2 lg:flex-row lg:items-center">
                <div class="relative lg:w-72">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                    <input type="search" wire:model.live.debounce.250ms="search" placeholder="Search dashboards" class="field pl-9" aria-label="Search dashboards">
                </div>
                <select wire:model.live="category" class="field lg:w-60" aria-label="Category">
                    <option value="">All categories ({{ $dashboards->count() }})</option>
                    @foreach ($categoryCounts as $name => $count)
                        <option value="{{ $name }}">{{ $name === \App\Livewire\Dashboards\Index::NO_CATEGORY ? 'Uncategorized' : $name }} ({{ $count }})</option>
                    @endforeach
                </select>
                @if ($search !== '' || $category !== '')
                    <p class="text-sm text-ink-muted">{{ $shownCount }} of {{ $dashboards->count() }} dashboards
                        <button type="button" wire:click="$set('search', ''); $set('category', '')" class="ml-2 font-semibold text-primary hover:text-primary-deep">Clear</button>
                    </p>
                @endif
                <div x-data class="flex gap-2 lg:ml-auto">
                    <button type="button" @click="$dispatch('dash-groups', true)" class="btn-ghost h-9 px-3 py-0"><x-icon name="chevron-down" class="h-4 w-4" /> Open all</button>
                    <button type="button" @click="$dispatch('dash-groups', false)" class="btn-ghost h-9 px-3 py-0"><x-icon name="chevron-up" class="h-4 w-4" /> Close all</button>
                </div>
            </div>
        </div>
    @endif

    @php $filtering = $search !== '' || $category !== ''; @endphp
    <div class="space-y-3">
        @forelse ($groups as $group)
            @php
                $color = $group['color'] ?? '#8a94a8';
                $items = $group['items'];
                $on = $items->where('active', true)->count();
                $down = $items->filter(fn ($d) => $d->active && $d->isDown())->count();
                $groupVisits = $items->sum(fn ($d) => $visits[$d->id] ?? 0);
            @endphp
            {{-- Closed at first; a search or a picked category opens every group it finds --}}
            <section wire:key="group-{{ md5($group['name']) }}-{{ $filtering ? 'found' : 'all' }}"
                     x-data="{ open: @js($filtering) }" @dash-groups.window="open = $event.detail"
                     style="--cat: {{ $color }}"
                     class="card overflow-hidden">
                <button type="button" @click="open = !open" :aria-expanded="open" aria-controls="group-body-{{ md5($group['name']) }}"
                        class="group flex w-full items-center gap-4 px-4 py-3.5 text-left transition-colors duration-300 sm:px-5"
                        :style="open && 'background: color-mix(in srgb, var(--cat) 7%, var(--color-surface))'">
                    <span class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-bold text-white shadow-[0_6px_14px_-6px_var(--cat)]" style="background: var(--cat)">
                        {{ mb_strtoupper(mb_substr($group['name'] ?: 'U', 0, 1)) }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline gap-2">
                            <span class="truncate text-lg font-bold tracking-tight">{{ $group['name'] ?: 'Uncategorized' }}</span>
                            <span class="shrink-0 text-sm font-semibold tabular-nums text-ink-faint">{{ $items->count() }}</span>
                        </span>
                        <span class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-ink-muted">
                            <span>{{ collect([$on ? $on.' on' : null, $items->count() - $on ? ($items->count() - $on).' off' : null])->filter()->join(' · ') }}</span>
                            @if ($down > 0)
                                <span class="inline-flex items-center gap-1 font-semibold text-warning"><span class="h-1.5 w-1.5 rounded-full bg-warning"></span>{{ $down }} taken down</span>
                            @endif
                            <span class="tabular-nums">{{ number_format($groupVisits, 0, ',', '.') }} {{ $groupVisits === 1 ? 'visit' : 'visits' }} · 7 days</span>
                        </span>
                    </span>
                    {{-- One bar per dashboard while the group is closed: on in the category's color, taken down amber, off grey --}}
                    <span class="hidden shrink-0 items-end gap-1 transition-all duration-300 md:flex" :class="open ? 'translate-x-2 opacity-0' : 'opacity-100'" aria-hidden="true">
                        @foreach ($items->take(24) as $d)
                            <span title="{{ $d->title }}"
                                  class="block w-1.5 rounded-full {{ $d->active && $d->isDown() ? 'h-6 bg-warning' : ($d->active ? 'h-6' : 'h-3 bg-ink-faint/40') }}"
                                  @if ($d->active && ! $d->isDown()) style="background: var(--cat)" @endif></span>
                        @endforeach
                        @if ($items->count() > 24)
                            <span class="ml-1 text-xs font-semibold text-ink-faint">+{{ $items->count() - 24 }}</span>
                        @endif
                    </span>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-line bg-surface text-ink-muted transition group-hover:border-primary-light group-hover:text-primary"
                          :style="open && 'background: var(--cat); border-color: transparent; color: #fff'">
                        <x-icon name="chevron-down" class="h-4 w-4 transition-transform duration-300" x-bind:class="open && 'rotate-180'" />
                    </span>
                </button>
                <div id="group-body-{{ md5($group['name']) }}" x-show="open" x-collapse @if (! $filtering) x-cloak @endif>
                    <div class="divide-y divide-line border-t border-line">
                        @foreach ($group['items'] as $d)
                            <div wire:key="dash-{{ $d->id }}" class="px-5 py-4">
                                <div class="flex flex-wrap items-start gap-4">
                                    @if ($d->thumbnailUrl())
                                        <img src="{{ $d->thumbnailUrl() }}" alt="" class="aspect-video w-28 shrink-0 rounded-lg object-cover ring-1 ring-line">
                                    @else
                                        <div class="flex aspect-video w-28 shrink-0 items-center justify-center rounded-lg bg-primary-soft text-primary">
                                            <x-icon name="chart" class="h-6 w-6" />
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('dashboards.edit', $d->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $d->title }}</a>
                                            <x-status-badge :status="$d->active ? 'Active' : 'Off'" />
                                            @if ($d->active && $d->isDown())
                                                <a href="{{ route('dashboards.maintenance') }}" wire:navigate class="badge bg-warning-soft text-warning"><span class="h-1.5 w-1.5 rounded-full bg-warning"></span>Taken down</a>
                                            @endif
                                        </div>
                                        @if ($d->description)
                                            <p class="mt-1 line-clamp-2 text-sm text-ink-muted">{{ $d->description }}</p>
                                        @endif
                                        <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-faint">
                                            <span class="font-semibold text-ink-muted">For: {{ $d->audienceOf()->label() }}</span>
                                            @if ($d->filters->isEmpty())
                                                <span>No filters — same report for everyone</span>
                                            @else
                                                @foreach ($d->filters as $f)
                                                    <span>
                                                        {{ $f->param_id }} ← {{ $f->attribute?->label() ?? 'no profile attribute' }}
                                                        @if ($f->unmatched->value === 'HIDE' || $f->user_selectable)
                                                            ({{ collect([
                                                                $f->unmatched->value === 'HIDE' ? 'hidden when empty' : null,
                                                                $f->user_selectable ? 'button “'.$f->button_label.'”'.(($p = $f->visiblePositions()) ? ' for '.implode('/', $p) : '') : null,
                                                            ])->filter()->implode(', ') }})
                                                        @endif
                                                    </span>
                                                @endforeach
                                            @endif
                                            <span>Order {{ $d->sort_order }}</span>
                                            <a href="{{ route('activity', ['dashboard' => $d->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-deep">{{ number_format($visits[$d->id] ?? 0, 0, ',', '.') }} visits · 7 days</a>
                                        </div>
                                    </div>
                                    <button wire:click="toggleActive({{ $d->id }}, {{ $d->active ? 'false' : 'true' }})"
                                            class="{{ $d->active ? 'btn-ghost' : 'btn-primary' }} h-9 px-3 py-0">
                                        {{ $d->active ? 'Turn off' : 'Turn on' }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @empty
            <div class="card">
                @if ($dashboards->isEmpty())
                    <x-empty-state icon="chart" title="No dashboards yet" description="Add a Looker Studio report to show it as a card in the app.">
                        <a href="{{ route('dashboards.create') }}" wire:navigate class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> New dashboard</a>
                    </x-empty-state>
                @else
                    <x-empty-state icon="search" title="No dashboards match" description="Try another word or pick All.">
                        <button type="button" wire:click="$set('search', ''); $set('category', '')" class="btn-secondary mt-4">Show all</button>
                    </x-empty-state>
                @endif
            </div>
        @endforelse
    </div>
</div>
