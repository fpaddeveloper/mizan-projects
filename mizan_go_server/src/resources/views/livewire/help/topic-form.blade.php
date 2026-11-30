<div>
    <x-page-header :title="$topic ? $topic->name('en') : 'New topic'" description="A topic groups answers in the help bot. When an answer doesn't help, the person chats with the helpdesk.">
        <x-slot:actions>
            <a href="{{ route('help.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Help Center</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-5">
        <form wire:submit="save" class="card space-y-5 p-5 xl:col-span-2">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="name-en" class="field-label">Name (English)</label>
                    <input id="name-en" wire:model.live.debounce.400ms="nameEn" maxlength="80" class="field" placeholder="Account & sign-in">
                    @error('nameEn') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="name-id" class="field-label">Name (Indonesian)</label>
                    <input id="name-id" wire:model="nameId" maxlength="80" class="field" placeholder="Akun & login">
                    @error('nameId') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="icon" class="field-label">Icon</label>
                    <select id="icon" wire:model="icon" class="field">
                        @foreach ($icons as $i)
                            <option value="{{ $i->value }}">{{ $i->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="space-y-3">
                <p class="field-label">Who sees this topic</p>
                @include('livewire.partials.audience-picker', ['everyoneHint' => 'Every active employee. Turn off to pick divisions, areas, branches, job titles, roles or people.'])
            </div>

            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-line px-3.5 py-2.5">
                <span>
                    <span class="block text-sm font-medium">Show in the app</span>
                    <span class="block text-xs text-ink-muted">Needs at least one active answer.</span>
                </span>
                <input type="checkbox" wire:model="isActive" class="peer sr-only">
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-primary peer-checked:after:translate-x-5"></span>
            </label>
            @error('isActive') <p class="field-error -mt-3">{{ $message }}</p> @enderror

            <div class="flex items-center justify-between gap-3 border-t border-line pt-4">
                @if ($topic)
                    <button type="button" wire:click="delete" wire:confirm="Remove this topic and all its answers?" class="btn-danger"><x-icon name="trash" class="h-4 w-4" /> Remove</button>
                @else
                    <span></span>
                @endif
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="save">{{ $topic ? 'Save topic' : 'Add topic' }}</button>
            </div>
        </form>

        <section class="xl:col-span-3">
            <div class="mb-2 flex items-center justify-between px-1">
                <h2 class="text-lg font-bold tracking-tight">Answers</h2>
                @if ($topic)
                    <a href="{{ route('help.articles.create', $topic->id) }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New answer</a>
                @endif
            </div>
            <div class="card overflow-hidden">
                @if (! $topic)
                    <x-empty-state icon="chat" title="Save the topic first" description="Then add the questions people ask and their answers." />
                @elseif ($topic->articles->isEmpty())
                    <x-empty-state icon="chat" title="No answers yet" description="Write the first question and answer for this topic.">
                        <a href="{{ route('help.articles.create', $topic->id) }}" wire:navigate class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> New answer</a>
                    </x-empty-state>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($topic->articles as $article)
                            @php
                                $s = $stats[$article->id];
                                $answered = $s['helpful'] + $s['not_helpful'];
                            @endphp
                            <li wire:key="article-{{ $article->id }}">
                                <a href="{{ route('help.articles.edit', $article->id) }}" wire:navigate class="flex items-start gap-4 px-5 py-3.5 hover:bg-canvas">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold">{{ $article->question('en') }}</p>
                                        @if ($article->question_id && $article->question_id !== $article->question_en)
                                            <p class="text-sm text-ink-muted">{{ $article->question_id }}</p>
                                        @endif
                                        <p class="mt-1 text-xs text-ink-muted">
                                            {{ $s['viewed'] }} read · {{ $answered ? round($s['helpful'] / $answered * 100).'% helped' : 'no feedback yet' }}
                                            @if ($s['escalated']) · <span class="font-semibold text-warning">{{ $s['escalated'] }} to call center</span> @endif
                                            · last 30 days
                                        </p>
                                    </div>
                                    <x-status-badge :status="$article->is_active ? 'Active' : 'Off'" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
</div>
