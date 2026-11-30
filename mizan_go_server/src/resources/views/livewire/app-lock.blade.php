<div>
    <x-page-header title="App Lock" description="Stop the MIZAN app for maintenance, or make people update before they can use it. The admin console is not affected." />

    <x-flash />

    <form wire:submit="save" class="grid grid-cols-1 items-start gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            <section class="card overflow-hidden">
                <div class="flex items-center justify-between gap-4 px-5 py-4 {{ $maintenance ? 'bg-navy text-white' : '' }}">
                    <div>
                        <h2 class="text-lg font-bold tracking-tight">Maintenance</h2>
                        <p class="text-sm {{ $maintenance ? 'text-on-dark' : 'text-ink-muted' }}">{{ $maintenance ? 'The app shows the maintenance screen and the API refuses requests.' : 'The app works normally.' }}</p>
                    </div>
                    <label class="flex shrink-0 cursor-pointer items-center gap-3">
                        <span class="text-sm font-semibold {{ $maintenance ? 'text-gold' : 'text-ink-muted' }}">{{ $maintenance ? 'On' : 'Off' }}</span>
                        <input type="checkbox" wire:model.live="maintenance" class="peer sr-only">
                        <span class="relative h-7 w-12 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-6 after:w-6 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-gold peer-checked:after:translate-x-5"></span>
                    </label>
                </div>
                <div class="grid grid-cols-1 gap-4 border-t border-line p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="mmsg" class="field-label">Message in the app</label>
                        <textarea id="mmsg" wire:model.live.debounce.400ms="maintenanceMessage" rows="2" class="field" placeholder="We're improving MIZAN. It'll be back soon."></textarea>
                        @error('maintenanceMessage') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="mend" class="field-label">Expected back (WIB)</label>
                        <input id="mend" type="datetime-local" wire:model.live="endsAt" class="field">
                        <p class="field-hint">Shown to people. Maintenance doesn't end by itself.</p>
                        @error('endsAt') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex cursor-pointer items-center justify-between gap-4 self-start rounded-xl border border-line px-3.5 py-2.5 sm:mt-6">
                        <span>
                            <span class="block text-sm font-medium">Let admins in</span>
                            <span class="block text-xs text-ink-muted">Admins can check the app before everyone else.</span>
                        </span>
                        <input type="checkbox" wire:model="allowAdmins" class="peer sr-only">
                        <span class="relative h-6 w-11 shrink-0 rounded-full bg-line transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:bg-primary peer-checked:after:translate-x-5"></span>
                    </label>
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-4">
                    <h2 class="text-lg font-bold tracking-tight">App versions</h2>
                    <p class="text-sm text-ink-muted">Older than the minimum: the app is locked until it's updated. Older than the latest: people are asked once to update, and can skip.</p>
                </div>
                <div class="grid grid-cols-1 divide-y divide-line lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                    @foreach ($labels as $key => $label)
                        <div wire:key="platform-{{ $key }}" class="space-y-4 p-5">
                            <h3 class="font-semibold">{{ $label }}</h3>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="{{ $key }}-min" class="field-label">Minimum</label>
                                    <input id="{{ $key }}-min" wire:model="platforms.{{ $key }}.min_version" class="field" placeholder="1.0.0" inputmode="decimal">
                                    @error("platforms.$key.min_version") <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="{{ $key }}-latest" class="field-label">Latest</label>
                                    <input id="{{ $key }}-latest" wire:model="platforms.{{ $key }}.latest_version" class="field" placeholder="1.2.0" inputmode="decimal">
                                    @error("platforms.$key.latest_version") <p class="field-error">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div>
                                <label for="{{ $key }}-store" class="field-label">Update link</label>
                                <input id="{{ $key }}-store" wire:model="platforms.{{ $key }}.store_url" class="field" placeholder="https://" inputmode="url">
                                <p class="mt-1 text-xs text-ink-muted">Any https link: the store, an internal distribution page or a download page.</p>
                                @error("platforms.$key.store_url") <p class="field-error">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="border-t border-line p-5">
                    <label for="umsg" class="field-label">Update message</label>
                    <textarea id="umsg" wire:model.live.debounce.400ms="updateMessage" rows="2" class="field" placeholder="This version has new features and fixes."></textarea>
                    @error('updateMessage') <p class="field-error">{{ $message }}</p> @enderror
                </div>
            </section>

            <div class="flex items-center justify-end gap-3">
                @if ($last)
                    <p class="mr-auto text-xs text-ink-muted">Last saved {{ $last->updated_at?->timezone(\App\Livewire\AppLock::TIMEZONE)->format('j M Y, H:i') }} WIB{{ $last->editor ? ' by '.$last->editor->name : '' }}</p>
                @endif
                <button class="btn-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
            </div>
        </div>

        <aside class="space-y-3 xl:sticky xl:top-6">
            <p class="px-1 text-sm font-semibold text-ink-muted">In the app</p>
            <div class="rounded-card bg-navy p-6 text-white shadow-card">
                @if ($maintenance)
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-gold text-gold-ink"><x-icon name="clock" class="h-6 w-6" /></span>
                    <p class="mt-5 text-2xl font-bold tracking-tight">Under maintenance</p>
                    <p class="mt-2 text-sm leading-relaxed text-on-dark">{{ $maintenanceMessage ?: "We're improving MIZAN. Please try again later." }}</p>
                    @if ($endsAt)
                        <p class="mt-4 text-sm font-semibold text-gold">Back around {{ \Illuminate\Support\Carbon::parse($endsAt)->format('j M, H:i') }} WIB</p>
                    @endif
                    <span class="mt-6 flex justify-center rounded-full bg-surface py-2.5 text-sm font-semibold text-navy">Try again</span>
                @else
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-primary"><x-icon name="download" class="h-6 w-6" /></span>
                    <p class="mt-5 text-2xl font-bold tracking-tight">Update required</p>
                    <p class="mt-2 text-sm leading-relaxed text-on-dark">{{ $updateMessage ?: 'A newer version of MIZAN is needed to continue.' }}</p>
                    <span class="mt-6 flex justify-center rounded-full bg-surface py-2.5 text-sm font-semibold text-navy">Update now</span>
                @endif
            </div>
            <p class="px-1 text-xs text-ink-muted">{{ $maintenance ? 'Everyone sees this until you turn maintenance off.' : 'Shown when the app is older than the minimum version.' }}</p>
        </aside>
    </form>
</div>
