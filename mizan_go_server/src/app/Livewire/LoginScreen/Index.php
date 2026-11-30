<?php

namespace App\Livewire\LoginScreen;

use App\LoginScreen\HijriCalendar;
use App\LoginScreen\LoginImages;
use App\LoginScreen\LoginPreset;
use App\LoginScreen\LoginScreen;
use App\Models\Campaign;
use App\Models\LoginTemplate;
use App\Models\LoginTheme;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The app's login screen: text of each time of day, events, templates, banners and the Hijri date. */
#[Title('Login Screen')]
class Index extends Component
{
    public int $hijriOffset = 0;

    public function mount(LoginScreen $screen): void
    {
        $this->hijriOffset = $screen->hijriOffset();
    }

    public function saveHijriOffset(LoginScreen $screen): void
    {
        $this->validate(['hijriOffset' => ['required', 'integer', 'between:-2,2']]);
        $screen->saveHijriOffset($this->hijriOffset, auth()->user());
        session()->flash('success', 'The Hijri date was saved.');
    }

    public function setThemeActive(int $id, bool $active): void
    {
        $theme = LoginTheme::findOrFail($id);
        $theme->update(['active' => $active]);
        session()->flash('success', $active ? "\"{$theme->title()}\" is back on." : "\"{$theme->title()}\" is paused.");
    }

    /** Ticks a campaign banner on or off the login screen. */
    public function setOnLogin(int $id, bool $show): void
    {
        $campaign = Campaign::findOrFail($id);
        $campaign->update(['show_on_login' => $show]);
        session()->flash('success', $show ? "\"{$campaign->title}\" shows on the login screen." : "\"{$campaign->title}\" no longer shows on the login screen.");
    }

    public function render()
    {
        $now = now();
        $tz = config('push.timezone');
        $defaults = LoginTheme::defaults()->get()->keyBy(fn (LoginTheme $t) => $t->preset->value);

        return view('livewire.login-screen.index', [
            'timesOfDay' => collect(LoginPreset::cases())->filter->isTimeOfDay()->map(function (LoginPreset $p) use ($defaults) {
                $theme = $defaults->get($p->value);
                $background = $theme?->background ?? $p->background();

                return [
                    'preset' => $p,
                    'theme' => $theme,
                    'look' => [
                        'background' => $background,
                        'ink' => LoginScreen::inkOn($background),
                        'accent' => $theme?->accent ?? $p->accent(),
                        'headline' => $theme?->headline ?? $p->headline(),
                        'message' => $theme?->message ?? $p->message(),
                        'hero' => LoginImages::url($theme?->hero_path),
                    ],
                ];
            }),
            'events' => LoginTheme::events()
                ->with('template')
                ->orderByRaw('case when active and starts_at <= ? and ends_at > ? then 0 when active and starts_at > ? then 1 else 2 end', [$now, $now, $now])
                ->orderBy('starts_at')
                ->get(),
            'templates' => LoginTemplate::withCount('themes')->orderBy('name')->get()->map(fn (LoginTemplate $t) => [
                'template' => $t,
                'look' => [
                    'background' => $t->background,
                    'ink' => LoginScreen::inkOn($t->background),
                    'accent' => $t->accent,
                    'headline' => $t->headline,
                    'message' => (string) $t->message,
                    'hero' => LoginImages::url($t->hero_path),
                ],
            ]),
            // Templates drawn by the app (Ramadan, Nyepi, Imlek): shown with the admin's, but not editable
            'builtInTemplates' => collect(LoginPreset::options(false))->keys()->map(function (string $key) {
                $p = LoginPreset::from($key);

                return [
                    'preset' => $p,
                    'events' => LoginTheme::events()->whereNull('login_template_id')->where('preset', $key)->count(),
                    'look' => [
                        'background' => $p->background(),
                        'ink' => LoginScreen::inkOn($p->background()),
                        'accent' => $p->accent(),
                        'headline' => $p->headline(),
                        'message' => str_replace('{saka}', (string) (now()->year - 78), $p->message()),
                        'hero' => null,
                    ],
                ];
            }),
            // Campaigns that still run or are coming, ticked ones first
            'campaigns' => Campaign::where('ends_at', '>', $now)
                ->orderByDesc('show_on_login')
                ->orderByDesc('priority')
                ->orderBy('starts_at')
                ->get(),
            'hijriToday' => app(HijriCalendar::class)->format(now($tz), $this->hijriOffset),
            'timezone' => $tz,
        ]);
    }
}
