<?php

namespace App\Providers;

use App\Chat\Helpdesk;
use App\Chat\Push\FcmClient;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsurePermission;
use App\Keycloak\KeycloakException;
use App\Keycloak\Oidc;
use App\Live\LiveUpdates;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\LoginRejected;
use App\Services\LoginSync;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FcmClient::class, fn () => new FcmClient(config('chat.firebase_credentials')));
        $this->app->singleton(LiveUpdates::class);
        $this->app->scoped(Helpdesk::class);
    }

    public function boot(): void
    {
        // Changes reach the phones once the request, command or job is done (App\Live\LiveUpdates).
        // Resolved per call, not through $this->app: under Octane each request runs in its own copy of the app.
        $this->app->terminating(fn (LiveUpdates $live) => $live->flush());
        Event::listen(JobProcessed::class, fn () => app(LiveUpdates::class)->flush());
        Event::listen(JobExceptionOccurred::class, fn () => app(LiveUpdates::class)->discard());

        // Livewire's own requests (clicks, saves) are checked against the page's admin and permission rules too
        Livewire::addPersistentMiddleware([EnsureAdmin::class, EnsurePermission::class]);

        // A few reports an hour is plenty; stops a stuck button from flooding the admin page
        RateLimiter::for('dashboard-report', fn (Request $request) => Limit::perHour(10)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('chat-send', fn (Request $request) => Limit::perMinute((int) config('chat.send_per_minute'))
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('chat-image', fn (Request $request) => [
            Limit::perMinute((int) config('chat.images_per_minute'))->by('min:'.($request->user()?->id ?: $request->ip())),
            Limit::perDay((int) config('chat.images_per_day'))->by('day:'.($request->user()?->id ?: $request->ip())),
        ]);

        RateLimiter::for('chat-image-view', fn (Request $request) => Limit::perMinute((int) config('chat.image_views_per_minute'))
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('profile-photo', fn (Request $request) => [
            Limit::perMinute(5)->by('min:'.($request->user()?->id ?: $request->ip())),
            Limit::perDay(20)->by('day:'.($request->user()?->id ?: $request->ip())),
        ]);

        // Guard API: access token Keycloak di header Authorization: Bearer ...
        Auth::viaRequest('keycloak', function (Request $request): ?User {
            $token = $request->bearerToken();
            if (! $token) {
                return null;
            }

            try {
                $claims = app(Oidc::class)->verifyAccessToken($token);
            } catch (KeycloakException) {
                return null;
            }

            $user = User::where('keycloak_id', $claims['sub'])->first();

            // Login pertama (atau data lama): sinkronkan dari token
            if (! $user || $user->last_login_at === null || $user->last_login_at->lt(now()->subMinutes(10))) {
                try {
                    $user = app(LoginSync::class)->sync($claims);
                } catch (LoginRejected) {
                    return null;
                }
            }

            if (! $user->is_active) {
                return null;
            }
            ActivityLog::recordTokenSession($user, $claims, $request);

            return $user;
        });
    }
}
