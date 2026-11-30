@props(['user', 'size' => 'h-10 w-10', 'text' => 'text-sm'])
@if ($user->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="" {{ $attributes->merge(['class' => "$size shrink-0 rounded-full object-cover ring-2 ring-white"]) }}>
@else
    @php
        // Same few tones as the app, picked from the name so a person keeps their color
        $tone = ['bg-primary-soft text-primary-deep', 'bg-mint text-brand', 'bg-gold-soft text-gold-ink', 'bg-navy text-white'][crc32($user->name) % 4];
        $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('');
    @endphp
    <span {{ $attributes->merge(['class' => "$size $text inline-flex shrink-0 items-center justify-center rounded-full $tone font-bold ring-2 ring-white"]) }}>
        {{ $initials }}
    </span>
@endif
