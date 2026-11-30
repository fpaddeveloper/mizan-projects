{{-- One tab in a .tab-bar. count: a number next to the label; alert: 'danger' or 'warning' shows it as a loud dot
     only while above zero (open reports, dashboards taken down), otherwise it is a quiet count. --}}
@props(['active' => false, 'count' => null, 'alert' => null])
<button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" {{ $attributes->class('tab') }}>
    {{ $slot }}
    @if ($count !== null)
        @if ($alert)
            @if ($count > 0)
                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-semibold tabular-nums text-white {{ $alert === 'danger' ? 'bg-danger' : 'bg-warning' }}">{{ number_format($count, 0, ',', '.') }}</span>
            @endif
        @else
            <span class="tab-count">{{ number_format($count, 0, ',', '.') }}</span>
        @endif
    @endif
</button>
