<div wire:poll.10s.visible>
    <x-page-header title="Notifications" description="Push notifications employees get on their phones. Each one also stays in the app inbox for 90 days.">
        <x-slot:actions>
            <a href="{{ route('notifications.reminders') }}" wire:navigate class="btn-secondary"><x-icon name="clock" class="h-4 w-4" /> Daily Reminders</a>
            <a href="{{ route('notifications.create') }}" wire:navigate class="btn-primary"><x-icon name="send" class="h-4 w-4" /> New Notification</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="tab-bar" role="tablist">
            @foreach ($tabs as $key => [$label, $count])
                <x-tab :active="$kind === $key" wire:click="setKind('{{ $key }}')" :count="$count">{{ $label }}</x-tab>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Notification</th>
                        <th class="table-head">Sent to</th>
                        <th class="table-head">When</th>
                        <th class="table-head">Read</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $n)
                        @php
                            $scheduled = $n->status === \App\Models\PushNotification::STATUS_SCHEDULED;
                            $cancelled = $n->status === \App\Models\PushNotification::STATUS_CANCELLED;
                            $percent = $n->recipients_count > 0 ? round($n->read_count * 100 / $n->recipients_count) : 0;
                        @endphp
                        <tr wire:key="n-{{ $n->id }}" class="align-top table-row">
                            <td class="table-cell max-w-md">
                                <p class="font-semibold">{{ $n->title }}</p>
                                <p class="mt-0.5 line-clamp-2 text-xs text-ink-muted">{{ $n->body }}</p>
                                <p class="mt-1.5 flex flex-wrap items-center gap-1.5 text-xs text-ink-faint">
                                    <span class="badge bg-canvas text-ink-muted">{{ \App\Livewire\Notifications\Index::KINDS[$n->kind] ?? $n->kind }}</span>
                                    <span>Opens {{ \App\Models\PushNotification::TARGETS[$n->target] ?? $n->target }}</span>
                                    @if ($n->creator) <span>· by {{ $n->creator->name }}</span> @endif
                                </p>
                            </td>
                            <td class="table-cell max-w-xs text-sm">
                                <p class="line-clamp-2">{{ $n->audienceOf()->label() }}</p>
                                @unless ($scheduled || $cancelled)
                                    <p class="mt-0.5 text-xs text-ink-muted">{{ number_format($n->recipients_count) }} people</p>
                                @endunless
                            </td>
                            <td class="table-cell whitespace-nowrap text-sm">
                                @if ($scheduled)
                                    <span class="badge bg-warning-soft text-warning"><x-icon name="clock" class="h-3.5 w-3.5" /> Scheduled</span>
                                    <p class="mt-1 text-xs text-ink-muted">{{ $n->scheduled_at?->timezone($timezone)->format('j M Y, H:i') }} WIB</p>
                                @elseif ($cancelled)
                                    <span class="badge bg-canvas text-ink-muted border border-line">Cancelled</span>
                                @else
                                    <p>{{ $n->sent_at?->timezone($timezone)->format('j M Y, H:i') }}</p>
                                    <p class="text-xs text-ink-faint">{{ $n->sent_at?->diffForHumans() }}</p>
                                @endif
                            </td>
                            <td class="table-cell whitespace-nowrap">
                                @if (! $scheduled && ! $cancelled)
                                    <p class="text-sm font-semibold">{{ number_format($n->read_count) }} <span class="font-normal text-ink-muted">· {{ $percent }}%</span></p>
                                    <div class="mt-1.5 h-1.5 w-24 overflow-hidden rounded-full bg-canvas">
                                        <div class="h-full rounded-full bg-primary" style="width: {{ $percent }}%"></div>
                                    </div>
                                @else
                                    <span class="text-ink-faint">-</span>
                                @endif
                            </td>
                            <td class="table-cell text-right">
                                @if ($scheduled)
                                    <button wire:click="cancel({{ $n->id }})" wire:confirm="Cancel &quot;{{ $n->title }}&quot;? It will not be sent."
                                            class="btn-ghost text-danger">Cancel</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="bell" title="No notifications yet" description="Send one to a division, an area, a branch, or specific people.">
                                    <a href="{{ route('notifications.create') }}" wire:navigate class="btn-secondary mt-4"><x-icon name="send" class="h-4 w-4" /> New Notification</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $notifications->links() }}
    </div>
</div>
