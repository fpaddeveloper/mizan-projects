@props(['dark' => false])
<div {{ $attributes->merge(['class' => 'flex items-center gap-2.5']) }}>
    <svg class="h-8 w-auto {{ $dark ? 'text-teal' : 'text-brand' }}" viewBox="0 0 255 228" fill="currentColor" aria-hidden="true">
        <polygon points="0,25 110,87 255,0 255,165 187,208 187,122 222,50 0,188" />
        <polygon points="79,168 194,80 136,198 79,228" />
    </svg>
    <span class="logo-text leading-tight">
        <span class="block text-[15px] font-bold tracking-tight {{ $dark ? 'text-white' : 'text-ink' }}">MIZAN</span>
        <span class="block text-[11px] font-medium {{ $dark ? 'text-on-dark' : 'text-ink-muted' }}">Admin Console</span>
    </span>
</div>
