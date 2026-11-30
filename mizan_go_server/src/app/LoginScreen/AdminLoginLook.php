<?php

namespace App\LoginScreen;

use App\Models\LoginTheme;
use Carbon\CarbonInterface;

/**
 * The admin console's sign-in page dressed like the app's login screen: the event theme that is on now, else the
 * time-of-day look in Jakarta time, with the admin's changes to it.
 */
final class AdminLoginLook
{
    public const TIMEZONE = 'Asia/Jakarta';

    public function __construct(private LoginScreen $screen) {}

    /** @return array{preset: string, background: string, accent: string, ink: string, headline: string, message: string, date: string, hijri: string, image: ?string} */
    public function at(CarbonInterface $now): array
    {
        $now = $now->copy()->setTimezone(self::TIMEZONE);
        $timeOfDay = match (true) {
            $now->hour >= 4 && $now->hour < 11 => LoginPreset::Morning,
            $now->hour >= 11 && $now->hour < 15 => LoginPreset::Noon,
            $now->hour >= 15 && $now->hour < 18 => LoginPreset::Dusk,
            default => LoginPreset::Night,
        };

        $active = LoginTheme::with('template')->where('active', true);
        $theme = (clone $active)->events()->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->orderByDesc('starts_at')->first()
            ?? (clone $active)->defaults()->where('preset', $timeOfDay->value)->whereNull('login_template_id')->latest('id')->first();
        $preset = $theme ? ($theme->template ? LoginPreset::Plain : $theme->preset) : $timeOfDay;
        $background = $theme?->backgroundShown() ?? $preset->background();
        $message = $theme?->message ?? $theme?->template?->message ?? $preset->message();

        return [
            'preset' => $preset->value,
            'background' => $background,
            'accent' => $theme?->accent ?? $theme?->template?->accent ?? $preset->accent(),
            'ink' => LoginScreen::inkOn($background),
            'headline' => $theme?->headlineShown() ?? $preset->headline(),
            'message' => str_replace('{saka}', (string) ($now->year - 78), $message),
            'date' => strtoupper($now->format('D j M')),
            'hijri' => strtoupper(HijriDate::format($now, $this->screen->hijriOffset())),
            'image' => LoginImages::path($theme?->hero_path ?? $theme?->template?->hero_path),
        ];
    }
}
