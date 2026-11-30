<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="{{ $look['background'] }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>Sign in · MIZAN Admin</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-surface text-ink">
<div class="grid min-h-screen grid-cols-[minmax(0,1fr)] lg:grid-cols-[1.15fr_1fr]">
    {{-- The app's login look: the event theme on now, else the time of day (App\LoginScreen\AdminLoginLook) --}}
    <section class="relative flex min-h-[24rem] flex-col justify-between overflow-hidden px-6 pb-8 pt-6 sm:px-10 sm:pb-10 lg:min-h-screen lg:px-14 lg:pb-14 lg:pt-12"
             style="background-color: {{ $look['background'] }}; color: {{ $look['ink'] }}">
        @if ($look['image'])
            <img src="{{ $look['image'] }}" alt="" class="absolute inset-0 h-full w-full object-cover object-right-top">
        @else
            @include('livewire.login-screen.art', ['preset' => $look['preset'], 'background' => $look['background']])
        @endif

        <div class="relative flex items-center gap-2.5">
            <svg class="h-6 w-auto" viewBox="0 0 255 228" fill="currentColor" aria-hidden="true">
                <polygon points="0,25 110,87 255,0 255,165 187,208 187,122 222,50 0,188" />
                <polygon points="79,168 194,80 136,198 79,228" />
            </svg>
            <span class="text-[15px] font-bold tracking-[0.22em]">MIZAN</span>
        </div>

        <div class="relative mt-16 animate-rise">
            <p class="text-[11px] font-bold tracking-[0.14em] sm:text-xs">
                {{ $look['date'] }} <span class="mx-1.5 opacity-60">·</span> {{ $look['hijri'] }}
            </p>
            <h2 class="mt-3 whitespace-pre-line text-[3.25rem] font-bold leading-[0.92] tracking-[-0.045em] sm:text-7xl xl:text-8xl">{{ $look['headline'] }}</h2>
            <p class="mt-4 max-w-md text-base opacity-80 lg:text-lg">{{ $look['message'] }}</p>
        </div>
    </section>

    <section class="flex items-center justify-center px-6 py-12 sm:px-10 lg:py-16">
        <div class="w-full max-w-sm animate-rise [animation-delay:120ms]">
            <p class="text-xs font-semibold tracking-[0.14em] text-ink-faint">ADMIN CONSOLE</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight">Sign in</h1>
            <p class="mt-2 text-sm leading-relaxed text-ink-muted">Use the account a MIZAN admin registered for you.</p>

            @if (session('error'))
                <div class="mt-6 flex items-start gap-3 rounded-2xl bg-danger-soft px-4 py-3 text-sm text-danger-text" role="alert">
                    <x-icon name="alert" class="mt-0.5 h-5 w-5 shrink-0" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <div class="mt-8 space-y-3">
                @forelse ($providers as $provider)
                    <a href="{{ route('auth.redirect', ['idp' => $provider['alias']]) }}"
                       class="{{ $loop->first ? 'bg-navy text-white hover:bg-navy-raised' : 'border border-line bg-canvas text-ink hover:border-primary-light hover:bg-primary-soft' }}
                              group flex w-full items-center justify-between rounded-2xl px-5 py-4 text-[15px] font-semibold transition active:translate-y-px">
                        <span class="flex items-center gap-3">
                            @if ($provider['alias'] === 'google')
                                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M21.35 11.1H12v2.98h5.35c-.23 1.4-1.66 4.1-5.35 4.1-3.22 0-5.85-2.66-5.85-5.95S8.78 6.28 12 6.28c1.83 0 3.06.78 3.76 1.45l2.56-2.47C16.7 3.75 14.56 2.8 12 2.8 6.92 2.8 2.8 6.92 2.8 12s4.12 9.2 9.2 9.2c5.31 0 8.83-3.73 8.83-8.99 0-.6-.06-1.06-.13-1.51z"/></svg>
                            @else
                                <x-icon name="building" class="h-5 w-5" />
                            @endif
                            Continue with {{ $provider['name'] }}
                        </span>
                        <span @if ($loop->first) style="color: {{ $look['accent'] }}" @endif class="transition group-hover:translate-x-1">
                            <x-icon name="arrow-right" class="h-5 w-5" />
                        </span>
                    </a>
                @empty
                    <a href="{{ route('auth.redirect') }}" class="group flex w-full items-center justify-between rounded-2xl bg-navy px-5 py-4 text-[15px] font-semibold text-white transition hover:bg-navy-raised active:translate-y-px">
                        Sign in
                        <span style="color: {{ $look['accent'] }}" class="transition group-hover:translate-x-1"><x-icon name="arrow-right" class="h-5 w-5" /></span>
                    </a>
                @endforelse
            </div>

            <p class="mt-8 flex items-center gap-2 text-xs text-ink-muted">
                <x-icon name="lock" class="h-4 w-4 shrink-0" />
                One account for every MIZAN service.
            </p>
            <p class="mt-10 text-xs text-ink-faint">Need help? Ask your admin <span class="mx-1">·</span> &copy; {{ date('Y') }} MIZAN</p>
        </div>
    </section>
</div>
</body>
</html>
