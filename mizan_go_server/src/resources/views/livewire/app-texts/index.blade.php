<div>
    <x-page-header title="App Texts" description="Every text in the app, per language. A text set here replaces the app's own the next time the app opens; empty a field to give the app its own text back.">
        <x-slot:actions>
            @if ($total > 0)
                <button type="button" wire:click="download" class="btn-ghost"><x-icon name="download" class="h-4 w-4" /> Download .arb</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card mb-5 flex flex-wrap items-center justify-between gap-2 overflow-hidden">
        <div class="tab-bar flex-1 border-b-0" role="tablist" aria-label="Languages">
            @foreach ($languages as $l)
                <x-tab wire:key="lang-{{ $l['code'] }}" :active="$l['code'] === $locale" wire:click="pick('{{ $l['code'] }}')">
                    {{ $l['name'] }} <span class="tab-count uppercase">{{ $l['code'] }}</span>
                </x-tab>
            @endforeach
        </div>
        <form wire:submit="addLanguage" class="flex flex-wrap items-start gap-2 p-2">
            <div>
                <label for="new-code" class="sr-only">Language code</label>
                <input id="new-code" wire:model="newCode" maxlength="3" placeholder="Code, e.g. ms" class="field w-28">
                @error('newCode') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="new-name" class="sr-only">Language name</label>
                <input id="new-name" wire:model="newName" maxlength="50" placeholder="Its own name, e.g. Bahasa Melayu" class="field w-60">
                @error('newName') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-secondary" wire:loading.attr="disabled" wire:target="addLanguage"><x-icon name="plus" class="h-4 w-4" /> Language</button>
        </form>
    </div>

    @if ($total === 0)
        <div class="card mb-5">
            <x-empty-state icon="list-check" title="The app's texts are not here yet" description="Pick English and upload the app's app_en.arb as its own texts, then app_id.arb for Indonesian. They come from lib/l10n in the app's code." />
        </div>
    @endif

    <form wire:submit="import" class="card mb-5 p-5">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="font-semibold">Upload .arb for {{ $language['name'] ?? $locale }}</h2>
            <label class="btn-ghost cursor-pointer">
                <x-icon name="list-check" class="h-4 w-4" />
                {{ $file ? 'Change file' : 'Choose file' }}
                <input type="file" wire:model="file" accept=".arb,.json,application/json" class="sr-only">
            </label>
            <span wire:loading wire:target="file" class="text-xs text-primary">Uploading...</span>
            @if ($file)
                <span class="truncate text-xs text-ink-muted">{{ $file->getClientOriginalName() }}</span>
                <button type="submit" wire:key="import-ready" class="btn-primary ml-auto" wire:loading.attr="disabled" wire:target="import, file">Import</button>
            @else
                <button type="button" wire:key="import-empty" class="btn-primary ml-auto" disabled>Import</button>
            @endif
        </div>
        @error('file') <p class="field-error">{{ $message }}</p> @enderror
        <label class="mt-3 flex items-start gap-2 text-sm">
            <input type="checkbox" wire:model="asBase" class="mt-0.5 h-4 w-4 accent-primary">
            <span>
                These are the app's own texts, from its code
                <span class="block text-xs text-ink-muted">Leave it off for a translation: texts that differ from the app's own are set, the same ones are left to the app.</span>
            </span>
        </label>
    </form>

    @if ($total > 0)
        <div class="card overflow-hidden">
            <div class="toolbar">
                <div class="relative w-full sm:w-72">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-faint" />
                    <label for="tsearch" class="sr-only">Find a text</label>
                    <input id="tsearch" type="search" wire:model.live.debounce.300ms="search" class="field pl-9" placeholder="Find a text or key">
                </div>
                <label for="tshow" class="sr-only">Show</label>
                <select id="tshow" wire:model.live="show" class="field w-auto">
                    <option value="all">All texts</option>
                    <option value="set">Set here ({{ $setCount }})</option>
                    @unless ($isEnglish)
                        <option value="missing">Not translated yet</option>
                    @endunless
                </select>
                <span class="text-xs text-ink-muted">{{ $found }} of {{ $total }}</span>
                @unless ($isEnglish)
                    <button type="button" wire:click="removeLanguage" wire:confirm="Remove {{ $language['name'] ?? $locale }} and the texts set for it?"
                            class="btn-ghost ml-auto px-3 py-1.5 text-xs text-danger"><x-icon name="trash" class="h-3.5 w-3.5" /> Remove {{ $language['name'] ?? $locale }}</button>
                @endunless
            </div>

            @unless ($hasOwn)
                <p class="border-b border-line bg-primary-soft px-5 py-2 text-xs text-ink-muted">
                    The app has no {{ $language['name'] ?? $locale }} texts of its own: what is not set here shows in English. People can pick this language in the app once the app opens again.
                </p>
            @endunless

            <div class="divide-y divide-line">
                @forelse ($rows as $t)
                    @php($mine = $set[$t->key] ?? null)
                    <div wire:key="t-{{ $locale }}-{{ $t->key }}" class="grid gap-3 px-5 py-3 lg:grid-cols-2">
                        <div class="min-w-0">
                            <p class="text-xs font-medium text-ink-faint">{{ $t->key }}</p>
                            <p class="mt-0.5 whitespace-pre-line text-sm">{{ $t->text }}</p>
                            @if (! $isEnglish && $own->has($t->key))
                                <p class="mt-1 whitespace-pre-line text-sm text-ink-muted"><span class="text-xs font-semibold uppercase">{{ $locale }}</span> {{ $own[$t->key] }}</p>
                            @endif
                            @if ($t->description)
                                <p class="mt-1 text-xs text-ink-faint">{{ $t->description }}</p>
                            @endif
                        </div>
                        <div>
                            <label class="sr-only" for="e-{{ $t->key }}">{{ $t->key }} in {{ $language['name'] ?? $locale }}</label>
                            <textarea id="e-{{ $t->key }}" wire:model.blur="edits.{{ $t->key }}" rows="{{ min(4, max(1, (int) ceil(mb_strlen($t->text) / 60))) }}"
                                      placeholder="{{ $isEnglish || $own->has($t->key) ? 'App\'s own text' : 'English shows until set' }}" class="field"></textarea>
                            @error("edits.{$t->key}")
                                <p class="field-error">{{ $message }}</p>
                            @else
                                @if ($mine)
                                    <p class="mt-1 text-xs text-ink-faint">Set by {{ $mine->editor?->name ?? 'an import' }} · {{ $mine->updated_at->format('j M Y H:i') }}</p>
                                @endif
                            @enderror
                        </div>
                    </div>
                @empty
                    <x-empty-state icon="search" title="No texts found" description="Try another word or show all texts." />
                @endforelse
            </div>

            @if ($pages > 1)
                <nav class="flex items-center justify-between gap-3 border-t border-line px-4 py-2.5" aria-label="Pagination">
                    <p class="text-sm text-ink-muted">Page <span class="font-semibold text-ink">{{ $page }}</span> of <span class="font-semibold text-ink">{{ $pages }}</span></p>
                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="goTo({{ $page - 1 }})" @disabled($page <= 1)
                                class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-ink-muted hover:bg-canvas disabled:opacity-40" aria-label="Previous">
                            <x-icon name="chevron-left" class="h-4 w-4" />
                        </button>
                        @foreach (range(max(1, $page - 2), min($pages, $page + 2)) as $n)
                            <button type="button" wire:click="goTo({{ $n }})"
                                    class="h-8 min-w-8 rounded-full px-2 text-sm font-semibold {{ $n === $page ? 'bg-navy text-white' : 'text-ink-muted hover:bg-canvas' }}">{{ $n }}</button>
                        @endforeach
                        <button type="button" wire:click="goTo({{ $page + 1 }})" @disabled($page >= $pages)
                                class="flex h-8 w-8 items-center justify-center rounded-full border border-line text-ink-muted hover:bg-canvas disabled:opacity-40" aria-label="Next">
                            <x-icon name="chevron-right" class="h-4 w-4" />
                        </button>
                    </div>
                </nav>
            @endif
        </div>
    @endif
</div>
