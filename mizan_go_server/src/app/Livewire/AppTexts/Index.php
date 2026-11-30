<?php

namespace App\Livewire\AppTexts;

use App\Models\AppLanguage;
use App\Models\AppTextBase;
use App\Models\AppTextOverride;
use App\Texts\AppTexts;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Every text of the app, per language: the app's own next to the one set here. A text is saved when its field
 * is left; emptying it gives the app its own text back. .arb files go in and out for translators.
 */
#[Title('App Texts')]
class Index extends Component
{
    use WithFileUploads;

    private const PER_PAGE = 40;

    #[Url(as: 'lang')]
    public string $locale = 'id';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** all, set (changed here) or missing (no text in this language yet) */
    #[Url(except: 'all')]
    public string $show = 'all';

    #[Url(except: 1)]
    public int $page = 1;

    /** @var array<string, string> key → text set here, for the rows on this page */
    public array $edits = [];

    public string $newCode = '';

    public string $newName = '';

    public $file = null;

    public bool $asBase = false;

    public function mount(): void
    {
        if (! AppLanguage::whereKey($this->locale)->exists()) {
            $this->locale = AppTexts::FALLBACK;
        }
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    public function updatedShow(): void
    {
        $this->page = 1;
    }

    public function pick(string $locale): void
    {
        $this->locale = $locale;
        $this->page = 1;
        $this->resetErrorBag();
    }

    public function goTo(int $page): void
    {
        $this->page = max(1, $page);
    }

    /** A field was left: save that one text. */
    public function updatedEdits(string $value, string $key, AppTexts $texts): void
    {
        try {
            $texts->set($this->locale, $key, $value, auth()->user());
            $this->resetErrorBag("edits.$key");
        } catch (ValidationException $e) {
            $this->addError("edits.$key", collect($e->errors())->flatten()->first());
        }
    }

    public function addLanguage(AppTexts $texts): void
    {
        $texts->addLanguage($this->newCode, $this->newName);
        session()->flash('success', 'Language '.trim($this->newName).' added. Fill in its texts here, or download the .arb file, translate it and upload it back.');
        $this->locale = strtolower(trim($this->newCode));
        $this->reset('newCode', 'newName');
        $this->page = 1;
    }

    public function removeLanguage(AppTexts $texts): void
    {
        $name = AppLanguage::whereKey($this->locale)->value('name');
        $texts->removeLanguage($this->locale);
        session()->flash('success', "$name removed with its texts.");
        $this->locale = AppTexts::FALLBACK;
        $this->page = 1;
    }

    public function import(AppTexts $texts): void
    {
        $this->validate(['file' => ['required', 'file', 'max:2048']], [], ['file' => '.arb file']);
        try {
            $count = $texts->importArb($this->locale, (string) file_get_contents($this->file->getRealPath()), $this->asBase, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('file', collect($e->errors())->flatten()->first());

            return;
        }
        $language = AppLanguage::whereKey($this->locale)->value('name');
        session()->flash('success', $this->asBase
            ? "The app's own $language texts are updated: {$count['saved']} texts."
            : "$language: {$count['saved']} texts set, {$count['same']} same as the app's own.".($count['skipped'] ? ' Skipped: '.implode(' ', array_slice($count['skipped'], 0, 5)).(count($count['skipped']) > 5 ? ' …' : '') : ''));
        $this->reset('file', 'asBase');
    }

    public function download(AppTexts $texts)
    {
        $arb = $texts->exportArb($this->locale);

        return response()->streamDownload(fn () => print ($arb), "app_{$this->locale}.arb", ['Content-Type' => 'application/json; charset=UTF-8']);
    }

    public function render(AppTexts $texts)
    {
        $english = AppTextBase::where('locale', AppTexts::FALLBACK)->orderBy('id')->get(['key', 'text', 'description']);
        $own = $this->locale === AppTexts::FALLBACK ? collect() : AppTextBase::where('locale', $this->locale)->pluck('text', 'key');
        $set = AppTextOverride::with('editor:id,name')->where('locale', $this->locale)->get()->keyBy('key');

        $term = mb_strtolower(trim($this->search));
        $rows = $english->filter(function ($t) use ($term, $own, $set) {
            $mine = $set[$t->key]->text ?? null;
            if ($this->show === 'set' && $mine === null) {
                return false;
            }
            if ($this->show === 'missing' && ($mine !== null || $own->has($t->key) || $this->locale === AppTexts::FALLBACK)) {
                return false;
            }

            return $term === '' || Str::contains(mb_strtolower($t->key.' '.$t->text.' '.$own->get($t->key).' '.$mine), $term);
        })->values();

        $pages = max(1, (int) ceil($rows->count() / self::PER_PAGE));
        $this->page = min($this->page, $pages);
        $visible = $rows->slice(($this->page - 1) * self::PER_PAGE, self::PER_PAGE)->values();
        $this->edits = $visible->mapWithKeys(fn ($t) => [$t->key => $set[$t->key]->text ?? ''])->all();

        $languages = $texts->languages();
        $hasOwn = $this->locale === AppTexts::FALLBACK || $own->isNotEmpty();

        return view('livewire.app-texts.index', [
            'languages' => $languages,
            'language' => collect($languages)->firstWhere('code', $this->locale),
            'rows' => $visible,
            'own' => $own,
            'set' => $set,
            'hasOwn' => $hasOwn,
            'total' => $english->count(),
            'found' => $rows->count(),
            'setCount' => $set->count(),
            'pages' => $pages,
            'isEnglish' => $this->locale === AppTexts::FALLBACK,
        ]);
    }
}
