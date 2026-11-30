<div>
    <x-page-header :title="$articleId ? 'Edit answer' : 'New answer'" :description="'Topic: '.$topic->name('en').'. Write it the way people ask it; the app shows the language each person picked, or the other one when a field is empty.'">
        <x-slot:actions>
            <a href="{{ route('help.topics.edit', $topic->id) }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> {{ $topic->name('en') }}</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="space-y-5">
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            @foreach (['En' => 'English', 'Id' => 'Indonesian'] as $suffix => $language)
                <section wire:key="lang-{{ $suffix }}" class="card space-y-4 p-5">
                    <h2 class="font-semibold">{{ $language }}</h2>
                    <div>
                        <label for="q-{{ $suffix }}" class="field-label">Question</label>
                        <input id="q-{{ $suffix }}" wire:model="question{{ $suffix }}" maxlength="200" class="field"
                               placeholder="{{ $suffix === 'En' ? 'I forgot my password. What now?' : 'Saya lupa password. Bagaimana?' }}">
                        @error("question$suffix") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <p class="field-label">Answer</p>
                        {{-- Trix keeps its own DOM, so Livewire must not redraw it --}}
                        <div wire:ignore>
                            <input id="a-{{ $suffix }}" type="hidden" value="{{ $suffix === 'En' ? $answerEn : $answerId }}">
                            <trix-editor input="a-{{ $suffix }}" class="trix-content"
                                         x-data x-on:trix-change="$wire.answer{{ $suffix }} = $event.target.value"></trix-editor>
                        </div>
                        @error("answer$suffix") <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </section>
            @endforeach
        </div>

        <section class="card grid grid-cols-1 gap-4 p-5 sm:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="keywords" class="field-label">Search words</label>
                <input id="keywords" wire:model="keywords" maxlength="300" class="field" placeholder="password reset lupa sandi login">
                <p class="field-hint">Other words people might type, in either language. The question is searched too.</p>
                @error('keywords') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="order" class="field-label">Order</label>
                <input id="order" type="number" min="0" wire:model="sortOrder" class="field">
                @error('sortOrder') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <label class="flex cursor-pointer items-center justify-between gap-4 self-end rounded-xl border border-line px-3.5 py-2.5">
                <span class="text-sm font-medium">Active</span>
                <input type="checkbox" wire:model="isActive" class="peer sr-only">
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-primary peer-checked:after:translate-x-5"></span>
            </label>
        </section>

        <div class="flex items-center justify-between gap-3">
            @if ($articleId)
                <button type="button" wire:click="delete" wire:confirm="Remove this answer?" class="btn-danger"><x-icon name="trash" class="h-4 w-4" /> Remove</button>
            @else
                <span></span>
            @endif
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="save">Save answer</button>
        </div>
    </form>
</div>
