<div wire:poll.10s.visible>
    <x-page-header title="Dashboard reports" description="Problems users reported from a dashboard in the app. The dashboard's maintainers and the helpdesk handle them in the app: they write back to the reporter, take the dashboard down (the report closes when it comes back), or finish the report. The reporter gets a push each time.">
        <x-slot:actions>
            <a href="{{ route('dashboards.index') }}" wire:navigate class="btn-ghost"><x-icon name="chart" class="h-4 w-4" /> Dashboards</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="tab-bar" role="tablist">
            @foreach (\App\Livewire\Dashboards\Reports::TABS as $key => $label)
                <x-tab :active="$tab === $key" wire:click="setTab('{{ $key }}')" :count="$key === 'open' ? $openCount : null" alert="danger">{{ $label }}</x-tab>
            @endforeach
        </div>

        @if ($reports->isEmpty())
            <x-empty-state icon="chart" :title="$tab === 'open' ? 'No open reports' : 'Nothing resolved yet'"
                           description="When someone reports a problem with a dashboard in the app, it shows up here." />
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="table-head">Dashboard</th>
                            <th class="table-head">Problem</th>
                            <th class="table-head">Reported by</th>
                            <th class="table-head">When</th>
                            <th class="table-head"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $r)
                            <tr wire:key="r-{{ $r->id }}" class="align-top table-row">
                                <td class="table-cell max-w-xs">
                                    @if ($r->dashboard)
                                        <a href="{{ route('dashboards.edit', $r->dashboard->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $r->dashboard->title }}</a>
                                        @if ($r->dashboard->category)
                                            <p class="mt-0.5 text-xs text-ink-muted">{{ $r->dashboard->category }}</p>
                                        @endif
                                    @endif
                                    @if ($r->selections)
                                        <p class="mt-1.5 flex flex-wrap gap-1">
                                            @foreach ($r->selections as $filter => $value)
                                                <span class="badge bg-canvas text-ink-muted">{{ $filter }}: {{ $value }}</span>
                                            @endforeach
                                        </p>
                                    @endif
                                </td>
                                <td class="table-cell max-w-md">
                                    <span class="badge bg-warning-soft text-warning">{{ $r->reason->label() }}</span>
                                    @if ($r->note)
                                        <p class="mt-1.5 whitespace-pre-line text-sm">{{ $r->note }}</p>
                                    @endif
                                    @if ($r->replies->isNotEmpty())
                                        <ul class="mt-2 space-y-1.5 border-l-2 border-line pl-3">
                                            @foreach ($r->replies as $reply)
                                                <li class="text-sm">
                                                    <p class="whitespace-pre-line">{{ $reply->body }}</p>
                                                    <p class="text-xs text-ink-faint">{{ $reply->user?->name ?? 'Deleted user' }} · {{ $reply->created_at->timezone($timezone)->format('j M, H:i') }}{{ $reply->closing ? ' · finished' : '' }}</p>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    @if ($r->photo)
                                        <a href="{{ route('dashboards.reports.photo', $r->photo->id) }}" target="_blank" rel="noopener" title="Open screenshot"
                                           class="mt-2 block w-28 overflow-hidden rounded-lg border border-line hover:border-primary">
                                            <img src="{{ route('dashboards.reports.photo.thumb', $r->photo->id) }}" alt="Screenshot from the report" loading="lazy" class="h-20 w-full object-cover">
                                        </a>
                                    @endif
                                </td>
                                <td class="table-cell text-sm">
                                    @if ($r->user)
                                        <p class="font-medium">{{ $r->user->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $r->user->email }}</p>
                                    @else
                                        <span class="text-ink-faint">Deleted user</span>
                                    @endif
                                </td>
                                <td class="table-cell whitespace-nowrap text-sm">
                                    <p>{{ $r->created_at->timezone($timezone)->format('j M Y, H:i') }}</p>
                                    <p class="text-xs text-ink-faint">{{ $r->created_at->diffForHumans() }}</p>
                                    @if ($r->resolved_at)
                                        <p class="mt-1 text-xs text-success">{{ match ($r->outcome) { 'fixed' => 'Fixed after a takedown', 'done' => 'Finished', 'no_problem' => 'Checked, nothing wrong', default => 'Resolved' } }} {{ $r->resolved_at->diffForHumans() }}@if ($r->resolver) by {{ $r->resolver->name }}@endif</p>
                                    @elseif ($r->wave_id)
                                        <p class="mt-1 text-xs text-warning">Dashboard taken down; closes when it comes back</p>
                                    @endif
                                </td>
                                <td class="table-cell whitespace-nowrap text-right">
                                    @if ($r->resolved_at)
                                        <button wire:click="reopen({{ $r->id }})" class="btn-ghost">Reopen</button>
                                    @else
                                        <button wire:click="resolve({{ $r->id }})" class="btn-secondary">Mark resolved</button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $reports->links() }}
        @endif
    </div>
</div>
