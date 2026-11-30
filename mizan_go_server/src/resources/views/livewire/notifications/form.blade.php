<div>
    <x-page-header title="New Notification" description="Use {name} in the title or message for each person's first name.">
        <x-slot:actions>
            <a href="{{ route('notifications.index') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Back</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <form wire:submit="send" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Message</h2>
                    <p class="text-xs text-ink-muted">Keep it short: phones show about two lines.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="ntitle" class="field-label">Title <span class="text-danger">*</span></label>
                        <input id="ntitle" wire:model.live.debounce.300ms="title" maxlength="120" class="field" placeholder="e.g. Good morning, {name}!">
                        @error('title') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nbody" class="field-label">Message <span class="text-danger">*</span></label>
                        <textarea id="nbody" wire:model.live.debounce.300ms="body" maxlength="500" rows="3" class="field" placeholder="What do you want them to know?"></textarea>
                        <p class="field-hint">{{ mb_strlen($body) }}/500</p>
                        @error('body') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div>
                            <label for="ntarget" class="field-label">Opens in the app</label>
                            <select id="ntarget" wire:model.live="target" class="field">
                                @foreach ($targets as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($target === 'dashboard')
                            <div>
                                <label for="ndash" class="field-label">Dashboard</label>
                                <x-dashboard-picker :dashboards="$dashboards" model="dashboardId" numeric placeholder="Dashboard list" id="ndash" />
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Recipients</h2>
                    <p class="text-xs text-ink-muted">Anyone who matches at least one choice gets it. Only active users.</p>
                </div>
                <div class="space-y-4 p-5">
                    @include('livewire.partials.audience-picker', ['everyoneHint' => 'All active employees.'])
                </div>
            </section>
        </div>

        <div class="space-y-5 lg:col-span-1">
            <div class="space-y-5 lg:sticky lg:top-6">
                <section class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-faint">Preview</p>
                    <div class="mt-3 rounded-2xl bg-canvas p-4">
                        <div class="flex items-center gap-2 text-xs text-ink-muted">
                            <span class="flex h-5 w-5 items-center justify-center rounded-md bg-primary text-[10px] font-bold text-white">M</span>
                            MIZAN · now
                        </div>
                        <p class="mt-2 text-sm font-semibold">{{ str_replace(['{name}', '{nama}'], 'Budi', $title) ?: 'Title' }}</p>
                        <p class="mt-0.5 line-clamp-3 text-sm text-ink-muted">{{ str_replace(['{name}', '{nama}'], 'Budi', $body) ?: 'Message' }}</p>
                    </div>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-muted">Recipients</dt><dd class="font-semibold">{{ number_format($this->reach['people']) }} people</dd></div>
                        <div class="flex justify-between"><dt class="text-ink-muted">With the app</dt><dd class="font-semibold">{{ number_format($this->reach['devices']) }}</dd></div>
                    </dl>
                    <p class="mt-2 text-xs text-ink-faint">People without the app still see it in their inbox once they sign in.</p>
                </section>

                <section class="card space-y-4 p-5">
                    <p class="field-label mb-0">When</p>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['now' => 'Send now', 'later' => 'Schedule'] as $value => $label)
                            <label class="cursor-pointer rounded-xl border px-3 py-2.5 text-center text-sm font-medium transition {{ $when === $value ? 'border-primary bg-primary-soft text-primary' : 'border-line text-ink-muted hover:bg-canvas' }}">
                                <input type="radio" wire:model.live="when" value="{{ $value }}" class="sr-only">{{ $label }}
                            </label>
                        @endforeach
                    </div>
                    @if ($when === 'later')
                        <div>
                            <input type="datetime-local" wire:model="sendAt" class="field">
                            <p class="field-hint">Western Indonesia Time (WIB)</p>
                            @error('sendAt') <p class="field-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <button class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="send"
                            @if ($when === 'now') wire:confirm="Send this notification to {{ number_format($this->reach['people']) }} people now?" @endif>
                        <x-icon name="send" class="h-4 w-4" /> {{ $when === 'now' ? 'Send now' : 'Schedule' }}
                    </button>
                    <button type="button" wire:click="sendTest" class="btn-ghost w-full justify-center" wire:loading.attr="disabled" wire:target="sendTest">Send a test to me</button>
                </section>
            </div>
        </div>
    </form>
</div>
