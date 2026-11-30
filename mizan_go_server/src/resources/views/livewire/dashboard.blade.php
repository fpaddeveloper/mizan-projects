<div wire:poll.10s.visible>
    <section class="grid gap-6 rounded-card bg-navy px-6 py-7 text-white shadow-card sm:px-8 lg:grid-cols-2">
        <div class="flex flex-col">
            <p class="text-sm font-medium text-on-dark">{{ now('Asia/Jakarta')->format('l, j F Y') }}</p>
            <h1 class="mt-2 text-4xl font-bold tracking-[-0.03em] sm:text-5xl">Hi, {{ strtok(auth()->user()->name, ' ') }}.</h1>

            <div class="mt-8 flex flex-wrap items-end gap-x-4 gap-y-2">
                <p class="text-7xl font-bold leading-none tracking-[-0.04em] sm:text-8xl">{{ number_format($visits['week'], 0, ',', '.') }}</p>
                <div class="pb-2 text-sm font-medium leading-snug">
                    <p class="text-on-dark">dashboard visits in the last 7 days</p>
                    @if ($visits['change'] !== null)
                        <p class="{{ $visits['change'] >= 0 ? 'text-teal' : 'text-gold' }}">{{ $visits['change'] >= 0 ? '+' : '' }}{{ $visits['change'] }}% vs the 7 days before</p>
                    @endif
                </div>
            </div>

            <dl class="mt-6 flex flex-wrap gap-x-8 gap-y-3">
                <div>
                    <dt class="text-xs font-medium text-on-dark">People who opened a dashboard</dt>
                    <dd class="text-2xl font-bold">{{ number_format($visits['viewers'], 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-on-dark">Active today</dt>
                    <dd class="text-2xl font-bold">{{ number_format($visits['activeToday'], 0, ',', '.') }}</dd>
                </div>
            </dl>
        </div>

        <div class="grid grid-cols-2 content-start gap-3">
            @foreach ($tiles as $tile)
                <a href="{{ $tile['href'] }}" wire:navigate class="group flex min-h-36 flex-col justify-between rounded-2xl bg-navy-raised p-5 transition hover:bg-primary">
                    <p class="text-sm font-semibold">{{ $tile['label'] }}</p>
                    <div>
                        <p class="text-[44px] font-bold leading-none tracking-[-0.03em] {{ $tile['alert'] ? 'text-gold' : 'text-white' }} group-hover:text-white">{{ number_format($tile['value'], 0, ',', '.') }}</p>
                        <p class="mt-2 text-xs font-medium {{ $tile['alert'] ? 'text-gold' : 'text-on-dark' }} group-hover:text-white">{{ $tile['note'] }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
</div>
