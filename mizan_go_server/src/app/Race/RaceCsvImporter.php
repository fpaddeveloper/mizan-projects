<?php

namespace App\Race;

use App\Models\RaceUpload;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Imports a Position or Acquisition CSV exported from the sales report.
 *
 * Expected columns (header names, any order, any case):
 *   id, Date, marketing_name, Volume Posisi | Volume Akuisisi, Sales Name, Jabatan, Kode Jabatan
 *
 * - Rows without a sales code ("NULL" or empty) are totals and are skipped.
 * - "-" in a name column means unknown. Codes with no Sales Name anywhere in
 *   the file, and none saved from an earlier upload, aren't sales people
 *   (unassigned or system codes) and are skipped too.
 * - Volumes are Rupiah, stored exactly as in the file; thousands separators
 *   are allowed: "112,322,004".
 * - Uploading a month again either replaces all of that month's values
 *   (RaceImportMode::Replace) or only updates the people in the file
 *   (RaceImportMode::Update).
 * - If any row is invalid, nothing is saved and the problems are listed.
 */
class RaceCsvImporter
{
    private const MAX_PROBLEMS = 10;

    public function import(RaceMetric $metric, string $path, string $filename, ?User $uploader = null, RaceImportMode $mode = RaceImportMode::Replace): RaceUpload
    {
        [$rows, $skipped] = $this->parse($metric, $path);
        $named = $this->withoutUnnamed($rows);
        $skipped += count($rows) - count($named);
        if ($named === []) {
            throw new RaceImportException($rows === []
                ? 'The file has no rows with a sales code.'
                : 'The file has no rows with a Sales Name.');
        }
        $rows = $named;

        $upload = DB::transaction(function () use ($metric, $rows, $skipped, $filename, $uploader, $mode) {
            $now = now();
            $this->savePeople($rows, $now);

            if ($mode === RaceImportMode::Replace) {
                DB::table('sales_volumes')
                    ->where('metric', $metric->value)
                    ->whereIn('date', array_unique(array_column($rows, 'date')))
                    ->delete();
            }

            $volumes = array_map(fn (array $row) => [
                'metric' => $metric->value,
                'marketing_name' => $row['marketing_name'],
                'date' => $row['date'],
                'volume' => $row['volume'],
                'created_at' => $now,
                'updated_at' => $now,
            ], array_values($rows));
            foreach (array_chunk($volumes, 500) as $chunk) {
                DB::table('sales_volumes')->upsert($chunk, ['metric', 'marketing_name', 'date'], ['volume', 'updated_at']);
            }

            // Values and people left over from earlier uploads that have no name.
            DB::table('sales_volumes')
                ->where('metric', $metric->value)
                ->whereNotExists(fn ($q) => $q->from('sales_people as p')
                    ->whereColumn('p.marketing_name', 'sales_volumes.marketing_name')
                    ->whereNotNull('p.sales_name'))
                ->delete();
            DB::table('sales_people')
                ->whereNull('sales_name')
                ->whereNotExists(fn ($q) => $q->from('sales_volumes as v')->whereColumn('v.marketing_name', 'sales_people.marketing_name'))
                ->delete();

            $dates = array_column($volumes, 'date');

            return RaceUpload::create([
                'metric' => $metric,
                'mode' => $mode,
                'filename' => $filename,
                'rows_imported' => count($volumes),
                'rows_skipped' => $skipped,
                'first_date' => min($dates),
                'last_date' => max($dates),
                'uploaded_by' => $uploader?->id,
            ]);
        });

        // After the commit, so a ranking read in between cannot be kept under the new version
        RaceBoardService::dataChanged();

        return $upload;
    }

    /**
     * @return array{0: array<string, array{marketing_name: string, date: string, volume: string, sales_name: ?string, jabatan: ?string, kode_jabatan: ?string}>, 1: int}
     */
    public function parse(RaceMetric $metric, string $path): array
    {
        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RaceImportException('The file could not be read.');
        }

        try {
            $first = fgets($handle);
            if ($first === false) {
                throw new RaceImportException('The file is empty.');
            }
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = $this->detectDelimiter($first);
            $columns = $this->columns($metric, str_getcsv($first, $delimiter, '"', ''));

            $rows = [];
            $skipped = 0;
            $problems = [];
            $line = 1;
            while (($cells = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
                $line++;
                if ($cells === [null] || trim(implode('', $cells)) === '') {
                    continue;
                }
                $value = fn (string $key) => isset($columns[$key]) ? trim((string) ($cells[$columns[$key]] ?? '')) : '';

                $code = $value('marketing_name');
                if ($code === '' || strcasecmp($code, 'NULL') === 0) {
                    $skipped++;

                    continue;
                }

                $date = $this->date($value('date'));
                $volume = $this->volume($value('volume'));
                if ($date === null) {
                    $problems[] = "Line {$line}: date \"{$value('date')}\" is not a date like 12/31/2025.";
                }
                if ($volume === null) {
                    $problems[] = "Line {$line}: {$metric->csvColumn()} \"{$value('volume')}\" is not a number.";
                }
                if (strlen($code) > 50) {
                    $problems[] = "Line {$line}: marketing_name is longer than 50 characters.";
                }
                if (count($problems) >= self::MAX_PROBLEMS) {
                    break;
                }
                if ($date === null || $volume === null) {
                    continue;
                }

                $rows["{$code}|{$date}"] = [
                    'marketing_name' => $code,
                    'date' => $date,
                    'volume' => $volume,
                    'sales_name' => $this->text($value('sales_name')),
                    'jabatan' => $this->text($value('jabatan')),
                    'kode_jabatan' => $this->text($value('kode_jabatan')),
                ];
            }
        } finally {
            fclose($handle);
        }

        if ($problems !== []) {
            throw new RaceImportException('Some rows have problems. Fix them and upload again; nothing was saved.', $problems);
        }

        return [$rows, $skipped];
    }

    /** Drops codes that have no Sales Name in the file or in the database. */
    private function withoutUnnamed(array $rows): array
    {
        $named = [];
        foreach ($rows as $row) {
            if ($row['sales_name'] !== null) {
                $named[$row['marketing_name']] = true;
            }
        }

        $unknown = array_values(array_diff(array_unique(array_column($rows, 'marketing_name')), array_keys($named)));
        foreach (array_chunk($unknown, 500) as $chunk) {
            foreach (DB::table('sales_people')->whereIn('marketing_name', $chunk)->whereNotNull('sales_name')->pluck('marketing_name') as $code) {
                $named[$code] = true;
            }
        }

        return array_filter($rows, fn (array $row) => isset($named[$row['marketing_name']]));
    }

    /** @param array<string, array{marketing_name: string, sales_name: ?string, jabatan: ?string, kode_jabatan: ?string}> $rows */
    private function savePeople(array $rows, $now): void
    {
        // The newest row per person wins; unknown names don't wipe out known ones.
        $people = [];
        foreach ($rows as $row) {
            $code = $row['marketing_name'];
            $known = $people[$code] ?? null;
            if ($known === null || $row['date'] >= $known['date']) {
                $people[$code] = $row;
            }
        }

        $codes = array_keys($people);
        foreach (array_chunk($codes, 500) as $chunk) {
            DB::table('sales_people')->insertOrIgnore(array_map(fn ($code) => [
                'marketing_name' => $code,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        foreach ($people as $code => $row) {
            $update = array_filter([
                'sales_name' => $row['sales_name'],
                'jabatan' => $row['jabatan'],
                'kode_jabatan' => $row['kode_jabatan'],
            ], fn ($v) => $v !== null);
            if ($update !== []) {
                DB::table('sales_people')->where('marketing_name', $code)->update($update + ['updated_at' => $now]);
            }
        }
    }

    /** @param list<string|null> $header */
    private function columns(RaceMetric $metric, array $header): array
    {
        $normalized = array_map(
            fn ($h) => preg_replace('/\s+/', ' ', strtolower(trim((string) $h))),
            $header,
        );
        $find = fn (string $name) => array_search($name, $normalized, true);

        $columns = [
            'date' => $find('date'),
            'marketing_name' => $find('marketing_name'),
            'volume' => $find(strtolower($metric->csvColumn())),
            'sales_name' => $find('sales name'),
            'jabatan' => $find('jabatan'),
            'kode_jabatan' => $find('kode jabatan'),
        ];

        $missing = [];
        foreach (['date' => 'Date', 'marketing_name' => 'marketing_name', 'volume' => $metric->csvColumn()] as $key => $label) {
            if ($columns[$key] === false) {
                $missing[] = $label;
            }
        }
        if ($missing !== []) {
            $other = $metric === RaceMetric::Position ? RaceMetric::Acquisition : RaceMetric::Position;
            $hint = $find(strtolower($other->csvColumn())) !== false
                ? " This looks like an {$other->label()} file; upload it there instead."
                : '';
            throw new RaceImportException('Missing column: '.implode(', ', $missing).'.'.$hint);
        }

        return array_filter($columns, fn ($i) => $i !== false);
    }

    private function detectDelimiter(string $header): string
    {
        $counts = [',' => substr_count($header, ','), ';' => substr_count($header, ';'), "\t" => substr_count($header, "\t")];
        arsort($counts);

        return array_key_first($counts);
    }

    /** "12/31/2025" or "2025-12-31" → "2025-12-31". */
    private function date(string $value): ?string
    {
        foreach (['!n/j/Y', '!Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || $errors['warning_count'] + $errors['error_count'] === 0)) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /** "112,322,004" → "112322004". Null when not a number. */
    private function volume(string $value): ?string
    {
        $clean = str_replace([',', ' '], '', $value);
        if (! preg_match('/^-?\d+(\.\d+)?$/', $clean)) {
            return null;
        }

        return $clean;
    }

    private function text(string $value): ?string
    {
        return ($value === '' || $value === '-' || strcasecmp($value, 'NULL') === 0) ? null : $value;
    }
}
