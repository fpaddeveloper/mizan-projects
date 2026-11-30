<?php

namespace App\Livewire\LoginScreen;

use App\Images\InvalidImage;
use App\LoginScreen\HijriCalendar;
use App\LoginScreen\LoginImages;
use App\LoginScreen\LoginPreset;
use App\LoginScreen\LoginScreen;
use App\Models\LoginTemplate;
use App\Models\LoginTheme;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * An event look of the login screen (with dates), or new text and colors for one time of day.
 * An event starts from a built-in drawing or from an admin's template; empty fields keep
 * the template's or the app's value.
 */
#[Title('Login Theme')]
class ThemeForm extends Component
{
    use WithFileUploads;

    private const COLOR = 'regex:/^#[0-9a-fA-F]{6}$/';

    private const TEMPLATE = 'template:';

    public ?int $themeId = null;

    /** Event with dates, or one time of day without */
    public bool $event = true;

    /** A preset key ("ramadan") or "template:{id}" */
    public string $art = 'ramadan';

    public string $name = '';

    // Local time in push.timezone, from <input type="datetime-local">
    public string $startsAt = '';

    public string $endsAt = '';

    public string $headline = '';

    public string $message = '';

    public string $dateLabel = '';

    public string $dateValue = '';

    public string $background = '';

    public string $accent = '';

    public bool $active = true;

    public $hero = null;

    public bool $removeHero = false;

    public ?string $currentHero = null;

    public function mount(?int $id = null, ?string $preset = null): void
    {
        // "Every day" cards link to ?preset=morning; a template's "New event" to ?template=3
        $preset ??= request()->query('preset');
        $templateId = (int) request()->query('template');
        $tz = config('push.timezone');
        $theme = match (true) {
            $id !== null => LoginTheme::findOrFail($id),
            // A time of day has one row at most: edit it if it is there
            LoginPreset::tryFrom((string) $preset)?->isTimeOfDay() === true => LoginTheme::defaults()->where('preset', $preset)->first(),
            default => null,
        };

        if ($theme === null) {
            $known = LoginPreset::tryFrom((string) $preset);
            $this->event = ! $known?->isTimeOfDay();
            $this->art = match (true) {
                $templateId > 0 && LoginTemplate::whereKey($templateId)->exists() => self::TEMPLATE.$templateId,
                $known !== null && $known !== LoginPreset::Plain => $known->value,
                default => 'ramadan',
            };
            if ($this->event) {
                $start = now($tz)->addDay()->startOfDay();
                $this->startsAt = $start->format('Y-m-d\TH:i');
                $this->endsAt = $start->copy()->addDay()->format('Y-m-d\TH:i');
            }

            return;
        }

        $this->themeId = $theme->id;
        $this->event = $theme->isEvent();
        $this->art = $theme->login_template_id ? self::TEMPLATE.$theme->login_template_id : $theme->preset->value;
        $this->name = (string) $theme->name;
        $this->startsAt = $theme->starts_at?->timezone($tz)->format('Y-m-d\TH:i') ?? '';
        $this->endsAt = $theme->ends_at?->timezone($tz)->format('Y-m-d\TH:i') ?? '';
        $this->headline = (string) $theme->headline;
        $this->message = (string) $theme->message;
        $this->dateLabel = (string) $theme->date_label;
        $this->dateValue = (string) $theme->date_value;
        $this->background = (string) $theme->background;
        $this->accent = (string) $theme->accent;
        $this->active = $theme->active;
        $this->currentHero = LoginImages::url($theme->hero_path);
    }

    private function template(): ?LoginTemplate
    {
        return str_starts_with($this->art, self::TEMPLATE)
            ? LoginTemplate::find((int) substr($this->art, strlen(self::TEMPLATE)))
            : null;
    }

    private function preset(): LoginPreset
    {
        return $this->template() ? LoginPreset::Plain : (LoginPreset::tryFrom($this->art) ?? LoginPreset::Ramadan);
    }

    public function save(LoginImages $images)
    {
        foreach (['name', 'headline', 'message', 'dateLabel', 'dateValue', 'background', 'accent'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
        $this->headline = preg_replace("/\r\n?/", "\n", $this->headline);
        $this->dateLabel = mb_strtoupper($this->dateLabel);

        $choices = $this->event
            ? [...array_keys(LoginPreset::options(false)), ...array_keys(LoginPreset::options(true)),
                ...LoginTemplate::pluck('id')->map(fn ($id) => self::TEMPLATE.$id)->all()]
            : array_keys(LoginPreset::options(true));
        $this->validate([
            'art' => ['required', Rule::in($choices)],
            'name' => [$this->event ? 'required' : 'nullable', 'string', 'max:120'],
            'startsAt' => [Rule::requiredIf($this->event), 'nullable', 'date'],
            'endsAt' => [Rule::requiredIf($this->event), 'nullable', 'date', 'after:startsAt'],
            'headline' => ['nullable', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:120'],
            'dateLabel' => ['nullable', 'string', 'max:20'],
            'dateValue' => ['nullable', 'string', 'max:40'],
            'background' => ['nullable', self::COLOR],
            'accent' => ['nullable', self::COLOR],
            'hero' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'art.in' => 'Pick a template from the list.',
            'name.required' => 'Give the event a name, e.g. Hari Pahlawan 2026.',
            'startsAt.required' => 'Pick when the event starts.',
            'endsAt.required' => 'Pick when the event ends.',
            'endsAt.after' => 'The end must be after the start.',
            'regex' => 'Use a color like #0E3B43.',
        ]);
        if (substr_count($this->headline, "\n") > 2) {
            $this->addError('headline', 'Keep the greeting to three lines at most.');

            return null;
        }

        $theme = $this->themeId ? LoginTheme::findOrFail($this->themeId) : new LoginTheme;
        if (! $this->event && ! $theme->exists && LoginTheme::defaults()->where('preset', $this->art)->exists()) {
            $this->addError('art', 'This time of day was already changed. Edit it from the Login Screen page.');

            return null;
        }

        try {
            $heroPath = match (true) {
                (bool) $this->hero => $images->store($this->hero),
                $this->removeHero => null,
                default => $theme->hero_path,
            };
        } catch (InvalidImage $e) {
            $this->addError('hero', $e->getMessage());

            return null;
        }

        $tz = config('push.timezone');
        $oldHero = $theme->hero_path;
        $template = $this->event ? $this->template() : null;
        $theme->fill([
            'preset' => $this->preset()->value,
            'login_template_id' => $template?->id,
            'name' => $this->name ?: null,
            'starts_at' => $this->event ? Carbon::parse($this->startsAt, $tz)->utc() : null,
            'ends_at' => $this->event ? Carbon::parse($this->endsAt, $tz)->utc() : null,
            'headline' => $this->headline ?: null,
            'message' => $this->message ?: null,
            'date_label' => $this->dateLabel ?: null,
            'date_value' => $this->dateValue ?: null,
            'background' => $this->background ? strtoupper($this->background) : null,
            'accent' => $this->accent ? strtoupper($this->accent) : null,
            'hero_path' => $heroPath,
            'active' => $this->event ? $this->active : true,
        ]);
        if (! $theme->exists) {
            $theme->created_by = auth()->id();
        }
        $theme->save();
        if ($oldHero !== $heroPath) {
            $images->delete($oldHero);
        }

        session()->flash('success', "\"{$theme->title()}\" was saved.");

        return $this->redirectRoute('login-screen.index', navigate: true);
    }

    /** Events go away; a time of day goes back to the app's built-in look. */
    public function delete(LoginImages $images)
    {
        $theme = LoginTheme::findOrFail($this->themeId);
        $theme->delete();
        $images->delete($theme->hero_path);
        session()->flash('success', $theme->isEvent()
            ? "\"{$theme->title()}\" was deleted."
            : "{$theme->preset->label()} is back to the built-in look.");

        return $this->redirectRoute('login-screen.index', navigate: true);
    }

    public function render(LoginScreen $screen)
    {
        $template = $this->template();
        $preset = $this->preset();
        $tz = config('push.timezone');
        $day = $this->event && $this->startsAt !== '' ? Carbon::parse($this->startsAt, $tz) : now($tz);
        $valid = fn (string $hex) => (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $hex);

        // What shows when a field is left empty
        $fallback = [
            'background' => $template?->background ?? $preset->background(),
            'accent' => $template?->accent ?? $preset->accent(),
            'headline' => $template?->headline ?? $preset->headline(),
            'message' => $template ? (string) $template->message : str_replace('{saka}', (string) ($day->year - 78), $preset->message()),
            'dateLabel' => $template?->date_label ?? $preset->dateLabel(),
            'dateValue' => match ($preset) {
                LoginPreset::Nyepi => (string) ($day->year - 78),
                LoginPreset::Imlek => (string) ($day->year + 551),
                default => app(HijriCalendar::class)->format($day, $screen->hijriOffset()),
            },
        ];
        $background = $valid($this->background) ? $this->background : $fallback['background'];
        $uploaded = $this->hero && method_exists($this->hero, 'isPreviewable') && $this->hero->isPreviewable()
            ? $this->hero->temporaryUrl()
            : ($this->removeHero ? null : $this->currentHero);

        return view('livewire.login-screen.theme-form', [
            'presetCase' => $preset,
            'builtIn' => LoginPreset::options(false) + LoginPreset::options(true),
            'templates' => LoginTemplate::orderBy('name')->pluck('name', 'id'),
            'chosenTemplate' => $template,
            'fallback' => $fallback,
            'preview' => [
                'background' => $background,
                'ink' => LoginScreen::inkOn($background),
                'accent' => $valid($this->accent) ? $this->accent : $fallback['accent'],
                'headline' => $this->headline !== '' ? $this->headline : $fallback['headline'],
                'message' => $this->message !== '' ? $this->message : $fallback['message'],
                'dateLabel' => $this->dateLabel !== '' ? mb_strtoupper($this->dateLabel) : $fallback['dateLabel'],
                'dateValue' => $this->dateValue !== '' ? $this->dateValue : $fallback['dateValue'],
                'today' => $day->format('D, j M Y'),
                'hero' => $uploaded ?? LoginImages::url($template?->hero_path),
            ],
        ]);
    }
}
