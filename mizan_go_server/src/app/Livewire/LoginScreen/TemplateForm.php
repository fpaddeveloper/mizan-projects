<?php

namespace App\Livewire\LoginScreen;

use App\Images\InvalidImage;
use App\LoginScreen\HijriCalendar;
use App\LoginScreen\LoginImages;
use App\LoginScreen\LoginPreset;
use App\LoginScreen\LoginScreen;
use App\Models\LoginTemplate;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * A login look for a day the app has no drawing for (Hari Pahlawan, HUT RI...): an uploaded
 * illustration, colors and text. Events pick it, so it can be used again every year.
 */
#[Title('Login Template')]
class TemplateForm extends Component
{
    use WithFileUploads;

    private const COLOR = 'regex:/^#[0-9a-fA-F]{6}$/';

    public ?int $templateId = null;

    public string $name = '';

    public string $headline = '';

    public string $message = '';

    public string $dateLabel = '';

    public string $background = '#7A1F1F';

    public string $accent = '#E9B44C';

    public $hero = null;

    public bool $removeHero = false;

    public ?string $currentHero = null;

    public int $usedBy = 0;

    public function mount(?int $id = null): void
    {
        if ($id === null) {
            return;
        }
        $template = LoginTemplate::withCount('themes')->findOrFail($id);
        $this->templateId = $template->id;
        $this->name = $template->name;
        $this->headline = $template->headline;
        $this->message = (string) $template->message;
        $this->dateLabel = (string) $template->date_label;
        $this->background = $template->background;
        $this->accent = $template->accent;
        $this->currentHero = LoginImages::url($template->hero_path);
        $this->usedBy = $template->themes_count;
    }

    public function save(LoginImages $images)
    {
        foreach (['name', 'headline', 'message', 'dateLabel', 'background', 'accent'] as $field) {
            $this->{$field} = trim($this->{$field});
        }
        $this->headline = preg_replace("/\r\n?/", "\n", $this->headline);
        $this->dateLabel = mb_strtoupper($this->dateLabel);
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'headline' => ['required', 'string', 'max:60'],
            'message' => ['nullable', 'string', 'max:120'],
            'dateLabel' => ['nullable', 'string', 'max:20'],
            'background' => ['required', self::COLOR],
            'accent' => ['required', self::COLOR],
            'hero' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'name.required' => 'Name the template, e.g. Hari Pahlawan.',
            'headline.required' => 'Write the greeting, e.g. Selamat Hari Pahlawan.',
            'regex' => 'Use a color like #7A1F1F.',
        ]);
        if (substr_count($this->headline, "\n") > 2) {
            $this->addError('headline', 'Keep the greeting to three lines at most.');

            return null;
        }

        $template = $this->templateId ? LoginTemplate::findOrFail($this->templateId) : new LoginTemplate;
        try {
            $heroPath = match (true) {
                (bool) $this->hero => $images->store($this->hero),
                $this->removeHero => null,
                default => $template->hero_path,
            };
        } catch (InvalidImage $e) {
            $this->addError('hero', $e->getMessage());

            return null;
        }

        $oldHero = $template->hero_path;
        $template->fill([
            'name' => $this->name,
            'headline' => $this->headline,
            'message' => $this->message ?: null,
            'date_label' => $this->dateLabel ?: null,
            'background' => strtoupper($this->background),
            'accent' => strtoupper($this->accent),
            'hero_path' => $heroPath,
        ]);
        if (! $template->exists) {
            $template->created_by = auth()->id();
        }
        $template->save();
        if ($oldHero !== $heroPath) {
            $images->delete($oldHero);
        }

        session()->flash('success', "Template \"{$template->name}\" was saved.");

        return $this->redirectRoute('login-screen.index', navigate: true);
    }

    /** Only when no event uses it. */
    public function delete(LoginImages $images)
    {
        $template = LoginTemplate::withCount('themes')->findOrFail($this->templateId);
        if ($template->themes_count > 0) {
            $this->addError('delete', 'Events use this template. Delete them or pick another template first.');

            return null;
        }
        $template->delete();
        $images->delete($template->hero_path);
        session()->flash('success', "Template \"{$template->name}\" was deleted.");

        return $this->redirectRoute('login-screen.index', navigate: true);
    }

    public function render(LoginScreen $screen)
    {
        $background = preg_match('/^#[0-9a-fA-F]{6}$/', $this->background) ? $this->background : LoginPreset::Plain->background();
        $tz = config('push.timezone');

        return view('livewire.login-screen.template-form', [
            'preview' => [
                'background' => $background,
                'ink' => LoginScreen::inkOn($background),
                'accent' => preg_match('/^#[0-9a-fA-F]{6}$/', $this->accent) ? $this->accent : LoginPreset::Plain->accent(),
                'headline' => $this->headline !== '' ? $this->headline : "Selamat Hari\nPahlawan.",
                'message' => $this->message,
                'dateLabel' => $this->dateLabel !== '' ? $this->dateLabel : 'HIJRI',
                'dateValue' => app(HijriCalendar::class)->format(now($tz), $screen->hijriOffset()),
                'today' => now($tz)->format('D, j M Y'),
                'hero' => $this->hero && method_exists($this->hero, 'isPreviewable') && $this->hero->isPreviewable()
                    ? $this->hero->temporaryUrl()
                    : ($this->removeHero ? null : $this->currentHero),
            ],
        ]);
    }
}
