<div>
    <x-page-header title="Help Center" description="The help bot in the app. People pick a topic, read an answer, and only chat with the helpdesk when the answer didn't help.">
        <x-slot:actions>
            @if (auth()->user()->access()->has(\App\Access\Permission::SystemManage))
                <a href="{{ route('help.helpdesk') }}" wire:navigate class="btn-secondary"><x-icon name="chat" class="h-4 w-4" /> Helpdesk</a>
            @endif
            <a href="{{ route('help.topics.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New topic</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-4">
        <div class="card overflow-hidden xl:col-span-3">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="table-head"><span class="sr-only">Order</span></th>
                            <th class="table-head">Topic</th>
                            <th class="table-head text-right">FAQ</th>
                            <th class="table-head text-right" title="Last 30 days">Read</th>
                            <th class="table-head text-right" title="Last 30 days">Helped</th>
                            <th class="table-head text-right" title="Last 30 days">To helpdesk</th>
                            <th class="table-head">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($topics as $topic)
                            @php
                                $s = $stats[$topic->id];
                                $answered = $s['helpful'] + $s['not_helpful'];
                            @endphp
                            <tr wire:key="topic-{{ $topic->id }}" class="table-row">
                                <td class="table-cell w-px">
                                    <div class="flex flex-col">
                                        <button type="button" wire:click="moveUp({{ $topic->id }})" @disabled($loop->first) aria-label="Move up" class="rounded p-0.5 text-ink-muted hover:bg-primary-soft hover:text-primary disabled:opacity-30"><x-icon name="chevron-up" class="h-4 w-4" /></button>
                                        <button type="button" wire:click="moveDown({{ $topic->id }})" @disabled($loop->last) aria-label="Move down" class="rounded p-0.5 text-ink-muted hover:bg-primary-soft hover:text-primary disabled:opacity-30"><x-icon name="chevron-down" class="h-4 w-4" /></button>
                                    </div>
                                </td>
                                <td class="table-cell min-w-56">
                                    <a href="{{ route('help.topics.edit', $topic->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $topic->name('en') }}</a>
                                    <p class="text-xs text-ink-muted">{{ $topic->name('id') }} · {{ $topic->audienceOf()->label() }}</p>
                                </td>
                                <td class="table-cell text-right">{{ $topic->active_articles_count }}<span class="text-ink-faint">/{{ $topic->articles_count }}</span></td>
                                <td class="table-cell text-right">{{ number_format($s['viewed'], 0, ',', '.') }}</td>
                                <td class="table-cell text-right">{{ $answered ? round($s['helpful'] / $answered * 100).'%' : '-' }}</td>
                                <td class="table-cell text-right {{ $s['escalated'] ? 'font-semibold text-warning' : '' }}">{{ number_format($s['escalated'], 0, ',', '.') }}</td>
                                <td class="table-cell"><x-status-badge :status="$topic->is_active ? 'Active' : 'Off'" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-empty-state icon="chat" title="No topics yet" description="Add a topic, write its answers, then turn it on.">
                                        <a href="{{ route('help.topics.create') }}" wire:navigate class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> New topic</a>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p class="border-t border-line px-5 py-3 text-xs text-ink-muted">Numbers are for the last 30 days. "Helped" is the share of people who said an answer helped.</p>
        </div>

        <form wire:submit="saveBot" class="card space-y-4 p-5">
            <div>
                <h2 class="font-semibold">Bot name</h2>
                <p class="text-sm text-ink-muted">Shown next to the mascot in the app.</p>
            </div>
            <div>
                <label for="bot-en" class="field-label">English</label>
                <input id="bot-en" wire:model="botEn" maxlength="40" class="field">
                @error('botEn') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="bot-id" class="field-label">Indonesian</label>
                <input id="bot-id" wire:model="botId" maxlength="40" class="field">
                @error('botId') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary w-full" wire:loading.attr="disabled" wire:target="saveBot">Save</button>
        </form>
    </div>
</div>
