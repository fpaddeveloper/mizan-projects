<div>
    <x-page-header title="Login Screen" description="What people see on the app's login screen before they sign in: the greeting for each time of day, event themes such as Ramadan, and campaign banners above the form. The form itself never changes.">
        <x-slot:actions>
            <a href="{{ route('login-screen.templates.create') }}" wire:navigate class="btn-secondary"><x-icon name="image" class="h-4 w-4" /> New Template</a>
            <a href="{{ route('login-screen.themes.create') }}" wire:navigate class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New Event</a>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    @php
        $badge = fn (string $status) => match ($status) {
            \App\Models\LoginTheme::STATUS_LIVE => ['bg-success-soft text-success', 'Live'],
            \App\Models\LoginTheme::STATUS_SCHEDULED => ['bg-warning-soft text-warning', 'Scheduled'],
            \App\Models\LoginTheme::STATUS_PAUSED => ['bg-canvas text-ink-muted border border-line', 'Paused'],
            default => ['bg-canvas text-ink-faint border border-line', 'Ended'],
        };
    @endphp

    <div class="space-y-5">
        <section class="card">
            <div class="border-b border-line px-5 py-3.5">
                <h2 class="font-semibold">Every day</h2>
                <p class="text-xs text-ink-muted">The look changes by itself with the time on the phone. Change the text, colors or illustration of any of them.</p>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($timesOfDay as $item)
                    @php($p = $item['preset'])
                    <a href="{{ $item['theme'] ? route('login-screen.themes.edit', $item['theme']->id) : route('login-screen.themes.create', ['preset' => $p->value]) }}"
                       wire:navigate wire:key="tod-{{ $p->value }}" class="group block">
                        @include('livewire.login-screen.preview', ['p' => $item['look'], 'preset' => $p->value, 'compact' => true])
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold group-hover:text-primary">{{ $p->label() }}</p>
                                <p class="text-xs text-ink-muted">{{ $p->hours() }}</p>
                            </div>
                            <span class="badge {{ $item['theme'] ? 'bg-primary-soft text-primary' : 'bg-canvas text-ink-muted border border-line' }}">{{ $item['theme'] ? 'Changed' : 'Built-in' }}</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between gap-4 border-b border-line px-5 py-3.5">
                <div>
                    <h2 class="font-semibold">Events</h2>
                    <p class="text-xs text-ink-muted">Between its dates an event replaces the time of day. When two overlap, the one that started last shows.</p>
                </div>
                <a href="{{ route('login-screen.themes.create') }}" wire:navigate class="btn-ghost shrink-0"><x-icon name="plus" class="h-4 w-4" /> New Event</a>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <tbody>
                        @forelse ($events as $e)
                            @php([$class, $label] = $badge($e->status()))
                            <tr wire:key="ev-{{ $e->id }}" class="table-row">
                                <td class="table-cell">
                                    <div class="flex items-center gap-3">
                                        <span class="h-10 w-10 shrink-0 rounded-lg border border-line" style="background: {{ $e->backgroundShown() }}"></span>
                                        <div class="min-w-0">
                                            <a href="{{ route('login-screen.themes.edit', $e->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $e->title() }}</a>
                                            <p class="text-xs text-ink-faint">{{ $e->artLabel() }} · "{{ str_replace("\n", ' ', $e->headlineShown()) }}"</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-cell whitespace-nowrap text-sm">
                                    <p>{{ $e->starts_at->timezone($timezone)->format('j M Y, H:i') }}</p>
                                    <p class="text-xs text-ink-muted">to {{ $e->ends_at->timezone($timezone)->format('j M Y, H:i') }} WIB</p>
                                </td>
                                <td class="table-cell whitespace-nowrap"><span class="badge {{ $class }}">{{ $label }}</span></td>
                                <td class="table-cell whitespace-nowrap text-right">
                                    <button wire:click="setThemeActive({{ $e->id }}, {{ $e->active ? 'false' : 'true' }})" class="btn-ghost">{{ $e->active ? 'Pause' : 'Resume' }}</button>
                                    <a href="{{ route('login-screen.themes.edit', $e->id) }}" wire:navigate class="btn-ghost"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td>
                                    <x-empty-state icon="clock" title="No events yet" description="Plan Ramadan, Nyepi, Imlek or any other day with its own greeting and colors." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <div class="flex items-center justify-between gap-4 border-b border-line px-5 py-3.5">
                <div>
                    <h2 class="font-semibold">Templates</h2>
                    <p class="text-xs text-ink-muted">Start an event from one of these. Built-in ones are drawn by the app. For a day not here (Hari Pahlawan, HUT RI...), make your own once and use it every year.</p>
                </div>
                <a href="{{ route('login-screen.templates.create') }}" wire:navigate class="btn-ghost shrink-0"><x-icon name="plus" class="h-4 w-4" /> New Template</a>
            </div>
            <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($builtInTemplates as $item)
                    @php($p = $item['preset'])
                    <div wire:key="tpl-builtin-{{ $p->value }}">
                        <a href="{{ route('login-screen.themes.create', ['preset' => $p->value]) }}" wire:navigate class="block" title="New event with {{ $p->label() }}">
                            @include('livewire.login-screen.preview', ['p' => $item['look'], 'preset' => $p->value, 'compact' => true])
                        </a>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="flex items-center gap-1.5 truncate text-sm font-semibold">{{ $p->label() }} <span class="badge bg-canvas text-ink-muted border border-line">Built-in</span></p>
                                <p class="text-xs text-ink-muted">{{ $item['events'] === 0 ? 'Not used yet' : 'Used by '.$item['events'].' '.($item['events'] === 1 ? 'event' : 'events') }}</p>
                            </div>
                            <a href="{{ route('login-screen.themes.create', ['preset' => $p->value]) }}" wire:navigate class="btn-ghost shrink-0 text-xs"><x-icon name="plus" class="h-3.5 w-3.5" /> Event</a>
                        </div>
                    </div>
                @endforeach
                @foreach ($templates as $item)
                    @php($t = $item['template'])
                    <div wire:key="tpl-{{ $t->id }}">
                        <a href="{{ route('login-screen.templates.edit', $t->id) }}" wire:navigate class="block" title="Edit {{ $t->name }}">
                            @include('livewire.login-screen.preview', ['p' => $item['look'], 'preset' => 'plain', 'compact' => true])
                        </a>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('login-screen.templates.edit', $t->id) }}" wire:navigate class="block truncate text-sm font-semibold hover:text-primary">{{ $t->name }}</a>
                                <p class="text-xs text-ink-muted">{{ $t->themes_count === 0 ? 'Not used yet' : 'Used by '.$t->themes_count.' '.($t->themes_count === 1 ? 'event' : 'events') }}</p>
                            </div>
                            <a href="{{ route('login-screen.themes.create', ['template' => $t->id]) }}" wire:navigate class="btn-ghost shrink-0 text-xs"><x-icon name="plus" class="h-3.5 w-3.5" /> Event</a>
                        </div>
                    </div>
                @endforeach
                <a href="{{ route('login-screen.templates.create') }}" wire:navigate
                   class="flex min-h-40 flex-col items-center justify-center gap-2 rounded-2xl border border-dashed border-line text-sm text-ink-muted transition hover:bg-canvas hover:text-primary">
                    <x-icon name="plus" class="h-5 w-5" />
                    New template
                </a>
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-line px-5 py-3.5">
                <h2 class="font-semibold">Banners</h2>
                <p class="text-xs text-ink-muted">Tick the campaigns whose banner should also run above the login form. Everyone sees them there, before signing in, so the campaign's audience doesn't apply. While none are ticked, the app shows its built-in Race, Dashboard and Chat banners.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="data-table">
                    <tbody>
                        @forelse ($campaigns as $c)
                            @php([$class, $label] = $badge($c->status()))
                            <tr wire:key="cp-{{ $c->id }}" class="table-row">
                                <td class="table-cell w-10">
                                    <input type="checkbox" class="h-5 w-5 cursor-pointer accent-primary" aria-label="Show {{ $c->title }} on the login screen"
                                           @checked($c->show_on_login) wire:click="setOnLogin({{ $c->id }}, {{ $c->show_on_login ? 'false' : 'true' }})">
                                </td>
                                <td class="table-cell">
                                    <div class="flex items-center gap-4">
                                        <img src="{{ \App\Models\Campaign::imageUrl($c->banner_path) }}" alt="" class="aspect-[12/5] w-36 shrink-0 rounded-lg border border-line object-cover" style="background: {{ $c->bg_color }}">
                                        <div class="min-w-0">
                                            <a href="{{ route('campaigns.edit', $c->id) }}" wire:navigate class="font-semibold hover:text-primary">{{ $c->title }}</a>
                                            <p class="text-xs text-ink-faint">priority {{ $c->priority }}{{ $c->show_on_login ? ' · on the login screen' : '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-cell whitespace-nowrap text-sm">
                                    <p>{{ $c->starts_at->timezone($timezone)->format('j M Y, H:i') }}</p>
                                    <p class="text-xs text-ink-muted">to {{ $c->ends_at->timezone($timezone)->format('j M Y, H:i') }} WIB</p>
                                </td>
                                <td class="table-cell whitespace-nowrap"><span class="badge {{ $class }}">{{ $label }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td>
                                    <x-empty-state icon="image" title="No running campaigns" description="Make a campaign first; its banner can then run here too.">
                                        <a href="{{ route('campaigns.create') }}" wire:navigate class="btn-secondary mt-4"><x-icon name="plus" class="h-4 w-4" /> New Campaign</a>
                                    </x-empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <form wire:submit="saveHijriOffset" class="flex flex-wrap items-end gap-4 p-5">
                <div class="min-w-64 flex-1">
                    <h2 class="font-semibold">Hijri date</h2>
                    <p class="text-xs text-ink-muted">From the myQuran calendar (Umm al-Qura), which can be a day off from the government's announcement (sidang isbat). Today the app shows <span class="font-semibold text-ink">{{ $hijriToday }}</span>.</p>
                </div>
                <div>
                    <label for="hoff" class="field-label">Correction</label>
                    <select id="hoff" wire:model.live="hijriOffset" class="field">
                        @foreach ([-2, -1, 0, 1, 2] as $d)
                            <option value="{{ $d }}">{{ $d === 0 ? 'None' : sprintf('%+d day%s', $d, abs($d) > 1 ? 's' : '') }}</option>
                        @endforeach
                    </select>
                    @error('hijriOffset') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button class="btn-primary"><x-icon name="save" class="h-4 w-4" /> Save</button>
            </form>
        </section>
    </div>
</div>
