<?php

namespace App\Models;

use App\Activity\ActivityEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /** Rows older than this are deleted by model:prune. */
    public const KEEP_DAYS = 400;

    protected $fillable = ['user_id', 'event', 'channel', 'dashboard_id', 'subject', 'details', 'ip', 'user_agent', 'session_key'];

    protected function casts(): array
    {
        return ['event' => ActivityEvent::class, 'details' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class);
    }

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }

    public static function record(ActivityEvent $event, ?User $user, ?Request $request = null, array $attributes = []): void
    {
        static::create([
            'user_id' => $user?->id,
            'event' => $event,
            'ip' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') ?: null : null,
            ...$attributes,
        ]);
    }

    /**
     * API requests carry a Keycloak access token. A token from a session we have not seen for
     * this user means they signed in again, so log it once. Costs no query while the session stays the same.
     */
    public static function recordTokenSession(User $user, array $claims, Request $request): void
    {
        $key = $claims['sid'] ?? (isset($claims['auth_time']) ? 'auth:'.$claims['sub'].':'.$claims['auth_time'] : null);
        if ($key === null || $user->last_session_key === $key) {
            return;
        }

        static::query()->insertOrIgnore([
            'user_id' => $user->id,
            'event' => ActivityEvent::Login->value,
            'channel' => $claims['azp'] ?? null,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, '') ?: null,
            'session_key' => $key,
            'created_at' => now(),
        ]);

        $user->forceFill(['last_session_key' => $key])->saveQuietly();
    }

    /** "App" for the mobile client, "Admin" for this console, otherwise the client id as is. */
    public function channelLabel(): ?string
    {
        return match ($this->channel) {
            null => null,
            'mizan-mobile' => 'App',
            'mizan-admin' => 'Admin console',
            default => $this->channel,
        };
    }
}
