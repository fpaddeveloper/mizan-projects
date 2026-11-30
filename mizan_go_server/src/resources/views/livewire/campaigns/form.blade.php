<div>
    <x-page-header :title="$campaignId ? 'Edit Campaign' : 'New Campaign'" description="Follow the campaign design guide: 1080 × 1350 popup, 1080 × 450 banner, no buttons drawn in the artwork.">
        <x-slot:actions>
            <a href="{{ route('campaigns.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Back</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <form wire:submit="save" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Artwork</h2>
                    <p class="text-xs text-ink-muted">JPEG, PNG or WebP. The server redraws it as a JPEG.</p>
                </div>
                <div class="grid grid-cols-1 gap-5 p-5 sm:grid-cols-2">
                    <div>
                        <p class="field-label">Banner on Home <span class="text-danger">*</span></p>
                        <label class="flex aspect-[12/5] cursor-pointer items-center justify-center overflow-hidden rounded-xl border border-dashed border-line text-sm text-ink-muted hover:bg-canvas" style="background: {{ $bannerPreview ? $bgColor : '' }}">
                            @if ($bannerPreview)
                                <img src="{{ $bannerPreview }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="flex items-center gap-2"><x-icon name="image" class="h-4 w-4" /> 1080 × 450</span>
                            @endif
                            <input type="file" wire:model="banner" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <p class="field-hint"><span wire:loading wire:target="banner" class="text-primary">Uploading... </span>12:5. Text inside the left 600 px, nothing in the corners.</p>
                        @error('banner') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <p class="field-label">Popup when the app opens</p>
                        <label class="mx-auto flex aspect-[4/5] max-w-56 cursor-pointer items-center justify-center overflow-hidden rounded-xl border border-dashed border-line text-sm text-ink-muted hover:bg-canvas" style="background: {{ $popupPreview ? $bgColor : '' }}">
                            @if ($popupPreview)
                                <img src="{{ $popupPreview }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="flex items-center gap-2 text-center"><x-icon name="image" class="h-4 w-4" /> 1080 × 1350<br>optional</span>
                            @endif
                            <input type="file" wire:model="popup" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        <p class="field-hint text-center"><span wire:loading wire:target="popup" class="text-primary">Uploading... </span>4:5. Shown once per person.</p>
                        @if ($currentPopup && ! $popup)
                            <label class="mt-2 flex items-center justify-center gap-2 text-sm text-ink-muted">
                                <input type="checkbox" wire:model.live="removePopup" class="h-4 w-4 accent-primary"> Banner only, no popup
                            </label>
                        @endif
                        @error('popup') <p class="field-error text-center">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Details</h2>
                </div>
                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="ctitle" class="field-label">Name <span class="text-danger">*</span></label>
                        <input id="ctitle" wire:model="title" maxlength="120" class="field" placeholder="e.g. Race Top Champions Desember 2026">
                        <p class="field-hint">Only shown here in the admin.</p>
                        @error('title') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="calt" class="field-label">Description for screen readers <span class="text-danger">*</span></label>
                        <input id="calt" wire:model="altText" maxlength="160" class="field" placeholder="e.g. Race season 2026: rebut posisi Top Champions">
                        @error('altText') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ccta" class="field-label">Popup button <span class="text-danger">*</span></label>
                        <input id="ccta" wire:model.live.debounce.300ms="ctaLabel" maxlength="24" class="field" placeholder="e.g. Buka Race">
                        <p class="field-hint">Up to 18 characters reads best.</p>
                        @error('ctaLabel') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ccolor" class="field-label">Background color</label>
                        <div class="flex gap-2">
                            <input type="color" wire:model.live="bgColor" class="h-10 w-12 shrink-0 cursor-pointer rounded-lg border border-line bg-surface p-1">
                            <input id="ccolor" wire:model.live.debounce.300ms="bgColor" maxlength="7" class="field">
                        </div>
                        <p class="field-hint">Main color of the artwork, shown while it loads.</p>
                        @error('bgColor') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ctarget" class="field-label">When tapped, open</label>
                        <select id="ctarget" wire:model.live="target" class="field">
                            @foreach ($targets as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($target === 'link')
                        <div>
                            <label for="clink" class="field-label">Website <span class="text-danger">*</span></label>
                            <input id="clink" type="url" wire:model="linkUrl" maxlength="2048" class="field" placeholder="https://">
                            <p class="field-hint">Opens outside the app after people confirm.</p>
                            @error('linkUrl') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @if ($target === 'page')
                        <div class="sm:col-span-2">
                            <p class="field-label">Page <span class="text-danger">*</span></p>
                            {{-- Trix keeps its own DOM, so Livewire must not redraw it --}}
                            <div wire:ignore>
                                <input id="cbody" type="hidden" value="{{ $body }}">
                                <trix-editor input="cbody" class="trix-content"
                                             x-data x-on:trix-change="$wire.body = $event.target.value"></trix-editor>
                            </div>
                            <p class="field-hint">Opens full screen in the app. Headings, bold, italic, lists, quotes, stat boxes and links. In stat boxes write one "Label: Value" per line, like Aset: 18 M. Links open outside the app after people confirm.</p>
                            @error('body') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <div class="flex flex-wrap items-end justify-between gap-2">
                                <div>
                                    <p class="field-label mb-0">Values</p>
                                    <p class="field-hint mt-0">Write a name in curly braces in the page, like <span class="code-tag">{aset}</span>, and set its value here. Change a number without touching the text.</p>
                                </div>
                                <button type="button" wire:click="pickUpValues" class="btn-ghost text-xs">
                                    <x-icon name="search" class="h-3.5 w-3.5" /> Find names in the page
                                </button>
                            </div>
                            <div class="mt-3 space-y-2">
                                @foreach ($values as $i => $row)
                                    <div wire:key="value-{{ $i }}" class="flex items-start gap-2">
                                        <div class="relative w-2/5 shrink-0">
                                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center font-mono text-sm text-ink-faint">{</span>
                                            <input type="text" wire:model="values.{{ $i }}.name" maxlength="40" class="field pl-6 pr-6 font-mono" placeholder="aset" aria-label="Name">
                                            <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center font-mono text-sm text-ink-faint">}</span>
                                        </div>
                                        <input type="text" wire:model="values.{{ $i }}.value" maxlength="200" class="field" placeholder="18 M" aria-label="Value">
                                        <button type="button" wire:click="removeValue({{ $i }})" class="btn-ghost shrink-0 px-2.5" title="Remove">
                                            <x-icon name="trash" class="h-4 w-4" />
                                        </button>
                                    </div>
                                    @error("values.$i.name") <p class="field-error">{{ $message }}</p> @enderror
                                    @error("values.$i.value") <p class="field-error">{{ $message }}</p> @enderror
                                @endforeach
                            </div>
                            <button type="button" wire:click="addValue" class="btn-secondary mt-2 text-xs">
                                <x-icon name="plus" class="h-3.5 w-3.5" /> Add value
                            </button>
                            @error('values') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    @if ($target === 'dashboard')
                        <div>
                            <label for="cdash" class="field-label">Dashboard</label>
                            <x-dashboard-picker :dashboards="$dashboards" model="dashboardId" numeric placeholder="Dashboard list" id="cdash" />
                            @error('dashboardId') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Who sees it</h2>
                    <p class="text-xs text-ink-muted">Anyone who matches at least one choice sees it. Only active users.</p>
                </div>
                <div class="space-y-4 p-5">
                    @include('livewire.partials.audience-picker', ['everyoneHint' => 'All active employees.'])
                </div>
            </section>
        </div>

        <div class="space-y-5 lg:col-span-1">
            <div class="space-y-5 lg:sticky lg:top-6">
                <section class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-faint">In the app</p>
                    <div class="mt-3 rounded-2xl bg-navy-bg/80 p-5">
                        <div class="mx-auto max-w-56 overflow-hidden rounded-2xl bg-surface shadow-lg">
                            <div class="aspect-[4/5]" style="background: {{ $bgColor }}">
                                @if ($popupPreview)
                                    <img src="{{ $popupPreview }}" alt="" class="h-full w-full object-cover">
                                @endif
                            </div>
                            <div class="p-3">
                                <div class="rounded-lg bg-primary py-2 text-center text-xs font-semibold text-white">{{ $ctaLabel ?: 'Button' }}</div>
                            </div>
                        </div>
                        <div class="mx-auto mt-3 flex h-7 w-7 items-center justify-center rounded-full border border-white/70 text-white"><x-icon name="x" class="h-3.5 w-3.5" /></div>
                    </div>
                    <p class="mt-2 text-xs text-ink-faint">{{ $popupPreview ? 'Pops up once per person when the app opens.' : 'No popup: the campaign only shows as a banner.' }}</p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-muted">Seen by</dt><dd class="font-semibold">{{ number_format($reach) }} people</dd></div>
                    </dl>
                    @error('audience') <p class="field-error">{{ $message }}</p> @enderror
                </section>

                <section class="card space-y-4 p-5">
                    <div>
                        <label for="cstart" class="field-label">Starts</label>
                        <input id="cstart" type="datetime-local" wire:model="startsAt" class="field">
                        @error('startsAt') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cend" class="field-label">Ends</label>
                        <input id="cend" type="datetime-local" wire:model="endsAt" class="field">
                        <p class="field-hint">Western Indonesia Time (WIB)</p>
                        @error('endsAt') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="cprio" class="field-label">Priority</label>
                        <input id="cprio" type="number" min="0" max="100" wire:model="priority" class="field">
                        <p class="field-hint">Higher shows first. People swipe through every running banner on Home.</p>
                        @error('priority') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" wire:model="active" class="mt-0.5 h-4 w-4 accent-primary">
                        <span>Show in the app<span class="block text-xs text-ink-muted">Untick to hide it without deleting it. It stays here, ready to turn back on.</span></span>
                    </label>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" wire:model="showOnLogin" class="mt-0.5 h-4 w-4 accent-primary">
                        <span>Also show the banner on the login screen<span class="block text-xs text-ink-muted">Everyone sees it there, before signing in.</span></span>
                    </label>
                    <button class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="save,banner,popup">
                        <x-icon name="save" class="h-4 w-4" /> {{ $campaignId ? 'Save changes' : 'Create campaign' }}
                    </button>
                    @if ($campaignId)
                        <button type="button" wire:click="delete" wire:confirm="Delete &quot;{{ $title }}&quot;? It disappears from the app right away."
                                class="btn-ghost w-full justify-center text-danger"><x-icon name="trash" class="h-4 w-4" /> Delete</button>
                    @endif
                </section>
            </div>
        </div>
    </form>
</div>
