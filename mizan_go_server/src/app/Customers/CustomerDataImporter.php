<?php

namespace App\Customers;

use App\Imports\CsvReader;
use App\Imports\XlsxReader;
use App\Models\Customer;
use App\Models\CustomerFormat;
use App\Models\CustomerUpload;
use Generator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Reads an uploaded customer data file. Every sheet that matches a format replaces that source's
 * accounts; then the customers are rebuilt. One bad row stops the whole upload and nothing is replaced. Columns and values the format doesn't know yet are kept and
 * reported, and added to the format for the admin to map.
 */
class CustomerDataImporter
{
    private const MAX_PROBLEMS = 10;

    private const CHUNK = 500;

    public function __construct(private CustomerSummaries $summaries) {}

    public function run(CustomerUpload $upload): void
    {
        $upload->update(['status' => CustomerUpload::PROCESSING]);
        try {
            $result = $this->import(Storage::disk('local')->path($upload->path), $upload->filename, $upload->sources[0] ?? null);
            $upload->update([
                'status' => CustomerUpload::DONE,
                'sources' => $result['sources'],
                'row_count' => $result['rows'],
                'cif_count' => $result['cifs'],
                'report' => ['sheets' => $result['sheets']],
                'formats' => $result['formats'],
            ]);
        } catch (Throwable $e) {
            if (! $e instanceof RuntimeException) {
                report($e);
            }
            $upload->update(['status' => CustomerUpload::FAILED, 'report' => ['error' => $e instanceof RuntimeException ? $e->getMessage() : 'The file could not be read.']]);
        } finally {
            Storage::disk('local')->delete($upload->path);
            $upload->update(['path' => null]);
        }
    }

    /**
     * @param  string|null  $csvSource  for a .csv file: the format it follows
     * @return array{sources: list<string>, rows: int, cifs: int, sheets: list<array>, formats: array}
     *
     * @throws RuntimeException with a message for the admin
     */
    public function import(string $path, string $filename, ?string $csvSource = null): array
    {
        $formats = CustomerFormat::orderBy('position')->get();
        if ($formats->isEmpty()) {
            throw new RuntimeException('Set up the data format first.');
        }

        $sheets = [];
        if (str_ends_with(mb_strtolower($filename), '.csv')) {
            $format = $formats->firstWhere('source', $csvSource) ?? throw new RuntimeException('Choose which sheet this CSV file is.');
            [$headers, $rows] = CsvReader::read($path);
            $sheets[] = [$format, $format->sheet, (function () use ($headers, $rows) {
                yield 1 => $headers;
                foreach ($rows as $i => $row) {
                    yield $i + 2 => $row;
                }
            })()];
        } else {
            $book = XlsxReader::open($path);
            foreach ($book->sheetNames() as $name) {
                if ($format = $formats->first(fn (CustomerFormat $f) => $f->matchesSheet($name))) {
                    $sheets[] = [$format, $name, $book->rows($name)];
                }
            }
            if ($sheets === []) {
                throw new RuntimeException('No sheet in the file matches a format. Expected: '.$formats->pluck('sheet')->join(', ').'.');
            }
        }

        return DB::transaction(function () use ($sheets) {
            $report = [];
            $total = 0;
            $sources = [];
            foreach ($sheets as [$format, $name, $rows]) {
                $report[] = $this->sheet($format, $name, $rows);
                $total += end($report)['rows'];
                $sources[] = $format->source;
            }
            $cifs = $this->summaries->rebuild();

            return [
                'sources' => $sources,
                'rows' => $total,
                'cifs' => $cifs,
                'sheets' => $report,
                'formats' => CustomerFormat::orderBy('position')->get(['source', 'sheet', 'label', 'columns'])->toArray(),
            ];
        });
    }

    /** Replaces one source's accounts with the rows of a sheet. */
    private function sheet(CustomerFormat $format, string $name, Generator $rows): array
    {
        $headers = $rows->current();
        if (! is_array($headers) || array_filter($headers) === []) {
            throw new RuntimeException("Sheet \"$name\" is empty.");
        }
        $rows->next();

        $columns = $format->columns;
        $byKey = [];
        foreach ($columns as $i => $col) {
            $byKey[CustomerColumns::key($col['header'])] = $i;
        }
        // File column index => format column index; new columns are added as not decided yet
        $map = [];
        $added = [];
        foreach ($headers as $i => $header) {
            $header = trim((string) $header);
            if ($header === '') {
                continue;
            }
            if (! isset($byKey[CustomerColumns::key($header)])) {
                $columns[] = ['label' => $header, 'new' => true] + CustomerColumns::blank($header);
                $byKey[CustomerColumns::key($header)] = count($columns) - 1;
                $added[] = $header;
            }
            $map[$i] = $byKey[CustomerColumns::key($header)];
        }
        $present = array_flip($map);
        foreach ([ColumnRole::Cif, ColumnRole::Name] as $role) {
            $col = array_search($role->value, array_column($columns, 'role'), true);
            if ($col === false || ! isset($present[$col])) {
                throw new RuntimeException("Nothing was replaced. Sheet \"$name\" has no column for the ".$role->label().'. Check the column names or the format.');
            }
        }

        // Columns of the format this file doesn't have, to offer removing them or moving their role
        foreach ($columns as $i => $col) {
            $columns[$i]['missing'] = ! isset($present[$i]);
        }
        $fields = new AccountFields($columns);
        $optionCols = array_filter($map, fn ($colIndex) => CustomerColumns::takesOptions($columns[$colIndex]));
        $sampleCols = array_filter($map, fn ($colIndex) => $columns[$colIndex]['role'] === ColumnRole::Unmapped->value);

        DB::table('customer_accounts')->where('source', $format->source)->delete();

        $problems = [];
        $newValues = [];
        $batch = [];
        $count = 0;
        // The header was read already; carry on from the next row without rewinding
        $rest = (function () use ($rows) {
            while ($rows->valid()) {
                yield $rows->key() => $rows->current();
                $rows->next();
            }
        })();
        foreach ($rest as $n => $cells) {
            $get = fn (?int $i) => $i === null ? '' : trim((string) ($cells[$i] ?? ''));
            $data = [];
            foreach ($map as $fileIndex => $colIndex) {
                $v = $get($fileIndex);
                if ($v !== '') {
                    $data[$columns[$colIndex]['header']] = $v;
                }
            }
            [$problem, $row] = $fields->read($data);
            if ($problem !== null) {
                $problems[] = "Sheet \"$name\" row $n: $problem.";
                if (count($problems) >= self::MAX_PROBLEMS) {
                    break;
                }

                continue;
            }

            foreach ($optionCols as $fileIndex => $colIndex) {
                $v = $get($fileIndex);
                if ($v !== '' && ! in_array(CustomerColumns::key($v), array_map(fn ($o) => CustomerColumns::key($o), $columns[$colIndex]['options']), true)) {
                    $columns[$colIndex] = CustomerColumns::addOptions($columns[$colIndex], [$v]);
                    $newValues[$columns[$colIndex]['header']][] = $v;
                }
            }
            foreach ($sampleCols as $fileIndex => $colIndex) {
                if (count($columns[$colIndex]['samples'] ?? []) < 8 && $get($fileIndex) !== '') {
                    $columns[$colIndex] = CustomerColumns::addSamples($columns[$colIndex], [$get($fileIndex)]);
                }
            }

            $batch[] = ['source' => $format->source, ...$row, 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)];
            $count++;
            if (count($batch) >= self::CHUNK) {
                DB::table('customer_accounts')->insert($batch);
                $batch = [];
            }
        }
        if ($problems) {
            throw new RuntimeException('Nothing was replaced. '.implode(' ', $problems));
        }
        if ($batch) {
            DB::table('customer_accounts')->insert($batch);
        }
        if ($count === 0) {
            throw new RuntimeException("Nothing was replaced. Sheet \"$name\" has column names but no rows.");
        }

        $format->update(['columns' => $columns]);

        return ['sheet' => $name, 'source' => $format->source, 'rows' => $count, 'new_columns' => $added, 'new_values' => $newValues];
    }

    /**
     * Reads the uploaded accounts of a sheet again with its saved mapping, so a role given to any
     * column applies without a new upload. Values of columns that now have options are collected.
     *
     * @throws RuntimeException when the mapping doesn't fit the data; nothing is changed then
     */
    public function refresh(CustomerFormat $format): void
    {
        $columns = $format->columns;
        $fields = new AccountFields($columns);
        $optionCols = array_keys(array_filter($columns, fn ($c) => CustomerColumns::takesOptions($c)));
        $sampleCols = array_keys(array_filter($columns, fn ($c) => $c['role'] === ColumnRole::Unmapped->value));
        $problems = [];
        $bad = 0;

        DB::table('customer_accounts')->where('source', $format->source)->orderBy('id')
            ->chunkById(self::CHUNK, function ($accounts) use ($fields, $format, &$columns, $optionCols, $sampleCols, &$problems, &$bad) {
                $rows = [];
                foreach ($accounts as $a) {
                    $data = json_decode($a->data, true) ?: [];
                    [$problem, $row] = $fields->read($data);
                    if ($problem !== null) {
                        $bad++;
                        if (count($problems) < 3) {
                            $problems[] = ($a->account_no ? "account {$a->account_no}" : "an account of CIF {$a->cif}").": $problem";
                        }

                        continue;
                    }
                    foreach ($optionCols as $i) {
                        $v = trim((string) ($data[$columns[$i]['header']] ?? ''));
                        if ($v !== '') {
                            $columns[$i] = CustomerColumns::addOptions($columns[$i], [$v]);
                        }
                    }
                    foreach ($sampleCols as $i) {
                        $v = trim((string) ($data[$columns[$i]['header']] ?? ''));
                        if ($v !== '' && count($columns[$i]['samples'] ?? []) < 8) {
                            $columns[$i] = CustomerColumns::addSamples($columns[$i], [$v]);
                        }
                    }
                    $rows[] = ['id' => $a->id, 'source' => $format->source, ...$row, 'data' => $a->data];
                }
                if ($rows && $bad === 0) {
                    DB::table('customer_accounts')->upsert($rows, ['id'], ['cif', 'account_no', 'product_key', 'currency', 'amount', 'amount_idr', 'sales_code']);
                }
            });

        if ($bad > 0) {
            throw new RuntimeException("With this mapping $bad uploaded ".($bad === 1 ? 'account doesn\'t' : 'accounts don\'t').' fit, e.g. '.implode('; ', $problems).'. Check the roles.');
        }
        $format->update(['columns' => $columns]);
    }
}
