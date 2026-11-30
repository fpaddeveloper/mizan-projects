<?php

namespace App\AppGate;

use App\Live\LiveUpdates;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Locks the mobile app: during maintenance nobody can use it, and an app older than the
 * platform's minimum version must be updated first. A newer "latest" version is only offered.
 */
class AppGate
{
    public const KEY = 'app_gate';

    public const PLATFORMS = ['android' => 'Android', 'ios' => 'iOS'];

    private const CACHE_KEY = 'setting:app_gate';

    /** @return array{maintenance: array{active: bool, message: ?string, ends_at: ?string, allow_admins: bool}, update_message: ?string, platforms: array<string, array{min_version: ?string, latest_version: ?string, store_url: ?string}>} */
    public function settings(): array
    {
        $saved = Cache::remember(self::CACHE_KEY, 60, fn () => Setting::find(self::KEY)?->value ?? []);

        return [
            'maintenance' => [
                'active' => (bool) ($saved['maintenance']['active'] ?? false),
                'message' => $saved['maintenance']['message'] ?? null,
                'ends_at' => $saved['maintenance']['ends_at'] ?? null,
                'allow_admins' => (bool) ($saved['maintenance']['allow_admins'] ?? true),
            ],
            'update_message' => $saved['update_message'] ?? null,
            'platforms' => collect(self::PLATFORMS)->map(fn ($label, $key) => [
                'min_version' => $saved['platforms'][$key]['min_version'] ?? null,
                'latest_version' => $saved['platforms'][$key]['latest_version'] ?? null,
                'store_url' => $saved['platforms'][$key]['store_url'] ?? null,
            ])->all(),
        ];
    }

    public function save(array $settings, ?User $by): void
    {
        Setting::updateOrCreate(['key' => self::KEY], ['value' => $settings, 'updated_by' => $by?->id]);
        Cache::forget(self::CACHE_KEY);
        app(LiveUpdates::class)->everyone(LiveUpdates::GATE);
    }

    public function lastChange(): ?Setting
    {
        return Setting::with('editor:id,name')->find(self::KEY);
    }

    /**
     * What the app on $platform at $version may do. $user is known when the app sends its token;
     * admins can then keep using the app during maintenance to check it before everyone else.
     */
    public function status(?string $platform, ?string $version, ?User $user = null): array
    {
        $settings = $this->settings();
        $maintenance = $settings['maintenance'];
        $release = $settings['platforms'][$platform ?? ''] ?? ['min_version' => null, 'latest_version' => null, 'store_url' => null];
        $current = self::normalize($version);

        $required = $current !== null && $release['min_version'] && version_compare($current, $release['min_version'], '<');
        $recommended = ! $required && $current !== null && $release['latest_version'] && version_compare($current, $release['latest_version'], '<');
        $inMaintenance = $maintenance['active'] && ! ($maintenance['allow_admins'] && $user?->role->canAccessAdmin());

        return [
            'locked' => $inMaintenance || $required,
            'reason' => $inMaintenance ? 'maintenance' : ($required ? 'update_required' : null),
            'maintenance' => [
                'active' => $inMaintenance,
                'message' => $maintenance['message'],
                'ends_at' => $maintenance['ends_at'] ? Carbon::parse($maintenance['ends_at'])->toIso8601String() : null,
            ],
            'update' => [
                'required' => $required,
                'recommended' => $recommended,
                'current_version' => $current,
                'min_version' => $release['min_version'],
                'latest_version' => $release['latest_version'],
                'store_url' => $release['store_url'],
                'message' => $settings['update_message'],
            ],
        ];
    }

    /** "1.4.2+37" (or "1.4.2 37" when + arrived as a space) -> "1.4.2"; null when it is not a version at all. */
    public static function normalize(?string $version): ?string
    {
        $version = preg_split('/[+\s]/', trim((string) $version))[0];

        return preg_match('/^\d+(\.\d+){0,2}$/', $version) ? $version : null;
    }
}
