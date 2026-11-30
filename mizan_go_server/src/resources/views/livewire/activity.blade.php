<div wire:poll.10s.visible>
    <x-page-header title="Activity" description="Who signed in and which dashboards people opened. Times are in WIB.">
        <x-slot:actions>
            <button wire:click="export" class="btn-ghost"><x-icon name="download" class="h-4 w-4" /> Download CSV</button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-4">
        <div class="space-y-5 xl:col-span-3">
            <x-stat-hero :highlight="3" :stats="[
                ['Sign-ins', $week['logins'], 'Last 7 days'],
                ['People signed in', $week['people'], 'Last 7 days'],
                ['Dashboards opened', $week['opens'], 'Last 7 days'],
                ['Sign-ins refused', $week['refused'], 'Last 7 days'],
            ]" />

            <div class="card overflow-hidden">
                <div class="tab-bar" role="tablist">
                    @foreach (['' => 'All'] + collect($events)->mapWithKeys(fn ($e) => [$e->value => $e->label()])->all() as $key => $label)
                        <x-tab :active="$event === $key" wire:click="setEvent('{{ $key }}')">{{ $label }}</x-tab>
                    @endforeach
                </div>

                <div class="toolbar">
                    <div class="relative flex-1 lg:min-w-56 lg:max-w-xs">
                        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Person or dashboard" class="field pl-9">
                    </div>
                    <x-dashboard-picker :dashboards="$dashboards" model="dashboard" live class="lg:w-64" />
                    <div class="flex items-center gap-2">
                        <input type="date" wire:model.live="from" class="field w-auto" aria-label="From">
                        <span class="text-sm text-ink-muted">to</span>
                        <input type="date" wire:model.live="to" class="field w-auto" aria-label="To">
                    </div>
                    @if ($pickedUser)
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-primary-soft py-1 pl-2.5 pr-1 text-sm font-semibold text-primary-deep">
                            {{ $pickedUser->name }}
                            <button type="button" wire:click="$set('user', '')" class="rounded p-0.5 hover:bg-primary-light" aria-label="Show everyone"><x-icon name="x" class="h-3.5 w-3.5" /></button>
                        </span>
                    @endif
                    @if ($filtering)
                        <button type="button" wire:click="clearFilters" class="text-sm font-semibold text-primary hover:text-primary-deep lg:ml-auto">Clear filters</button>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="table-head">Time</th>
                                <th class="table-head">Person</th>
                                <th class="table-head">Activity</th>
                                <th class="table-head">Detail</th>
                                <th class="table-head">From</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logs as $log)
                                @php $at = $log->created_at->timezone(\App\Livewire\Activity::TIMEZONE); @endphp
                                <tr wire:key="log-{{ $log->id }}" class="table-row">
                                    <td class="table-cell whitespace-nowrap">
                                        <p class="font-semibold">{{ $at->format('H:i') }}</p>
                                        <p class="text-xs text-ink-muted">{{ $at->format('j M Y') }}</p>
                                    </td>
                                    <td class="table-cell">
                                        @if ($log->user)
                                            <button type="button" wire:click="$set('user', '{{ $log->user_id }}')" class="flex items-center gap-2.5 text-left" title="Only show {{ $log->user->name }}">
                                                <x-avatar :user="$log->user" size="h-8 w-8" text="text-xs" />
                                                <span class="min-w-0">
                                                    <span class="block truncate font-semibold hover:text-primary">{{ $log->user->name }}</span>
                                                    <span class="block truncate text-xs text-ink-muted">{{ $log->user->branch?->code ?? $log->user->email }}</span>
                                                </span>
                                            </button>
                                        @else
                                            <span class="text-ink-muted">{{ $log->subject ?? 'Unknown' }}</span>
                                        @endif
                                    </td>
                                    <td class="table-cell whitespace-nowrap"><span class="badge {{ $log->event->tone() }}">{{ $log->event->label() }}</span></td>
                                    <td class="table-cell">
                                        @if ($log->dashboard_id)
                                            <button type="button" wire:click="$set('dashboard', '{{ $log->dashboard_id }}')" class="font-medium hover:text-primary" title="Only show this dashboard">{{ $log->subject }}</button>
                                        @endif
                                        @if ($log->details['reason'] ?? null)
                                            <p class="text-xs text-ink-muted">{{ $log->details['reason'] }}</p>
                                        @endif
                                    </td>
                                    <td class="table-cell">
                                        <p class="whitespace-nowrap">{{ $log->channelLabel() ?? '-' }}</p>
                                        @if ($log->ip)
                                            <p class="text-xs text-ink-muted" title="{{ $log->user_agent }}">{{ $log->ip }}</p>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-empty-state icon="clock" :title="$filtering ? 'Nothing matches these filters' : 'No activity yet'" :description="$filtering ? 'Try a wider date range or clear the filters.' : 'Sign-ins and opened dashboards will show up here.'" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{ $logs->links() }}
            </div>
        </div>

        <div class="card p-5 xl:sticky xl:top-6">
            <h2 class="font-semibold">Most opened · 7 days</h2>
            <ul class="mt-3 space-y-3">
                @php $max = max(1, (int) $topDashboards->max('opens')); @endphp
                @forelse ($topDashboards as $row)
                    <li>
                        <button type="button" wire:click="$set('dashboard', '{{ $row->dashboard_id }}')" class="block w-full text-left">
                            <span class="flex items-baseline justify-between gap-3 text-sm">
                                <span class="truncate font-medium hover:text-primary">{{ $row->title }}</span>
                                <span class="shrink-0 font-semibold">{{ number_format($row->opens, 0, ',', '.') }}</span>
                            </span>
                            <span class="mt-1.5 block h-1.5 rounded-full bg-primary-soft">
                                <span class="block h-1.5 rounded-full bg-primary" style="width: {{ $row->opens / $max * 100 }}%"></span>
                            </span>
                            <span class="mt-0.5 block text-xs text-ink-muted">{{ number_format($row->people, 0, ',', '.') }} people</span>
                        </button>
                    </li>
                @empty
                    <li class="text-sm text-ink-muted">No dashboards opened this week.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
