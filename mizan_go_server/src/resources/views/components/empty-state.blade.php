@props(['icon' => 'search', 'title', 'description' => null])
<div class="flex flex-col items-center justify-center px-6 py-10 text-center">
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-primary-soft text-primary">
        <x-icon :name="$icon" class="h-5 w-5" />
    </span>
    <p class="mt-3 text-sm font-semibold text-ink">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-muted">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
