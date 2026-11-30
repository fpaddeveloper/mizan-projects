<div>
    <x-page-header :title="$event ? ($themeId ? 'Edit Event' : 'New Event') : $presetCase->label().' on the login screen'"
                   :description="$event ? 'Between its dates this look replaces the time of day on the login screen.' : 'Shown every day from '.$presetCase->hours().' (phone time). Leave a field empty to keep the built-in one.'">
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
                    <p class="text-xs text-ink-muted">Empty fields use the built-in value, shown as the placeholder.</p>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    @if ($event)
                        <div class="sm:col-span-2">
                            <label for="tname" class="field-label">Name <span class="text-danger">*</span></label>
                            <input id="tname" wire:model="name" maxlength="120" class="field" placeholder="e.g. Hari Pahlawan 2026">
                            <p class="field-hint">Only shown here in the admin.</p>
                            @error('name') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <div class="flex items-end justify-between gap-3">
                                <label for="tart" class="field-label">Template</label>
                                <a href="{{ route('login-screen.templates.create') }}" wire:navigate class="mb-1.5 text-xs font-semibold text-primary hover:underline">+ New template</a>
                            </div>
                            <select id="tart" wire:model.live="art" class="field">
                                <optgroup label="Drawn by the app">
                                    @foreach ($builtIn as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </optgroup>
                                @if ($templates->isNotEmpty())
                                    <optgroup label="Your templates">
                                        @foreach ($templates as $id => $label)
                                            <option value="template:{{ $id }}">{{ $label }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                            <p class="field-hint">{{ $chosenTemplate ? 'Your template: its illustration, colors and text are used where the fields below are empty.' : 'Drawn by the app, so it stays sharp on every phone. For a day not in the list (Hari Pahlawan, HUT RI...), make a template once and pick it every year.' }}</p>
                            @error('art') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="sm:col-span-2">
                        <label for="thead" class="field-label">Greeting</label>
                        <textarea id="thead" wire:model.live.debounce.300ms="headline" rows="2" maxlength="60" class="field" placeholder="{{ $fallback['headline'] }}"></textarea>
                        <p class="field-hint">Big text, two short lines read best. Press Enter for a new line.</p>
                        @error('headline') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="tmsg" class="field-label">Message</label>
                        <input id="tmsg" wire:model.live.debounce.300ms="message" maxlength="120" class="field" placeholder="{{ $fallback['message'] }}">
                        @error('message') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tlabel" class="field-label">Date row label</label>
                        <input id="tlabel" wire:model.live.debounce.300ms="dateLabel" maxlength="20" class="field uppercase" placeholder="{{ $fallback['dateLabel'] }}">
                        <p class="field-hint">Right column under the message; the left one is always today.</p>
                        @error('dateLabel') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tvalue" class="field-label">Date row value</label>
                        <input id="tvalue" wire:model.live.debounce.300ms="dateValue" maxlength="40" class="field" placeholder="{{ $fallback['dateValue'] }}">
                        <p class="field-hint">Empty: the app works it out every day.</p>
                        @error('dateValue') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="tbg" class="field-label">Background color</label>
                        <div class="flex gap-2">
                            <input type="color" wire:model.live="background" value="{{ $background ?: $fallback['background'] }}" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-line bg-surface p-1">
                            <input id="tbg" wire:model.live.debounce.300ms="background" maxlength="7" class="field" placeholder="{{ $fallback['background'] }}">
                        </div>
                        <p class="field-hint">Text turns white or navy by itself to stay readable.</p>
                        @error('background') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="taccent" class="field-label">Accent color</label>
                        <div class="flex gap-2">
                            <input type="color" wire:model.live="accent" value="{{ $accent ?: $fallback['accent'] }}" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-line bg-surface p-1">
                            <input id="taccent" wire:model.live.debounce.300ms="accent" maxlength="7" class="field" placeholder="{{ $fallback['accent'] }}">
                        </div>
                        <p class="field-hint">The arrow on the navy Log in button.</p>
                        @error('accent') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <p class="field-label">{{ $chosenTemplate ? 'Different illustration for this event' : 'Own illustration' }}</p>
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-line p-3 text-sm text-ink-muted hover:bg-canvas">
                            <x-icon name="image" class="h-4 w-4" />
                            <span>{{ $hero ? 'New image picked' : ($currentHero && ! $removeHero ? 'Replace the uploaded image' : 'Upload an image, about 1080 × 1160') }}</span>
                            <input type="file" wire:model="hero" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <p class="field-hint"><span wire:loading wire:target="hero" class="text-primary">Uploading... </span>Covers the top of the screen from the right. Keep the left half calm, the greeting sits there.</p>
                        @if ($currentHero && ! $hero)
                            <label class="mt-2 flex items-center gap-2 text-sm text-ink-muted">
                                <input type="checkbox" wire:model.live="removeHero" class="h-4 w-4 accent-primary"> Use the drawn illustration again
                            </label>
                        @endif
                        @error('hero') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>
        </div>

        <div class="space-y-5 lg:col-span-1">
            <div class="space-y-5 lg:sticky lg:top-6">
                <section class="card p-5">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-ink-faint">In the app</p>
                    @include('livewire.login-screen.preview', ['p' => $preview, 'preset' => $presetCase->value])
                </section>

                <section class="card space-y-4 p-5">
                    @if ($event)
                        <div>
                            <label for="tstart" class="field-label">Starts</label>
                            <input id="tstart" type="datetime-local" wire:model.live="startsAt" class="field">
                            @error('startsAt') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="tend" class="field-label">Ends</label>
                            <input id="tend" type="datetime-local" wire:model="endsAt" class="field">
                            <p class="field-hint">Western Indonesia Time (WIB). Phones pick it up up to 45 days ahead, so it switches on time even offline.</p>
                            @error('endsAt') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <label class="flex items-start gap-2 text-sm">
                            <input type="checkbox" wire:model="active" class="mt-0.5 h-4 w-4 accent-primary">
                            <span>Show in the app<span class="block text-xs text-ink-muted">Untick to hide it without deleting it. It stays here, ready to turn back on.</span></span>
                        </label>
                    @endif
                    <button class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="save,hero">
                        <x-icon name="save" class="h-4 w-4" /> {{ $themeId ? 'Save changes' : ($event ? 'Create event' : 'Save') }}
                    </button>
                    @if ($themeId)
                        <button type="button" wire:click="delete"
                                wire:confirm="{{ $event ? 'Delete this event? The login screen goes back to the time of day.' : 'Go back to the built-in look for '.$presetCase->label().'?' }}"
                                class="btn-ghost w-full justify-center text-danger"><x-icon name="trash" class="h-4 w-4" /> {{ $event ? 'Delete' : 'Use the built-in look' }}</button>
                    @endif
                </section>
            </div>
        </div>
    </form>
</div>
