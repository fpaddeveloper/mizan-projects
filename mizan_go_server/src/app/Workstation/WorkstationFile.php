<?php

namespace App\Workstation;

use App\Employees\Names;
use App\Imports\XlsxReader;
use RuntimeException;

/**
 * The RM Workstation workbook, already summed up by the bank: every sheet is one tab in the app. Row 1 holds
 * the headers. Column A is the sales code and column B the NIP, which say whose line it is; the other columns
 * are shown as they are. A column whose values are all numbers is a number, added up in the app's pivot, and
 * one named like a volume (Vol, IDR, Amount, Saldo…) is shown in Rupiah.
 */
final class WorkstationFile
{
    private const RUPIAH = '/\b(vol|volume|idr|rp|rupiah|amount|amt|nominal|saldo|balance|outstanding|os|baki|plafon|plafond|limit)\b/i';

    /** @var list<array{name: string, columns: list<array{label: string, kind: string}>, lines: list<array{sales_code: ?string, nip: ?string, cells: list<string|float|int|null>}>}> */
    public array $sheets = [];

    /** Lines with neither a sales code nor a NIP, left out */
    public int $skipped = 0;

    /** @var list<string> sheets left out and why */
    public array $notes = [];

    /** @throws RuntimeException with a message for the admin */
    public static function read(string $path): self
    {
        $file = new self;
        $book = XlsxReader::open($path);
        $problems = [];
        foreach ($book->sheetNames() as $name) {
            $file->sheet($name, $book->rows($name), $problems);
        }
        if ($problems !== []) {
            throw new RuntimeException(implode(' ', array_slice($problems, 0, 10)).(count($problems) > 10 ? ' …and '.(count($problems) - 10).' more.' : ''));
        }
        if ($file->sheets === []) {
            throw new RuntimeException('No sheet has lines: each needs headers in row 1, the sales code in column A or the NIP in column B, and at least one more column.');
        }

        return $file;
    }

    /**
     * @param  iterable<int, list<string>>  $rows
     * @param  list<string>  $problems
     */
    private function sheet(string $name, iterable $rows, array &$problems): void
    {
        $headers = null;
        $raw = [];
        foreach ($rows as $number => $cells) {
            if ($headers === null) {
                $headers = $cells;

                continue;
            }
            $code = trim((string) ($cells[0] ?? ''));
            $nip = Names::nip($cells[1] ?? null);
            if ($code === '' && $nip === null) {
                $this->skipped++;

                continue;
            }
            if (mb_strlen($code) > 60) {
                $problems[] = "$name row $number: the sales code is longer than 60 characters.";
            }
            if (mb_strlen((string) $nip) > 40) {
                $problems[] = "$name row $number: the NIP is longer than 40 characters.";
            }
            $raw[] = ['sales_code' => $code === '' ? null : $code, 'nip' => $nip, 'cells' => $cells];
        }

        // Columns from C on that have a header
        $columns = [];
        foreach (array_slice($headers ?? [], 2, null, true) as $i => $header) {
            $header = preg_replace('/\s+/u', ' ', trim($header));
            if ($header !== '') {
                $columns[$i] = mb_substr($header, 0, 80);
            }
        }
        if ($columns === []) {
            $this->notes[] = "$name: no columns after A and B, left out.";

            return;
        }
        if ($raw === []) {
            $this->notes[] = "$name: no lines with a sales code or NIP, left out.";

            return;
        }

        $kinds = [];
        foreach ($columns as $i => $label) {
            $values = array_filter(array_map(fn ($line) => self::blank($line['cells'][$i] ?? ''), $raw), fn ($v) => $v !== null);
            $numeric = $values !== [] && array_filter($values, fn ($v) => self::number($v) === null) === [];
            $kinds[$i] = ! $numeric ? 'text' : (preg_match(self::RUPIAH, $label) ? 'rupiah' : 'number');
        }

        $this->sheets[] = [
            'name' => mb_substr($name, 0, 80),
            'columns' => array_values(array_map(fn ($i) => ['label' => $columns[$i], 'kind' => $kinds[$i]], array_keys($columns))),
            'lines' => array_map(fn ($line) => [
                'sales_code' => $line['sales_code'],
                'nip' => $line['nip'],
                'cells' => array_values(array_map(function ($i) use ($line, $kinds) {
                    $value = self::blank($line['cells'][$i] ?? '');

                    return $value === null ? null : ($kinds[$i] === 'text' ? $value : self::number($value));
                }, array_keys($columns))),
            ], $raw),
        ];
    }

    /** Empty, or a dash the way summaries write zero or nothing */
    private static function blank(string $value): ?string
    {
        $value = trim($value);

        return in_array($value, ['', '-', '–'], true) ? null : $value;
    }

    private static function number(string $value): int|float|null
    {
        $value = str_replace([' ', "\u{a0}"], '', $value);
        if (! is_numeric($value)) {
            return null;
        }

        $number = (float) $value;

        return floor($number) === $number && abs($number) < 1e15 ? (int) $number : $number;
    }
}
