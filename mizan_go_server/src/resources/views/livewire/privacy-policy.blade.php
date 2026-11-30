<div>
    <x-page-header title="Privacy Policy" description="Shown in the app from My Profile and the login screen, and on the web for the app stores. People see the language they picked, or the other one when it is empty.">
        <x-slot:actions>
            <a href="{{ route('privacy.show') }}" target="_blank" rel="noopener" class="btn-ghost"><x-icon name="external" class="h-4 w-4" /> Open web page</a>
        </x-slot:actions>
    </x-page-header>

    @if ($policy['draft'])
        <div class="card mb-5 flex items-start gap-3 border-warning/30 bg-warning/5 p-4 text-sm">
            <x-icon name="alert" class="mt-0.5 h-4 w-4 shrink-0 text-warning" />
            <p>This is a draft written from what the app collects. Have it reviewed, then save to publish it with today's date.</p>
        </div>
    @else
        <p class="mb-5 text-sm text-ink-muted">Last saved {{ $policy['updated_at']?->timezone(config('push.timezone'))->format('j M Y, H:i') }}@if ($policy['editor']) by {{ $policy['editor'] }}@endif.</p>
    @endif

    <form wire:submit="save" class="space-y-5">
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            @foreach (['Id' => 'Indonesian', 'En' => 'English'] as $suffix => $language)
                <section wire:key="lang-{{ $suffix }}" class="card space-y-3 p-5">
                    <h2 class="font-semibold">{{ $language }}</h2>
                    {{-- Trix keeps its own DOM, so Livewire must not redraw it --}}
                    <div wire:ignore>
                        <input id="p-{{ $suffix }}" type="hidden" value="{{ $suffix === 'En' ? $bodyEn : $bodyId }}">
                        <trix-editor input="p-{{ $suffix }}" class="trix-content"
                                     x-data x-on:trix-change="$wire.body{{ $suffix }} = $event.target.value"></trix-editor>
                    </div>
                    @error("body$suffix") <p class="field-error">{{ $message }}</p> @enderror
                </section>
            @endforeach
        </div>
        <div class="flex justify-end">
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="save"><x-icon name="save" class="h-4 w-4" /> Save and publish</button>
        </div>
    </form>
</div>
