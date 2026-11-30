<?php

namespace App\Employees;

use App\Imports\XlsxReader;
use RuntimeException;

/**
 * The HR employee file: one sheet with the columns Emp ID, Full Name, Position, Divisi and Office
 * (a "No" column and others are ignored). The header may sit a few rows down.
 */
final class EmployeeFile
{
    private const COLUMNS = [
        'nip' => ['emp id', 'nip', 'employee id'],
        'name' => ['full name', 'name', 'nama'],
        'job_title' => ['position', 'jabatan'],
        'division' => ['divisi', 'division'],
        'office' => ['office', 'kantor'],
    ];

    /** @var list<EmployeeRow> */
    public array $rows = [];

    /** @var list<string> problems in single rows, which are left out */
    public array $problems = [];

    /** @throws RuntimeException with a message for the admin */
    public static function read(string $path): self
    {
        $file = new self;
        $book = XlsxReader::open($path);
        $sheet = $book->sheetNames()[0] ?? throw new RuntimeException('The workbook has no sheets.');

        $columns = null;
        $seen = [];
        foreach ($book->rows($sheet) as $line => $cells) {
            if ($columns === null) {
                $columns = self::header($cells);
                if ($columns === null && $line > 10) {
                    break;
                }

                continue;
            }
            $value = fn (string $key) => trim((string) ($cells[$columns[$key]] ?? ''));
            $nip = Names::nip($value('nip')) ?? '';
            $name = preg_replace('/\s+/', ' ', $value('name'));
            if ($nip === '' && $name === '') {
                continue;
            }
            if ($nip === '' || $name === '') {
                $file->problems[] = "Row $line: ".($nip === '' ? 'no Emp ID' : 'no name').', left out.';

                continue;
            }
            if (isset($seen[$nip])) {
                $file->problems[] = "Row $line: Emp ID $nip is also on row {$seen[$nip]}, left out.";

                continue;
            }
            $seen[$nip] = $line;
            $division = $value('division');
            $file->rows[] = new EmployeeRow(
                line: $line,
                nip: mb_substr($nip, 0, 50),
                nipFormatted: mb_substr(preg_replace('/\s+/u', '', $value('nip')), 0, 50),
                name: mb_substr($name, 0, 255),
                jobTitle: mb_substr($value('job_title'), 0, 150) ?: null,
                division: in_array($division, ['', '-'], true) ? null : mb_substr($division, 0, 100),
                office: $value('office'),
            );
        }
        if ($columns === null) {
            throw new RuntimeException('No header with Emp ID, Full Name, Position, Divisi and Office was found.');
        }

        return $file;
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
