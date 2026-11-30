<div>
    <x-page-header :title="$templateId ? 'Edit Template' : 'New Template'" description="A look for a day the app has no drawing for, like Hari Pahlawan or HUT RI. Events pick it, so you can use it again every year without updating the app.">
        <x-slot:actions>
            <a href="{{ route('login-screen.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Back</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <form wire:submit="save" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Look</h2>
                    <p class="text-xs text-ink-muted">An event can still change the text or colors for one year.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="pname" class="field-label">Name <span class="text-danger">*</span></label>
                        <input id="pname" wire:model="name" maxlength="120" class="field" placeholder="e.g. Hari Pahlawan">
                        @error('name') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <p class="field-label">Illustration</p>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-line p-3 text-sm text-ink-muted hover:bg-canvas">
                            <x-icon name="image" class="h-4 w-4" />
                            <span>{{ $hero ? 'New image picked' : ($currentHero && ! $removeHero ? 'Replace the image' : 'Upload an image, about 1080 × 1160') }}</span>
                            <input type="file" wire:model="hero" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <p class="field-hint"><span wire:loading wire:target="hero" class="text-primary">Uploading... </span>Covers the top of the screen from the right, behind the greeting. Put the drawing on the right half and keep the left calm. Without an image the background color shows.</p>
                        @if ($currentHero && ! $hero)
                            <label class="mt-2 flex items-center gap-2 text-sm text-ink-muted">
                                <input type="checkbox" wire:model.live="removeHero" class="h-4 w-4 accent-primary"> No image, only the color
                            </label>
                        @endif
                        @error('hero') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="phead" class="field-label">Greeting <span class="text-danger">*</span></label>
                        <textarea id="phead" wire:model.live.debounce.300ms="headline" rows="2" maxlength="60" class="field" placeholder="Selamat Hari&#10;Pahlawan."></textarea>
                        <p class="field-hint">Big text, two short lines read best. Press Enter for a new line.</p>
                        @error('headline') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="pmsg" class="field-label">Message</label>
                        <input id="pmsg" wire:model.live.debounce.300ms="message" maxlength="120" class="field" placeholder="e.g. Terima kasih para pahlawan bangsa.">
                        @error('message') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="pbg" class="field-label">Background color <span class="text-danger">*</span></label>
                        <div class="flex gap-2">
                            <input type="color" wire:model.live="background" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-line bg-surface p-1">
                            <input id="pbg" wire:model.live.debounce.300ms="background" maxlength="7" class="field">
                        </div>
                        <p class="field-hint">Use the main color of the illustration. Text turns white or navy by itself.</p>
                        @error('background') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="paccent" class="field-label">Accent color <span class="text-danger">*</span></label>
                        <div class="flex gap-2">
                            <input type="color" wire:model.live="accent" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-line bg-surface p-1">
                            <input id="paccent" wire:model.live.debounce.300ms="accent" maxlength="7" class="field">
                        </div>
                        <p class="field-hint">The arrow on the navy Log in button.</p>
                        @error('accent') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="plabel" class="field-label">Date row label</label>
                        <input id="plabel" wire:model.live.debounce.300ms="dateLabel" maxlength="20" class="field uppercase" placeholder="HIJRI">
                        <p class="field-hint">Empty shows the Hijri date. Each event can set its own value, e.g. "Ke-81".</p>
                        @error('dateLabel') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-5 lg:col-span-1">
            <div class="space-y-5 lg:sticky lg:top-6">
                <section class="card p-5">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-ink-faint">In the app</p>
                    @include('livewire.login-screen.preview', ['p' => $preview, 'preset' => 'plain'])
                </section>
                <section class="card space-y-3 p-5">
                    <button class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="save,hero">
                        <x-icon name="save" class="h-4 w-4" /> {{ $templateId ? 'Save changes' : 'Create template' }}
                    </button>
                    @if ($templateId)
                        @if ($usedBy > 0)
                            <p class="text-center text-xs text-ink-muted">Used by {{ $usedBy }} {{ $usedBy === 1 ? 'event' : 'events' }}. Changes show there too.</p>
                        @else
                            <button type="button" wire:click="delete" wire:confirm="Delete the template &quot;{{ $name }}&quot;?"
                                    class="btn-ghost w-full justify-center text-danger"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                        @endif
                        @error('delete') <p class="field-error text-center">{{ $message }}</p> @enderror
                    @endif
                </section>
            </div>
        </div>
    </form>
</div>
