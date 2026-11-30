{{-- The top of the app's login screen, roughly at phone scale. $p: background, ink, accent, headline, message, dateLabel, dateValue, today, hero --}}
@php($compact = $compact ?? false)
<div class="relative overflow-hidden rounded-2xl border border-line" style="color: {{ $p['ink'] }}">
    @if ($p['hero'])
        <div class="absolute inset-0" style="background: {{ $p['background'] }}">
            <img src="{{ $p['hero'] }}" alt="" class="h-full w-full object-cover object-right-top">
        </div>
    @else
        @include('livewire.login-screen.art', ['preset' => $preset, 'background' => $p['background']])
    @endif
    <div class="relative {{ $compact ? 'p-4' : 'p-6' }}">
        <p class="text-xs font-bold tracking-[0.15em]">MIZAN</p>
        <p class="{{ $compact ? 'mt-3 text-3xl' : 'mt-6 text-5xl' }} whitespace-pre-line font-bold leading-[0.95] tracking-tight">{{ $p['headline'] }}</p>
        <p class="mt-2 {{ $compact ? 'text-xs' : 'text-sm' }} font-medium opacity-85">{{ $p['message'] }}</p>
        @unless ($compact)
            <div class="mt-4 grid grid-cols-2 gap-3 border-t pt-3" style="border-color: color-mix(in srgb, {{ $p['ink'] }} 20%, transparent)">
                <div>
                    <p class="text-[10px] font-bold tracking-wider opacity-60">TODAY</p>
                    <p class="text-sm font-semibold">{{ $p['today'] }}</p>
                </div>
                <div>
                    <p class="text-[10px] font-bold tracking-wider opacity-60">{{ $p['dateLabel'] }}</p>
                    <p class="text-sm font-semibold">{{ $p['dateValue'] }}</p>
                </div>
            </div>
        @endunless
    </div>
    @unless ($compact)
        <div class="relative bg-surface p-4">
            <div class="flex items-center justify-between rounded-xl bg-navy px-4 py-3 text-sm font-bold text-white">
                Log in <span style="color: {{ $p['accent'] }}">&rarr;</span>
            </div>
        </div>
    @endunless
</div>
