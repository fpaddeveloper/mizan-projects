<div wire:poll.10s.visible>
    <x-page-header title="Campaigns" description="Posters in the app: a popup the first time it opens, then a banner on Home until the campaign ends. Only the people you pick see them.">
        <x-slot:actions>
            <a href="{{ route('campaigns.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New Campaign</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Campaign</th>
                        <th class="table-head">Seen by</th>
                        <th class="table-head">Runs</th>
                        <th class="table-head">Status</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($campaigns as $c)
                        @php
                            $status = $c->status();
                            [$badge, $label] = match ($status) {
                                \App\Models\Campaign::STATUS_LIVE => ['bg-success-soft text-success', 'Live'],
                                \App\Models\Campaign::STATUS_SCHEDULED => ['bg-warning-soft text-warning', 'Scheduled'],
                                \App\Models\Campaign::STATUS_PAUSED => ['bg-canvas text-ink-muted border border-line', 'Paused'],
                                default => ['bg-canvas text-ink-faint border border-line', 'Ended'],
                            };
                        @endphp
                        <tr wire:key="c-{{ $c->id }}" class="align-top table-row">
                            <td class="table-cell">
                                <div class="flex items-start gap-4">
                                    <img src="{{ \App\Models\Campaign::imageUrl($c->banner_path) }}" alt="" class="aspect-[12/5] w-36 shrink-0 rounded-lg border border-line object-cover" style="background: {{ $c->bg_color }}">
                                    <div class="min-w-0">
                                        <a href="{{ route('campaigns.edit', $c->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $c->title }}</a>
                                        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-ink-faint">
                                            <span class="badge bg-canvas text-ink-muted">{{ $c->popup_path ? 'Popup + banner' : 'Banner only' }}</span>
                                            <span>Opens {{ $c->target === 'link' ? (parse_url((string) $c->link_url, PHP_URL_HOST) ?: 'a website') : (\App\Models\Campaign::TARGETS[$c->target] ?? $c->target) }}</span>
                                            <span>· priority {{ $c->priority }}</span>
                                            @if ($c->creator) <span>· by {{ $c->creator->name }}</span> @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-cell max-w-xs text-sm">
                                <p class="line-clamp-2">{{ $c->audienceOf()->label() }}</p>
                            </td>
                            <td class="table-cell whitespace-nowrap text-sm">
                                <p>{{ $c->starts_at->timezone($timezone)->format('j M Y, H:i') }}</p>
                                <p class="text-xs text-ink-muted">to {{ $c->ends_at->timezone($timezone)->format('j M Y, H:i') }} WIB</p>
                            </td>
                            <td class="table-cell whitespace-nowrap">
                                <span class="badge {{ $badge }}">{{ $label }}</span>
                            </td>
                            <td class="table-cell whitespace-nowrap text-right">
                                @if ($c->active)
                                    <button wire:click="setActive({{ $c->id }}, false)" class="btn-ghost">Pause</button>
                                @else
                                    <button wire:click="setActive({{ $c->id }}, true)" class="btn-ghost">Resume</button>
                                @endif
                                <a href="{{ route('campaigns.edit', $c->id) }}" wire:navigate class="btn-ghost"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="image" title="No campaigns yet" description="Upload a poster and a banner, then pick who should see them.">
                                    <a href="{{ route('campaigns.create') }}" wire:navigate class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> New Campaign</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $campaigns->links() }}
    </div>
</div>
