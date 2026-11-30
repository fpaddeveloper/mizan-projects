<?php

namespace App\LoginScreen;

use App\Models\Campaign;
use App\Models\LoginTheme;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the app's login screen gets from `GET /api/login/screen`: the admin's
 * themes (merged with their template), the campaign banners ticked for the
 * login screen, and the Hijri correction. Events and banners that start within
 * [LOOKAHEAD_DAYS] are sent too, because the app keeps the last answer and
 * switches on the right day even without a connection.
 */
class LoginScreen
{
    private const SETTING = 'login_screen';

    private const LOOKAHEAD_DAYS = 45;

    public function hijriOffset(): int
    {
        return (int) (Setting::find(self::SETTING)?->value['hijri_offset'] ?? 0);
    }

    public function saveHijriOffset(int $days, ?User $by): void
    {
        $setting = Setting::find(self::SETTING);
        Setting::updateOrCreate(
            ['key' => self::SETTING],
            ['value' => [...($setting?->value ?? []), 'hijri_offset' => $days], 'updated_by' => $by?->id],
        );
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        $now = now();
        $soon = $now->copy()->addDays(self::LOOKAHEAD_DAYS);

        $themes = LoginTheme::with('template')->where('active', true)
            ->where(fn (Builder $q) => $q->whereNull('starts_at')
                ->orWhere(fn (Builder $q) => $q->where('starts_at', '<=', $soon)->where('ends_at', '>', $now)))
            ->orderBy('starts_at')
            ->get();

        // Everyone sees them here, before signing in: the campaign's audience doesn't apply
        $banners = Campaign::where('active', true)
            ->where('show_on_login', true)
            ->where('starts_at', '<=', $soon)
            ->where('ends_at', '>', $now)
            ->orderByDesc('priority')
            ->orderByDesc('id')
            ->get();

        return [
            'themes' => $themes->map(fn (LoginTheme $t) => [
                // An app that doesn't know "plain" yet skips the theme and keeps the time of day
                'preset' => $t->template ? LoginPreset::Plain->value : $t->preset->value,
                'starts_at' => $t->starts_at?->toIso8601String(),
                'ends_at' => $t->ends_at?->toIso8601String(),
                'headline' => $t->headline ?? $t->template?->headline,
                'message' => $t->message ?? $t->template?->message,
                'date_label' => $t->date_label ?? $t->template?->date_label,
                'date_value' => $t->date_value,
                'background' => $t->background ?? $t->template?->background,
                'accent' => $t->accent ?? $t->template?->accent,
                'hero_image_url' => LoginImages::path($t->hero_path ?? $t->template?->hero_path),
            ])->values()->all(),
            'banners' => $banners->map(fn (Campaign $c) => [
                'image_url' => Campaign::imagePath($c->banner_path),
                'alt_text' => $c->alt_text,
                'priority' => $c->priority,
                'starts_at' => $c->starts_at->toIso8601String(),
                'ends_at' => $c->ends_at->toIso8601String(),
            ])->values()->all(),
            'hijri_offset' => $this->hijriOffset(),
        ];
    }

    /** Navy text on light backgrounds, white on dark ones; the same rule as the app. */
    public static function inkOn(string $hex): string
    {
        $channel = function (string $part): float {
            $c = hexdec($part) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        $hex = ltrim($hex, '#');
        $luminance = 0.2126 * $channel(substr($hex, 0, 2)) + 0.7152 * $channel(substr($hex, 2, 2)) + 0.0722 * $channel(substr($hex, 4, 2));

        return $luminance < 0.3 ? '#FFFFFF' : '#0B1F44';
    }
}
