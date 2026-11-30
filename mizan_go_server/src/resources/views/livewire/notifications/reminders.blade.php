<div wire:poll.10s.visible>
    <x-page-header title="Daily Reminders" description="Notifications that go out on the same days at the same time every week. Android phones get them at that minute; iPhones book them each time the app opens.">
        <x-slot:actions>
            <a href="{{ route('notifications.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Notifications</a>
            <a href="{{ route('notifications.reminders.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New Reminder</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="table-head">Time</th>
                        <th class="table-head">Reminder</th>
                        <th class="table-head">Sent to</th>
                        <th class="table-head">On</th>
                        <th class="table-head"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reminders as $r)
                        <tr wire:key="r-{{ $r->id }}" class="align-top table-row {{ $r->active ? '' : 'opacity-60' }}">
                            <td class="table-cell whitespace-nowrap">
                                <p class="text-base font-semibold">{{ $r->send_time }}</p>
                                <p class="text-xs text-ink-muted">{{ $r->daysLabel() }}</p>
                            </td>
                            <td class="table-cell max-w-md">
                                <p class="font-semibold">{{ $r->title }}</p>
                                <p class="mt-0.5 line-clamp-2 text-xs text-ink-muted">{{ $r->body }}</p>
                                <p class="mt-1.5 text-xs text-ink-faint">Opens {{ \App\Models\PushReminder::TARGETS[$r->target] ?? $r->target }}</p>
                            </td>
                            <td class="table-cell max-w-xs text-sm">
                                <p class="line-clamp-2">{{ $r->audienceOf()->label() }}</p>
                            </td>
                            <td class="table-cell">
                                <button type="button" wire:click="toggle({{ $r->id }})" role="switch" aria-checked="{{ $r->active ? 'true' : 'false' }}"
                                        aria-label="{{ $r->active ? 'Turn off' : 'Turn on' }} {{ $r->title }}"
                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $r->active ? 'bg-primary' : 'bg-line' }}">
                                    <span class="inline-block h-5 w-5 rounded-full bg-white shadow transition {{ $r->active ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                                </button>
                            </td>
                            <td class="table-cell whitespace-nowrap text-right">
                                <a href="{{ route('notifications.reminders.edit', $r->id) }}" wire:navigate class="btn-ghost"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                                <button wire:click="delete({{ $r->id }})" wire:confirm="Delete &quot;{{ $r->title }}&quot;?" class="btn-ghost text-danger"><x-icon name="trash" class="h-4 w-4" /></button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty-state icon="clock" title="No daily reminders yet" description="Remind people every morning to open the dashboard, or show them their race rank after lunch.">
                                    <a href="{{ route('notifications.reminders.create') }}" wire:navigate class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> New Reminder</a>
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
