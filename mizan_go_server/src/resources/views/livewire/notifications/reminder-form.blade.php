<div>
    <x-page-header :title="$reminderId ? 'Edit Daily Reminder' : 'New Daily Reminder'" description="Goes out on the days and at the time you pick, every week.">
        <x-slot:actions>
            <a href="{{ route('notifications.reminders') }}" wire:navigate class="btn-ghost"><x-icon name="chevron-left" class="h-4 w-4" /> Back</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <form wire:submit="save" class="grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="card">
                <div class="border-b border-line px-5 py-3.5">
                    <h2 class="font-semibold">Message</h2>
                    <p class="text-xs text-ink-muted">Keep it short: phones show about two lines.</p>
                </div>
                <div class="space-y-4 p-5">
                    <div>
                        <label for="rtitle" class="field-label">Title <span class="text-danger">*</span></label>
                        <input id="rtitle" wire:model.live.debounce.300ms="title" maxlength="120" class="field" placeholder="e.g. Kamu peringkat {rank}, {name}">
                        @error('title') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="rbody" class="field-label">Message <span class="text-danger">*</span></label>
                        <textarea id="rbody" wire:model.live.debounce.300ms="body" maxlength="500" rows="3" class="field" placeholder="e.g. {gap} lagi untuk naik satu peringkat."></textarea>
                        <p class="field-hint">{{ mb_strlen($body) }}/500</p>
                        @error('body') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-xl bg-canvas p-3.5">
                        <p class="text-xs font-semibold text-ink-muted">Words filled in for each person</p>
                        <dl class="mt-2 grid grid-cols-1 gap-x-4 gap-y-1 text-xs sm:grid-cols-2">
                            @foreach ($words as $word => $meaning)
                                <div class="flex gap-2"><dt class="font-mono font-semibold text-ink">{{ $word }}</dt><dd class="text-ink-muted">{{ $meaning }}</dd></div>
                            @endforeach
                        </dl>
                        <p class="mt-2 text-xs text-ink-faint">The race words use today's acquisition ranking within the person's role. People not in the race, and #1 for {gap}, don't get that reminder.</p>
                    </div>
                    <div>
                        <label for="rtarget" class="field-label">Opens in the app</label>
                        <select id="rtarget" wire:model="target" class="field sm:max-w-xs">
                            @foreach ($targets as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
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
                            MIZAN · {{ $sendTime }}
                        </div>
                        <p class="mt-2 text-sm font-semibold">{{ \App\Push\ReminderText::sample($title) ?: 'Title' }}</p>
                        <p class="mt-0.5 line-clamp-3 text-sm text-ink-muted">{{ \App\Push\ReminderText::sample($body) ?: 'Message' }}</p>
                    </div>
                </section>

                <section class="card space-y-4 p-5">
                    <div>
                        <label for="rtime" class="field-label">Time</label>
                        <input id="rtime" type="time" wire:model.live="sendTime" class="field">
                        <p class="field-hint">Western Indonesia Time (WIB)</p>
                        @error('sendTime') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <p class="field-label">Days</p>
                        <div class="grid grid-cols-7 gap-1">
                            @foreach (\App\Models\PushReminder::DAYS as $value => $label)
                                <label class="cursor-pointer rounded-lg border py-2 text-center text-xs font-semibold transition {{ in_array($value, $days) ? 'border-primary bg-primary-soft text-primary' : 'border-line text-ink-muted hover:bg-canvas' }}">
                                    <input type="checkbox" wire:model.live="days" value="{{ $value }}" class="sr-only">{{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('days') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="active" class="rounded border-line text-primary"> On
                    </label>
                    <button class="btn-primary w-full justify-center" wire:loading.attr="disabled" wire:target="save">
                        <x-icon name="save" class="h-4 w-4" /> Save
                    </button>
                    <button type="button" wire:click="sendTest" class="btn-ghost w-full justify-center" wire:loading.attr="disabled" wire:target="sendTest">Send a test to me</button>
                </section>
            </div>
        </div>
    </form>
</div>
