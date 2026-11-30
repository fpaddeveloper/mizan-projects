<div wire:poll.10s.visible>
    <x-page-header title="Dashboard maintenance" description="Every day at 06:00 WIB, each dashboard with a maintainer is taken down. Users still see its card but get “not available yet” until a maintainer checks it and taps Finish in the app.">
        <x-slot:actions>
            <a href="{{ route('dashboards.index') }}" wire:navigate class="btn-ghost"><x-icon name="chart" class="h-4 w-4" /> Dashboards</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="tab-bar" role="tablist">
            @foreach (\App\Livewire\Dashboards\Maintenance::TABS as $key => $label)
                <x-tab :active="$tab === $key" wire:click="setTab('{{ $key }}')" :count="$key === 'dashboards' ? $downCount : null" alert="warning">{{ $label }}</x-tab>
            @endforeach
        </div>

        @if ($tab === 'dashboards')
            @if ($dashboards->isEmpty())
                <x-empty-state icon="chart" title="No dashboards yet" description="Add a dashboard first, then pick who maintains it." />
            @else
                <div class="toolbar">
                    <div class="relative lg:w-72">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                        <input type="search" wire:model.live.debounce.250ms="search" placeholder="Search dashboards or maintainers" class="field pl-9" aria-label="Search dashboards">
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
                @php($filtering = $search !== '' || $category !== '')
                @if ($groups->isEmpty())
                    <x-empty-state icon="search" title="No dashboards match" description="Try another word or category.">
                        <button type="button" wire:click="$set('search', ''); $set('category', '')" class="btn-secondary mt-4">Show all</button>
                    </x-empty-state>
                @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="table-head">Dashboard</th>
                                <th class="table-head">Status</th>
                                <th class="table-head">Maintainers</th>
                                <th class="table-head"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        @foreach ($groups as $group)
                        {{-- Closed at first, like the Dashboards list; a search or a picked category opens what it finds --}}
                        <tbody wire:key="group-{{ md5($group['name']) }}-{{ $filtering ? 'found' : 'all' }}"
                               x-data="{ open: @js($filtering) }" @dash-groups.window="open = $event.detail" style="--cat: {{ $group['color'] ?? '#8a94a8' }}">
                            <tr @click="open = !open" class="cursor-pointer transition-colors" :style="open ? 'background: color-mix(in srgb, var(--cat) 7%, var(--color-surface))' : ''">
                                <td colspan="4" class="px-5 py-2.5">
                                    <button type="button" :aria-expanded="open" class="group flex w-full items-center gap-3 text-left">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold text-white" style="background: var(--cat)">
                                            {{ mb_strtoupper(mb_substr($group['name'] ?: 'U', 0, 1)) }}
                                        </span>
                                        <span class="font-bold tracking-tight">{{ $group['name'] ?: 'Uncategorized' }}</span>
                                        <span class="text-sm font-semibold tabular-nums text-ink-faint">{{ $group['items']->count() }}</span>
                                        @if ($down = $group['items']->filter(fn ($d) => $d->active && $d->isDown())->count())
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-warning"><span class="h-1.5 w-1.5 rounded-full bg-warning"></span>{{ $down }} taken down</span>
                                        @endif
                                        <span class="ml-auto flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-line bg-surface text-ink-muted transition group-hover:border-primary-light group-hover:text-primary"
                                              :style="open && 'background: var(--cat); border-color: transparent; color: #fff'">
                                            <x-icon name="chevron-down" class="h-4 w-4 transition-transform duration-300" x-bind:class="open && 'rotate-180'" />
                                        </span>
                                    </button>
                                </td>
                            </tr>
                            @foreach ($group['items'] as $d)
                                <tr wire:key="m-{{ $d->id }}" x-show="open" @if (! $filtering) x-cloak @endif class="align-top table-row">
                                    <td class="table-cell max-w-xs">
                                        <a href="{{ route('dashboards.edit', $d->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $d->title }}</a>
                                    </td>
                                    <td class="table-cell whitespace-nowrap text-sm">
                                        @if (! $d->active)
                                            <x-status-badge status="Off" />
                                            <p class="mt-1 text-xs text-ink-faint">Turned off by admin</p>
                                        @elseif ($d->isDown())
                                            <span class="badge bg-warning-soft text-warning"><span class="h-1.5 w-1.5 rounded-full bg-warning"></span>Taken down</span>
                                            @if ($d->down_since)
                                                <p class="mt-1 text-xs text-ink-faint">Since {{ $d->down_since->timezone($timezone)->format('j M, H:i') }} WIB</p>
                                            @endif
                                        @else
                                            <span class="badge bg-success-soft text-success"><span class="h-1.5 w-1.5 rounded-full bg-success"></span>Ready</span>
                                            @if ($d->maintainers->isEmpty())
                                                <p class="mt-1 text-xs text-ink-faint">No daily takedown</p>
                                            @endif
                                        @endif
                                    </td>
                                    <td class="table-cell text-sm">
                                        @forelse ($d->maintainers as $m)
                                            <p class="{{ $m->is_active ? '' : 'text-ink-faint line-through' }}">
                                                {{ $m->name }}
                                                @if ($d->isDown() && in_array($m->id, $checked[$d->id] ?? [], true))
                                                    <span class="text-xs text-success">✓ checked</span>
                                                @elseif ($d->isDown() && $m->is_active)
                                                    <span class="text-xs text-ink-faint">to check</span>
                                                @endif
                                            </p>
                                        @empty
                                            <span class="text-ink-faint">Nobody</span>
                                        @endforelse
                                    </td>
                                    <td class="table-cell whitespace-nowrap text-right">
                                        <div class="flex justify-end gap-2">
                                            <button wire:click="manage({{ $d->id }})" class="btn-ghost"><x-icon name="users" class="h-4 w-4" /> Maintainers</button>
                                            @if ($d->isDown())
                                                <button wire:click="finish({{ $d->id }})" wire:confirm="Show “{{ $d->title }}” in the app again now, without waiting for its maintainers?" class="btn-primary">Finish</button>
                                            @else
                                                <button wire:click="takedown({{ $d->id }})" wire:confirm="Take “{{ $d->title }}” down until its maintainers tap Finish?" class="btn-secondary">Take down</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        @endforeach
                    </table>
                </div>
                @endif
            @endif
        @else
            <div class="flex flex-wrap items-end gap-3 border-b border-line px-5 py-4">
                <div class="min-w-48 flex-1">
                    <label for="dp-logDashboard" class="mb-1 block text-xs font-medium text-ink-muted">Dashboard</label>
                    <x-dashboard-picker :dashboards="$dashboards" model="logDashboard" live />
                </div>
                <label class="w-44">
                    <span class="mb-1 block text-xs font-medium text-ink-muted">Action</span>
                    <select wire:model.live="logAction" class="field">
                        <option value="">All actions</option>
                        @foreach ($actions as $a)
                            <option value="{{ $a->value }}">{{ $a->label() }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="w-44">
                    <span class="mb-1 block text-xs font-medium text-ink-muted">Day (WIB)</span>
                    <input type="date" wire:model.live="logDay" class="field">
                </label>
                @if ($logDashboard !== '' || $logAction !== '' || $logDay !== '')
                    <button type="button" wire:click="clearLogFilters" class="btn-ghost">Clear</button>
                @endif
            </div>

            @if ($logs->isEmpty())
                <x-empty-state icon="list-check" title="Nothing logged" description="Takedowns and finishes show up here, from the app, this page, and the daily takedown." />
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="table-head">When (WIB)</th>
                                <th class="table-head">Dashboard</th>
                                <th class="table-head">Action</th>
                                <th class="table-head">By</th>
                                <th class="table-head">Down for</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr wire:key="log-{{ $log->id }}" class="align-top table-row">
                                    <td class="table-cell whitespace-nowrap text-sm">
                                        <p>{{ $log->created_at->timezone($timezone)->format('j M Y, H:i') }}</p>
                                        <p class="text-xs text-ink-faint">{{ $log->created_at->diffForHumans() }}</p>
                                    </td>
                                    <td class="table-cell max-w-xs text-sm">
                                        @if ($log->dashboard_id)
                                            <a href="{{ route('dashboards.edit', $log->dashboard_id) }}" wire:navigate class="font-medium hover:text-primary">{{ $log->dashboard_title }}</a>
                                        @else
                                            <span class="font-medium">{{ $log->dashboard_title }}</span>
                                            <p class="text-xs text-ink-faint">Deleted</p>
                                        @endif
                                    </td>
                                    <td class="table-cell max-w-sm text-sm">
                                        @php($style = match ($log->action) {
                                            \App\Dashboard\MaintenanceAction::FINISH => 'bg-success-soft text-success',
                                            \App\Dashboard\MaintenanceAction::TAKEDOWN => 'bg-warning-soft text-warning',
                                            default => 'bg-canvas text-ink-muted border border-line',
                                        })
                                        <span class="badge {{ $style }}">{{ $log->action->label() }}</span>
                                        @if ($log->note)
                                            <p class="mt-1.5 whitespace-pre-line">{{ $log->note }}</p>
                                        @endif
                                    </td>
                                    <td class="table-cell text-sm">
                                        @if ($log->source === \App\Models\DashboardMaintenanceLog::SOURCE_SYSTEM)
                                            <span class="text-ink-muted">System</span>
                                        @elseif ($log->user)
                                            <p class="font-medium">{{ $log->user->name }}</p>
                                            <p class="text-xs text-ink-muted">{{ $log->source === \App\Models\DashboardMaintenanceLog::SOURCE_ADMIN ? 'Admin page' : 'App' }}</p>
                                        @else
                                            <span class="text-ink-faint">Deleted user</span>
                                        @endif
                                    </td>
                                    <td class="table-cell whitespace-nowrap text-sm">
                                        @if (($minutes = $log->downMinutes()) !== null)
                                            {{ $minutes >= 60 ? intdiv($minutes, 60).' h '.($minutes % 60).' min' : $minutes.' min' }}
                                        @else
                                            <span class="text-ink-faint">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $logs->links() }}
            @endif
        @endif
    </div>

    @if ($managing)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-data @keydown.escape.window="$wire.closeMaintainers()">
            <div class="absolute inset-0 bg-ink/50" wire:click="closeMaintainers"></div>
            <div class="relative flex max-h-[85vh] w-full max-w-lg flex-col rounded-card bg-surface shadow-pop">
                <div class="flex items-start justify-between border-b border-line px-5 py-4">
                    <div>
                        <h2 class="font-semibold">Maintainers of {{ $managing->title }}</h2>
                        <p class="text-xs text-ink-muted">They get a push at 06:00 WIB and bring the dashboard back with Finish in the app. Without maintainers it is never taken down automatically.</p>
                    </div>
                    <button type="button" wire:click="closeMaintainers" class="rounded-lg p-1.5 text-ink-faint hover:bg-canvas hover:text-ink" aria-label="Close"><x-icon name="x" /></button>
                </div>

                <div class="border-b border-line p-5">
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                        <input type="search" wire:model.live.debounce.300ms="userSearch" placeholder="Add maintainer: search name, email, or NIP" class="field pl-9">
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
                                    <button wire:click="addMaintainer({{ $user->id }})" class="btn-secondary"><x-icon name="plus" class="h-4 w-4" /> Add</button>
                                </li>
                            @endforeach
                        </ul>
                    @elseif (mb_strlen(trim($userSearch)) >= 2)
                        <p class="mt-2 text-sm text-ink-faint">No active user matches.</p>
                    @endif
                </div>

                <ul class="flex-1 divide-y divide-line overflow-y-auto">
                    @forelse ($managing->maintainers as $m)
                        <li wire:key="maintainer-{{ $m->id }}" class="flex items-center gap-3 px-5 py-2.5">
                            <x-avatar :user="$m" size="h-9 w-9" text="text-xs" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ $m->pickerLabel() }}</p>
                                <p class="truncate text-xs text-ink-muted">{{ $m->division ?: $m->email }}</p>
                            </div>
                            <button wire:click="removeMaintainer({{ $m->id }})" wire:confirm="Remove {{ $m->name }} from {{ $managing->title }}?" title="Remove" class="icon-btn-danger">
                                <x-icon name="trash" class="h-4 w-4" />
                            </button>
                        </li>
                    @empty
                        <li class="px-5 py-8 text-center text-sm text-ink-faint">No maintainers yet. Search above to add one.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif
</div>
