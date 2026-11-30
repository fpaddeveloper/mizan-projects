<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>{{ $lang === 'en' ? 'Privacy Policy' : 'Kebijakan Privasi' }} · MIZAN</title>
    @vite(['resources/css/app.css'])
    <style>
        .policy h1 { font-size: 1.75rem; line-height: 1.25; font-weight: 800; letter-spacing: -0.01em; margin: 0 0 1rem; color: var(--color-ink); }
        .policy h2 { font-size: 1.125rem; font-weight: 700; margin: 2rem 0 0.5rem; color: var(--color-ink); }
        .policy h3 { font-size: 1rem; font-weight: 700; margin: 1.5rem 0 0.5rem; }
        .policy div, .policy p { margin: 0.5rem 0; }
        .policy ul { list-style: disc; padding-left: 1.25rem; margin: 0.5rem 0; }
        .policy ol { list-style: decimal; padding-left: 1.25rem; margin: 0.5rem 0; }
        .policy li { margin: 0.35rem 0; }
        .policy a { color: var(--color-primary); text-decoration: underline; }
        .policy blockquote { border-left: 3px solid var(--color-primary-light); padding-left: 0.75rem; color: var(--color-ink-muted); }
        .policy dl { display: block; border-radius: 0.75rem; background: var(--color-primary-soft); padding: 0.75rem 1rem; font-weight: 600; line-height: 2; }
    </style>
</head>
<body class="min-h-screen bg-canvas text-ink">
<header class="bg-navy-bg">
    <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-5 sm:px-6">
        <x-logo dark />
        <nav class="flex rounded-full bg-white/10 p-1 text-sm font-semibold">
            <a href="?lang=id" class="rounded-full px-3 py-1 {{ $lang === 'id' ? 'bg-white text-navy' : 'text-white/80' }}">ID</a>
            <a href="?lang=en" class="rounded-full px-3 py-1 {{ $lang === 'en' ? 'bg-white text-navy' : 'text-white/80' }}">EN</a>
        </nav>
    </div>
</header>
<main class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
    <article class="rounded-3xl border border-line bg-surface p-6 shadow-sm sm:p-10">
        @if ($updatedAt)
            <p class="mb-4 text-xs font-semibold uppercase tracking-wider text-ink-faint">
                {{ $lang === 'en' ? 'Last updated' : 'Terakhir diperbarui' }} {{ $updatedAt->locale($lang)->translatedFormat('j F Y') }}
            </p>
        @endif
        {{-- Cleaned by App\Campaigns\RichText: only formatting tags and http(s) links --}}
        <div class="policy text-[15px] leading-relaxed text-ink-muted">{!! $body !!}</div>
    </article>
</main>
</body>
</html>
