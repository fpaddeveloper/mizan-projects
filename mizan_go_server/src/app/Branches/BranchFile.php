<?php

namespace App\Branches;

use App\Imports\CsvReader;
use App\Imports\XlsxReader;
use RuntimeException;

/**
 * The bank's branch list (like "Branch BMS": new_br, new_brname, new_area) as .xlsx or .csv.
 * Old codes are read as the code that replaced them. The header may sit a few rows down in a workbook.
 */
final class BranchFile
{
    private const COLUMNS = [
        'code' => ['new_br', 'code', 'branch code', 'kode', 'kode cabang'],
        'name' => ['new_brname', 'name', 'branch name', 'branch', 'nama', 'nama cabang'],
        'area' => ['new_area', 'area'],
    ];

    /** @var array<string, array{line: int, code: string, name: string, area: string}> code => row */
    public array $rows = [];

    /** @var list<string> problems in single rows, which are left out */
    public array $problems = [];

    /** @throws RuntimeException with a message for the admin */
    public static function read(string $path, string $extension): self
    {
        $file = new self;
        $columns = null;
        foreach (self::lines($path, $extension) as $line => $cells) {
            if ($columns === null) {
                $columns = self::header($cells);
                if ($columns === null && $line > 10) {
                    break;
                }

                continue;
            }
            $file->add($line, $cells, $columns);
        }
        if ($columns === null) {
            throw new RuntimeException('No header with the columns new_br, new_brname and new_area (or Code, Name, Area) was found.');
        }
        if ($file->rows === []) {
            throw new RuntimeException('The file has no branches.');
        }

        return $file;
    }

    /** @return iterable<int, list<string>> line number => cells */
    private static function lines(string $path, string $extension): iterable
    {
        if ($extension === 'csv') {
            [$headers, $rows] = CsvReader::read($path);
            yield 1 => $headers;
            foreach ($rows as $i => $cells) {
                yield $i + 2 => $cells;
            }

            return;
        }
        $book = XlsxReader::open($path);
        $sheet = $book->sheetNames()[0] ?? throw new RuntimeException('The workbook has no sheets.');
        yield from $book->rows($sheet);
    }

    /** @param  array<string, int>  $columns */
    private function add(int $line, array $cells, array $columns): void
    {
        $value = fn (string $key) => preg_replace('/\s+/', ' ', trim((string) ($cells[$columns[$key]] ?? '')));
        $written = mb_strtoupper($value('code'));
        $name = $value('name');
        $area = mb_strtoupper($value('area'));
        if ($written === '' && $name === '' && $area === '') {
            return;
        }

        $missing = array_keys(array_filter(['code' => $written, 'name' => $name, 'area' => $area], fn ($v) => $v === ''));
        if ($missing !== []) {
            $this->problems[] = "Row $line: no ".implode(', ', $missing).', left out.';

            return;
        }
        if (! preg_match('/^[A-Z0-9_-]{1,50}$/', $written)) {
            $this->problems[] = "Row $line: code \"$written\" may only have letters, numbers, - and _, left out.";

            return;
        }
        $code = BranchCodes::canonical($written);
        if (isset($this->rows[$code])) {
            $this->problems[] = "Row $line: code $code is also on row {$this->rows[$code]['line']}, left out.";

            return;
        }
        if ($code !== $written) {
            $this->problems[] = "Row $line: old code $written is read as $code.";
        }
        $this->rows[$code] = ['line' => $line, 'code' => $code, 'name' => mb_substr($name, 0, 255), 'area' => mb_substr($area, 0, 100)];
    }

    /** @return array<string, int>|null column key => index, when every column is there */
    private static function header(array $cells): ?array
    {
        $found = [];
        foreach ($cells as $i => $cell) {
            $label = mb_strtolower(trim((string) $cell));
            foreach (self::COLUMNS as $key => $labels) {
                if (! isset($found[$key]) && in_array($label, $labels, true)) {
                    $found[$key] = $i;
                }
            }
        }

        return count($found) === count(self::COLUMNS) ? $found : null;
    }
}
