<?php

namespace App\Customers;

use App\Imports\XlsxReader;
use App\Imports\XlsxWriter;
use App\Models\CustomerFormat;
use App\Models\CustomerGroup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The customer data formats, one per sheet. Made from a format file: the first row holds the column
 * names and the rows below hold the values a column can take, like answer choices.
 */
class CustomerFormats
{
    private const LABELS = ['fund' => 'Funding', 'funding' => 'Funding', 'fin' => 'Financing', 'financing' => 'Financing', 'fbi' => 'Fee Based Income'];

    /**
     * Makes or updates a format for each sheet of the file. Settings of columns already known are kept.
     *
     * @param  list<string>|null  $only  sheet names to use; all when null
     * @return list<CustomerFormat>
     *
     * @throws RuntimeException with a message for the admin
     */
    public function fromWorkbook(string $path, ?User $by, ?array $only = null): array
    {
        $book = XlsxReader::open($path);
        $sheets = [];
        foreach ($book->sheetNames() as $name) {
            if ($only !== null && ! in_array(CustomerColumns::key($name), array_map(fn ($s) => CustomerColumns::key($s), $only), true)) {
                continue;
            }
            $rows = iterator_to_array($book->rows($name), false);
            if ($rows === []) {
                continue;
            }
            $sheets[$name] = [array_shift($rows), $rows];
        }
        if ($sheets === []) {
            throw new RuntimeException('The file has no sheet with column names in the first row.');
        }

        return $this->fromRows($sheets, $by);
    }

    /**
     * @param  array<string, array{0: list<string>, 1: list<list<string>>}>  $sheets  name => [headers, example rows]
     * @return list<CustomerFormat>
     */
    public function fromRows(array $sheets, ?User $by): array
    {
        return DB::transaction(function () use ($sheets, $by) {
            $out = [];
            $position = (int) CustomerFormat::max('position');
            foreach ($sheets as $name => [$headers, $examples]) {
                $source = mb_substr(CustomerColumns::key($name), 0, 30) ?: 'sheet';
                $format = CustomerFormat::where('source', $source)->first();
                $columns = CustomerColumns::guess($headers, $examples, $format?->columns ?? []);
                if ($problems = CustomerColumns::problems($columns, CustomerGroup::pluck('id')->all())) {
                    throw new RuntimeException("Sheet \"$name\": ".implode(' ', $problems).' Check the column names in the first row.');
                }
                $out[] = $format
                    ? tap($format)->update(['sheet' => $name, 'columns' => $columns, 'updated_by' => $by?->id])
                    : CustomerFormat::create([
                        'source' => $source,
                        'sheet' => $name,
                        'label' => self::LABELS[$source] ?? $name,
                        'position' => ++$position,
                        'columns' => $columns,
                        'updated_by' => $by?->id,
                    ]);
            }

            return $out;
        });
    }

    /**
     * @throws RuntimeException with a message for the admin
     */
    public function save(CustomerFormat $format, array $data, ?User $by): CustomerFormat
    {
        $label = trim((string) ($data['label'] ?? ''));
        $sheet = trim((string) ($data['sheet'] ?? ''));
        if ($label === '' || $sheet === '') {
            throw new RuntimeException('The sheet name and the title are needed.');
        }
        $columns = array_values(array_map(function (array $col) {
            $col += CustomerColumns::blank($col['header']);
            $col['label'] = trim((string) ($col['label'] ?? '')) ?: $col['header'];
            $shown = $col['role'] === ColumnRole::Show->value;
            $col['place'] = $shown ? ($col['place'] ?? null) : null;
            $col['agg'] = $shown ? ($col['agg'] ?? null) : null;
            $col['labels'] = array_map(fn ($l) => trim((string) $l), (array) ($col['labels'] ?? []));
            $col['new'] = false;

            return $col;
        }, $data['columns']));
        if ($problems = CustomerColumns::problems($columns, CustomerGroup::pluck('id')->all())) {
            throw new RuntimeException(implode(' ', $problems));
        }
        if (CustomerFormat::whereKeyNot($format->id)->get()->contains(fn ($f) => $f->matchesSheet($sheet))) {
            throw new RuntimeException("Another format already reads the sheet \"$sheet\".");
        }
        $format->update(['label' => mb_substr($label, 0, 60), 'sheet' => mb_substr($sheet, 0, 60), 'columns' => $columns, 'updated_by' => $by?->id]);

        return $format;
    }

    /** @throws RuntimeException */
    public function addGroup(string $name): CustomerGroup
    {
        $name = mb_substr(trim($name), 0, 60);
        if ($name === '') {
            throw new RuntimeException('Give the category a name.');
        }
        if (CustomerGroup::whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
            throw new RuntimeException("There is already a category \"$name\".");
        }

        return CustomerGroup::create(['name' => $name, 'position' => (int) CustomerGroup::max('position') + 1]);
    }

    /**
     * Puts a column of any sheet in a place (a category, the top, the product rows) with a way to
     * combine it, or takes it out ($place null: back to "not decided yet"). Saved right away.
     *
     * @throws RuntimeException
     */
    public function placeColumn(string $source, string $header, ?string $place, ?string $agg, ?User $by): CustomerFormat
    {
        $format = CustomerFormat::where('source', $source)->firstOrFail();
        $found = false;
        $columns = array_map(function (array $c) use ($header, $place, $agg, &$found) {
            if ($c['header'] !== $header) {
                return $c;
            }
            if (! in_array($c['role'], [ColumnRole::Show->value, ColumnRole::Unmapped->value, ColumnRole::Hidden->value], true)) {
                throw new RuntimeException("\"$header\" is the ".ColumnRole::from($c['role'])->label().'; change that first on its sheet.');
            }
            $found = true;
            $c['role'] = $place === null ? ColumnRole::Unmapped->value : ColumnRole::Show->value;
            $c['place'] = $place;
            $c['agg'] = $place === null ? null : $agg;
            $c['new'] = false;

            return $c;
        }, $format->columns);
        if (! $found) {
            throw new RuntimeException("Sheet \"{$format->sheet}\" has no column \"$header\".");
        }
        if ($problems = CustomerColumns::problems($columns, CustomerGroup::pluck('id')->all())) {
            throw new RuntimeException(implode(' ', $problems));
        }
        $format->update(['columns' => $columns, 'updated_by' => $by?->id]);

        return $format;
    }

    /** Removes a category; its columns go back to "not decided yet" so nothing disappears unnoticed. */
    public function removeGroup(CustomerGroup $group): void
    {
        DB::transaction(function () use ($group) {
            foreach (CustomerFormat::all() as $format) {
                $changed = false;
                $columns = array_map(function (array $c) use ($group, &$changed) {
                    if (($c['place'] ?? null) === $group->place()) {
                        $c['role'] = ColumnRole::Unmapped->value;
                        $c['place'] = null;
                        $c['agg'] = null;
                        $changed = true;
                    }

                    return $c;
                }, $format->columns);
                if ($changed) {
                    $format->update(['columns' => $columns]);
                }
            }
            $group->delete();
        });
    }

    /** A format file for the bank: each sheet with its column names and the known values below. */
    public function writeFormatFile(string $path): void
    {
        $sheets = [];
        foreach (CustomerFormat::orderBy('position')->get() as $format) {
            $columns = $format->columns;
            $rows = [array_column($columns, 'header')];
            $depth = max([0, ...array_map(fn ($c) => count($c['options']), $columns)]);
            for ($i = 0; $i < $depth; $i++) {
                $rows[] = array_map(fn ($c) => $c['options'][$i] ?? null, $columns);
            }
            $sheets[$format->sheet] = $rows;
        }
        XlsxWriter::write($path, $sheets ?: ['Fund' => [['cifno', 'cusname']]]);
    }
}
