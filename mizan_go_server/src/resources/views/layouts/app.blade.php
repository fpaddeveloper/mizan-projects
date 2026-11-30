<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title>{{ isset($title) ? $title.' · ' : '' }}MIZAN Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php
    $me = auth()->user();
    $nav = [
        '' => [
            ['route' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home', 'match' => 'dashboard', 'everything' => true],
        ],
        'People' => [
            ['route' => 'users.index', 'label' => 'Users', 'icon' => 'users', 'match' => 'users.*', 'perm' => ['users.manage'], 'count' => 'signups'],
            ['route' => 'groups.index', 'label' => 'Groups', 'icon' => 'user-group', 'match' => 'groups.*', 'perm' => ['groups.manage']],
            ['route' => 'activity', 'label' => 'Activity', 'icon' => 'clock', 'match' => 'activity', 'perm' => ['activity.view']],
        ],
        'Organization' => [
            ['route' => 'branches.index', 'label' => 'Branches', 'icon' => 'building', 'match' => 'branches.*', 'perm' => ['master.manage']],
            ['route' => 'areas.index', 'label' => 'Areas', 'icon' => 'map-pin', 'match' => 'areas.*', 'perm' => ['master.manage']],
            ['route' => 'religions.index', 'label' => 'Religions', 'icon' => 'tag', 'match' => 'religions.*', 'perm' => ['master.manage']],
        ],
        'Data' => [
            ['route' => 'dashboards.index', 'label' => 'Dashboards', 'icon' => 'chart', 'match' => 'dashboards.*', 'perm' => ['dashboard.manage'], 'count' => 'dashboards'],
            ['route' => 'dashboards.reports', 'label' => 'Dashboard Reports', 'icon' => 'flag', 'match' => 'dashboards.reports*', 'perm' => ['dashboard.reports'], 'only_without' => 'dashboard.manage', 'count' => 'reports'],
            ['route' => 'race-data', 'label' => 'Race Data', 'icon' => 'trophy', 'match' => 'race-data', 'perm' => ['race.upload']],
            ['route' => 'rm-workstation', 'label' => 'RM Workstation', 'icon' => 'id-card', 'match' => ['rm-workstation*', 'customers.*'], 'perm' => ['workstation.view']],
            // Customer data opens from the RM Workstation; only someone who can't see that page gets its own entry
            ['route' => 'customers.index', 'label' => 'Customer Data', 'icon' => 'table', 'match' => 'customers.*', 'perm' => ['customers.upload'], 'only_without' => 'workstation.view'],
        ],
        'Messaging' => [
            ['route' => 'notifications.index', 'label' => 'Notifications', 'icon' => 'bell', 'match' => 'notifications.*', 'perm' => ['push.send']],
            ['route' => 'campaigns.index', 'label' => 'Campaigns', 'icon' => 'megaphone', 'match' => 'campaigns.*', 'perm' => ['campaign.manage']],
            ['route' => 'help.index', 'label' => 'Help Center', 'icon' => 'question', 'match' => 'help.*', 'perm' => ['help.manage'], 'count' => 'chats'],
        ],
        'App' => [
            ['route' => 'app-texts.index', 'label' => 'App Texts', 'icon' => 'language', 'match' => 'app-texts.*', 'perm' => ['app_text.manage']],
            ['route' => 'login-screen.index', 'label' => 'Login Screen', 'icon' => 'phone', 'match' => 'login-screen.*', 'perm' => ['login_screen.manage']],
            ['route' => 'app-lock', 'label' => 'App Lock', 'icon' => 'lock', 'match' => 'app-lock', 'perm' => ['system.manage']],
            ['route' => 'privacy-policy', 'label' => 'Privacy Policy', 'icon' => 'document', 'match' => 'privacy-policy', 'perm' => ['system.manage']],
        ],
    ];
    // Each person sees only the pages their permissions open
    $mine = $me->access()->list();
    $nav = collect($nav)
        ->map(fn ($items) => array_values(array_filter($items, fn ($item) => (! isset($item['perm']) || array_intersect($item['perm'], $mine))
            && (! isset($item['everything']) || $me->access()->isEverything())
            && (! isset($item['only_without']) || ! in_array($item['only_without'], $mine, true)))))
        ->filter()
        ->all();
    // What waits for someone, counted only for the entries this person sees: [number, tone, what it means]
    $wanted = collect($nav)->flatten(1)->pluck('count')->filter()->all();
    $counts = [];
    if (in_array('signups', $wanted, true)) {
        $counts['signups'] = [\App\Models\User::where('signup_status', \App\Enums\SignupStatus::Waiting)->count(), 'gold', 'sign-ups waiting'];
    }
    if (in_array('dashboards', $wanted, true) || in_array('reports', $wanted, true)) {
        $reports = \App\Models\DashboardReport::whereNull('resolved_at')->count();
        $counts['reports'] = [$reports, 'danger', 'open reports'];
        $counts['dashboards'] = [$reports, 'danger', 'open reports'];
    }
    if (in_array('chats', $wanted, true)) {
        $counts['chats'] = [\App\Models\ChatConversation::where('status', \App\Chat\ConversationStatus::Waiting)->count(), 'danger', 'chats waiting'];
    }
@endphp
@php $mini = request()->cookie('sidebar') === 'mini'; @endphp
<div x-data="{
        open: false,
        mini: @js($mini),
        fold() {
            this.mini = ! this.mini;
            document.cookie = 'sidebar=' + (this.mini ? 'mini' : 'full') + '; path=/; max-age=31536000; samesite=lax';
        },
     }" @keydown.escape.window="open = false" class="flex min-h-screen">

    <aside :class="open ? 'translate-x-0' : '-translate-x-full'" data-mini="{{ $mini ? 'true' : 'false' }}" :data-mini="mini ? 'true' : 'false'"
           class="sidebar fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-navy text-white transition-[transform,width] duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <div class="side-head relative flex h-16 shrink-0 items-center justify-between border-b border-white/[0.07] px-5">
            <x-logo dark />
            <button @click="open = false" class="rounded-lg p-1.5 text-on-dark hover:bg-white/10 lg:hidden" aria-label="Close menu">
                <x-icon name="x" />
            </button>
            {{-- Folds the menu to icons on a laptop, and back --}}
            <button type="button" @click="fold()" :aria-label="mini ? 'Show the menu' : 'Fold the menu'" :title="mini ? 'Show the menu' : 'Fold the menu'"
                    :aria-expanded="! mini"
                    class="absolute -right-3 top-1/2 z-10 hidden h-6 w-6 -translate-y-1/2 items-center justify-center rounded-full border border-line bg-surface text-ink-muted shadow-card transition hover:border-primary-light hover:text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary/40 lg:flex">
                <x-icon name="chevron-left" class="h-3.5 w-3.5 transition-transform duration-200" x-bind:class="mini && 'rotate-180'" />
            </button>
        </div>

        <nav class="sidebar-nav flex-1 space-y-4 overflow-y-auto px-3 py-4" aria-label="Main">
            @foreach ($nav as $group => $items)
                <div>
                    @if ($group !== '')
                        <p class="side-group px-3 pb-1 text-[10.5px] font-semibold uppercase tracking-[0.09em] text-on-dark/45">{{ $group }}</p>
                    @endif
                    <ul class="space-y-px">
                        @foreach ($items as $item)
                            @php
                                $active = request()->routeIs($item['match']);
                                [$number, $tone, $meaning] = $counts[$item['count'] ?? ''] ?? [0, null, null];
                            @endphp
                            <li>
                                <a href="{{ route($item['route']) }}" wire:navigate @if ($active) aria-current="page" @endif title="{{ $item['label'] }}"
                                   class="side-link group relative flex items-center gap-3 rounded-xl px-3 py-[7px] text-[13.5px] transition-colors duration-150
                                          {{ $active ? 'bg-white/[0.09] font-semibold text-white shadow-[inset_0_0_0_1px_rgb(255_255_255/0.06)]' : 'font-medium text-on-dark/80 hover:bg-white/[0.05] hover:text-white' }}">
                                    @if ($active)
                                        <span class="absolute inset-y-2 -left-3 w-[3px] rounded-r-full bg-primary-glow" aria-hidden="true"></span>
                                    @endif
                                    <x-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0 {{ $active ? 'text-primary-glow' : 'text-on-dark/55 group-hover:text-on-dark' }}" />
                                    <span class="side-text min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                                    @if ($number > 0)
                                        <span title="{{ $number }} {{ $meaning }}"
                                              class="side-badge min-w-5 rounded-full px-1.5 py-px text-center text-[11px] font-bold tabular-nums {{ $tone === 'gold' ? 'bg-gold text-gold-ink' : 'bg-danger text-white' }}">{{ $number > 99 ? '99+' : $number }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-white/[0.07] p-3">
            <div class="side-user flex items-center gap-1 rounded-2xl p-1 {{ request()->routeIs('profile') ? 'bg-white/[0.09]' : '' }}">
                <a href="{{ route('profile') }}" wire:navigate title="My Profile"
                   class="side-me flex min-w-0 flex-1 items-center gap-2.5 rounded-xl p-1.5 transition-colors hover:bg-white/[0.05]">
                    <x-avatar :user="$me" size="h-8 w-8" text="text-xs" class="!ring-white/15" />
                    <span class="side-text min-w-0">
                        <span class="block truncate text-sm font-semibold">{{ $me->name }}</span>
                        <span class="block truncate text-xs text-on-dark/70">{{ $me->role->label() }}</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}" data-confirm="Sign out of the admin console? You'll need to sign in again to come back.">
                    @csrf
                    <button class="rounded-xl p-2 text-on-dark/70 transition-colors hover:bg-white/[0.07] hover:text-error-on-dark" title="Sign out" aria-label="Sign out">
                        <x-icon name="logout" class="h-[18px] w-[18px]" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-30 bg-ink/50 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-line bg-surface px-4 lg:hidden">
            <button @click="open = true" class="rounded-lg p-2 text-ink-muted hover:bg-canvas lg:hidden" aria-label="Open menu">
                <x-icon name="menu" />
            </button>
            <span class="text-sm font-semibold text-ink">{{ $title ?? '' }}</span>
            @if ($me->access()->canUsePanel())
                <a href="{{ route('profile') }}" wire:navigate class="ml-auto"><x-avatar :user="$me" size="h-8 w-8" text="text-xs" /></a>
            @else
                <span class="ml-auto"><x-avatar :user="$me" size="h-8 w-8" text="text-xs" /></span>
            @endif
        </header>

        <main class="mx-auto w-full max-w-screen-2xl flex-1 px-4 py-6 lg:px-6 lg:py-8">
            {{ $slot }}
        </main>
    </div>
</div>
<x-confirm-dialog />
</body>
</html>
