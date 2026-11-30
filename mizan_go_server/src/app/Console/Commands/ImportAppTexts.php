<?php

namespace App\Console\Commands;

use App\Texts\AppTexts;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ImportAppTexts extends Command
{
    protected $signature = 'mizan:import-app-texts
        {file* : .arb files of the app (app_en.arb, app_id.arb, …)}
        {--set : Set them as texts over the app\'s own instead of the texts the app ships}';

    protected $description = 'Read the app\'s .arb files: the texts it ships (default) or texts to show over them';

    public function handle(AppTexts $texts): int
    {
        // English first: the other languages are checked against it
        $files = collect($this->argument('file'))->sortBy(fn ($f) => self::locale($f) !== AppTexts::FALLBACK)->values();
        foreach ($files as $file) {
            $locale = self::locale($file);
            $json = @file_get_contents($file);
            if ($locale === null || $json === false) {
                $this->error("$file: can't read it or tell its language (name it app_<code>.arb).");

                return self::FAILURE;
            }
            try {
                $count = $texts->importArb($locale, $json, ! $this->option('set'), null);
            } catch (ValidationException $e) {
                $this->error("$file: ".collect($e->errors())->flatten()->first());

                return self::FAILURE;
            }
            $this->info("$locale: {$count['saved']} saved".($count['same'] ? ", {$count['same']} same as the app's" : '').'.');
            foreach ($count['skipped'] as $line) {
                $this->warn("Skipped $line");
            }
        }

        return self::SUCCESS;
    }

    private static function locale(string $file): ?string
    {
        $json = json_decode((string) @file_get_contents($file), true);
        if (is_array($json) && is_string($json['@@locale'] ?? null)) {
            return $json['@@locale'];
        }

        return preg_match('/app_([a-z]{2,3})\.arb$/', $file, $m) ? $m[1] : null;
    }
}
