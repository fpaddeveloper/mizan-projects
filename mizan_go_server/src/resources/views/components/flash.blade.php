@foreach (['success' => ['bg-success-soft text-ink border-success', 'text-success', 'check-circle'], 'error' => ['bg-danger-soft text-danger-text border-danger', 'text-danger', 'alert']] as $type => [$box, $iconColor, $icon])
    @if (session($type))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" x-transition.opacity
             class="mb-4 flex items-start gap-3 rounded-lg border px-4 py-2.5 text-sm {{ $box }}">
            <x-icon :name="$icon" class="mt-0.5 h-5 w-5 shrink-0 {{ $iconColor }}" />
            <span class="flex-1">{{ session($type) }}</span>
            <button type="button" @click="show = false" class="text-ink-faint hover:text-ink-muted" aria-label="Dismiss">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endif
@endforeach
