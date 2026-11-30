@props(['stats', 'highlight' => null])
{{-- The navy summary card from the app's Home: each stat is [label, value, note] --}}
<div {{ $attributes->merge(['class' => 'grid grid-cols-2 gap-px overflow-hidden rounded-card bg-navy-raised shadow-card lg:grid-cols-4']) }}>
    @foreach ($stats as $i => [$label, $value, $note])
        <div class="bg-navy px-5 py-5">
            <p class="text-sm font-medium text-on-dark">{{ $label }}</p>
            <p class="mt-2 text-[40px] font-bold leading-none tracking-[-0.03em] tracking-tight {{ $i === $highlight ? 'text-gold' : 'text-white' }}">{{ number_format($value, 0, ',', '.') }}</p>
            @if ($note)
                <p class="mt-2 text-xs font-medium text-primary-glow">{{ $note }}</p>
            @endif
        </div>
    @endforeach
</div>
