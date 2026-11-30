<?php

namespace App\Texts;

use App\Models\AppLanguage;
use App\Models\AppTextBase;
use App\Models\AppTextOverride;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The app's texts, changed and translated without a new app version. The app keeps its own texts (compiled from
 * its .arb files) and shows a text set here in their place, per language; a language added here falls back to
 * English for what has no text yet.
 *
 * The texts the app ships are imported from its .arb files so the admin can show them next to each other and
 * check that a text keeps its {placeholders}. Only the texts set here go to the app.
 */
class AppTexts
{
    public const FALLBACK = 'en';

    private const CACHE_KEY = 'app_texts';

    /** @return array{version:string, languages:list<array{code:string,name:string}>, texts:array<string,array<string,string>>} */
    public function forApp(): array
    {
        // Cached as plain arrays: the cache doesn't unserialize objects (cache.serializable_classes)
        $all = Cache::rememberForever(self::CACHE_KEY, function () {
            $texts = [];
            foreach (AppTextOverride::orderBy('locale')->orderBy('key')->get(['locale', 'key', 'text']) as $t) {
                $texts[$t->locale][$t->key] = $t->text;
            }
            $languages = $this->languages();

            return [
                'version' => substr(md5(json_encode([$languages, $texts])), 0, 16),
                'languages' => $languages,
                'texts' => $texts,
            ];
        });

        // An object, so no texts still goes out as {} and not []
        return [...$all, 'texts' => (object) $all['texts']];
    }

    /** @return list<array{code:string, name:string}> English first, then by name. */
    public function languages(): array
    {
        return AppLanguage::orderByRaw('code <> ?', [self::FALLBACK])->orderBy('name')->get(['code', 'name'])
            ->map(fn ($l) => ['code' => $l->code, 'name' => $l->name])->all();
    }

    public function addLanguage(string $code, string $name): void
    {
        $code = strtolower(trim($code));
        $name = trim($name);
        if (! preg_match('/^[a-z]{2,3}$/', $code)) {
            throw ValidationException::withMessages(['newCode' => 'Use the 2 or 3 letter language code, like ms or ar.']);
        }
        if ($name === '' || mb_strlen($name) > 50) {
            throw ValidationException::withMessages(['newName' => 'Give the language its own name, up to 50 characters.']);
        }
        if (AppLanguage::whereKey($code)->exists()) {
            throw ValidationException::withMessages(['newCode' => "The language $code is already there."]);
        }
        AppLanguage::create(['code' => $code, 'name' => $name]);
        $this->forget();
    }

    public function removeLanguage(string $code): void
    {
        if ($code === self::FALLBACK) {
            throw ValidationException::withMessages(['language' => 'English stays: the app falls back to it.']);
        }
        AppLanguage::whereKey($code)->delete();
        $this->forget();
    }

    /**
     * Sets the text of $key in $locale. Empty, or the same as the app's own, removes it so the app uses its own.
     * It must keep the {placeholders} of the English text.
     */
    public function set(string $locale, string $key, string $text, ?User $by): void
    {
        $english = AppTextBase::where(['locale' => self::FALLBACK, 'key' => $key])->value('text');
        if ($english === null) {
            throw ValidationException::withMessages(['text' => "The app has no text $key."]);
        }
        if (! AppLanguage::whereKey($locale)->exists()) {
            throw ValidationException::withMessages(['text' => "Add the language $locale first."]);
        }
        $text = trim(str_replace("\r\n", "\n", $text));
        $own = AppTextBase::where(['locale' => $locale, 'key' => $key])->value('text');
        if ($text === '' || $text === $own) {
            AppTextOverride::where(['locale' => $locale, 'key' => $key])->delete();
        } else {
            if ($problem = self::problem($text, $english)) {
                throw ValidationException::withMessages(['text' => $problem]);
            }
            AppTextOverride::updateOrCreate(['locale' => $locale, 'key' => $key], ['text' => $text, 'updated_by' => $by?->id]);
        }
        $this->forget();
    }

    /**
     * Reads an .arb file. As the app's own texts ($base), it replaces what the app ships in that language;
     * otherwise each text that differs from the app's own is set, and the rest go back to the app's own.
     * Texts that would break a placeholder are skipped and listed.
     *
     * @return array{saved:int, same:int, skipped:list<string>}
     */
    public function importArb(string $locale, string $json, bool $base, ?User $by): array
    {
        $arb = json_decode($json, true);
        if (! is_array($arb)) {
            throw ValidationException::withMessages(['file' => 'That is not an .arb file (JSON).']);
        }
        $texts = array_filter($arb, fn ($v, $k) => is_string($v) && ! str_starts_with($k, '@'), ARRAY_FILTER_USE_BOTH);
        if ($texts === []) {
            throw ValidationException::withMessages(['file' => 'The file has no texts.']);
        }

        if ($base) {
            DB::transaction(function () use ($locale, $texts, $arb) {
                AppTextBase::where('locale', $locale)->whereNotIn('key', array_keys($texts))->delete();
                foreach ($texts as $key => $text) {
                    $description = $arb['@'.$key]['description'] ?? null;
                    AppTextBase::updateOrCreate(['locale' => $locale, 'key' => $key], ['text' => $text, 'description' => is_string($description) ? $description : null]);
                }
                // A text set to what the app ships itself is not needed
                foreach (AppTextOverride::where('locale', $locale)->get() as $o) {
                    if (($texts[$o->key] ?? null) === $o->text) {
                        $o->delete();
                    }
                }
            });
            $this->forget();

            return ['saved' => count($texts), 'same' => 0, 'skipped' => []];
        }

        if (! AppLanguage::whereKey($locale)->exists()) {
            throw ValidationException::withMessages(['file' => "Add the language $locale first."]);
        }
        $english = AppTextBase::where('locale', self::FALLBACK)->pluck('text', 'key');
        if ($english->isEmpty()) {
            throw ValidationException::withMessages(['file' => 'Import the app\'s English texts (app_en.arb) first.']);
        }
        $own = AppTextBase::where('locale', $locale)->pluck('text', 'key');
        $count = ['saved' => 0, 'same' => 0, 'skipped' => []];
        DB::transaction(function () use ($locale, $texts, $english, $own, $by, &$count) {
            foreach ($texts as $key => $text) {
                $text = trim(str_replace("\r\n", "\n", $text));
                if (! $english->has($key)) {
                    $count['skipped'][] = "$key: the app has no such text.";
                } elseif ($text === '' || $text === $own->get($key)) {
                    AppTextOverride::where(['locale' => $locale, 'key' => $key])->delete();
                    $count['same']++;
                } elseif ($problem = self::problem($text, $english[$key])) {
                    $count['skipped'][] = "$key: $problem";
                } else {
                    AppTextOverride::updateOrCreate(['locale' => $locale, 'key' => $key], ['text' => $text, 'updated_by' => $by?->id]);
                    $count['saved']++;
                }
            }
        });
        $this->forget();

        return $count;
    }

    /** An .arb file of $locale as the app would show it now: set texts, else the app's own, else English. */
    public function exportArb(string $locale): string
    {
        $english = AppTextBase::where('locale', self::FALLBACK)->orderBy('id')->get();
        $own = AppTextBase::where('locale', $locale)->pluck('text', 'key');
        $set = AppTextOverride::where('locale', $locale)->pluck('text', 'key');
        $arb = ['@@locale' => $locale];
        foreach ($english as $t) {
            $arb[$t->key] = $set[$t->key] ?? $own[$t->key] ?? $t->text;
            if ($t->description) {
                $arb['@'.$t->key] = ['description' => $t->description];
            }
        }

        return json_encode($arb, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    }

    /** Why $text can't stand in for $english: unbalanced braces, or other {placeholders}. Null when fine. */
    public static function problem(string $text, string $english): ?string
    {
        $depth = 0;
        foreach (mb_str_split($text) as $c) {
            $depth += $c === '{' ? 1 : ($c === '}' ? -1 : 0);
            if ($depth < 0) {
                break;
            }
        }
        if ($depth !== 0) {
            return 'A { or } is missing.';
        }
        $want = self::placeholders($english);
        $have = self::placeholders($text);
        if ($missing = array_diff($want, $have)) {
            return 'Keep '.implode(', ', array_map(fn ($p) => '{'.$p.'}', $missing)).'.';
        }
        if ($extra = array_diff($have, $want)) {
            return 'The app has no '.implode(', ', array_map(fn ($p) => '{'.$p.'}', $extra)).' here.';
        }

        return null;
    }

    /** @return list<string> */
    public static function placeholders(string $text): array
    {
        preg_match_all('/\{\s*([A-Za-z_]\w*)\s*[,}]/', $text, $m);

        return array_values(array_unique($m[1]));
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
