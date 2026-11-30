<div>
    <x-page-header title="My Profile" description="Your account details across all MIZAN services." />

    <div class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
        <x-avatar :user="$user" size="h-14 w-14" text="text-lg" />
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-lg font-bold tracking-tight">{{ $user->name }}</h2>
            <p class="truncate text-sm text-ink-muted">{{ $user->job_title ?? 'No job title' }} · {{ $user->branch?->name ?? 'No branch' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <x-role-badge :role="$user->role" />
            <x-status-badge :status="$user->status()" />
        </div>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="card p-5 lg:col-span-2">
            <h3 class="font-semibold">Account information</h3>
            <dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                @foreach ([
                    'Email' => $user->email,
                    'NIP' => $user->nip,
                    'Job title' => $user->job_title,
                    'Marketing name (sales code)' => $user->marketing_name,
                    'Division' => $user->division,
                    'Branch' => $user->branch ? $user->branch->code.' · '.$user->branch->name : null,
                    'Area' => $user->area,
                    'Last sign-in' => $user->last_login_at?->format('F j, Y, H:i'),
                ] as $label => $value)
                    <div class="min-w-0 border-b border-line pb-3">
                        <dt class="text-xs text-ink-muted">{{ $label }}</dt>
                        <dd class="mt-0.5 truncate text-sm font-semibold">{{ $value ?: '-' }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="card p-5">
            <h3 class="font-semibold">Single Sign-On account</h3>
            <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                This account signs you in to every MIZAN service. Profile data is managed by admins; contact an admin if anything needs to change.
            </p>
        </div>
    </div>
</div>
