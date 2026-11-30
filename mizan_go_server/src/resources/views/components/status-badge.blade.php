@props(['status'])
@php
    $style = match ($status) {
        'Active' => 'bg-success-soft text-success-text',
        'Inactive' => 'bg-canvas text-ink-muted',
        'Off' => 'bg-canvas text-ink-muted border border-line',
        default => 'bg-warning-soft text-warning',
    };
    $dot = match ($status) {
        'Active' => 'bg-success',
        'Inactive' => 'bg-ink-faint',
        'Off' => 'bg-ink-faint',
        default => 'bg-gold',
    };
@endphp
<span class="badge {{ $style }}"><span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>{{ $status }}</span>
