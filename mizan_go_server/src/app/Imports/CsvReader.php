<?php

namespace App\Imports;

use Carbon\Carbon;
use RuntimeException;
use Throwable;

/**
 * Reads an uploaded CSV: finds the separator (comma, semicolon or tab), drops a byte order mark,
 * and makes the headers unique and non-empty so each can be mapped.
 */
final class CsvReader
{
    public const MAX_ROWS = 20000;

    /**
     * @return array{0: list<string>, 1: list<list<string>>} headers, rows
     *
     * @throws RuntimeException with a message for the admin
     */
    public static function read(string $path): array
    {
        $handle = @fopen($path, 'r');
        if (! $handle) {
            throw new RuntimeException("The file can't be read.");
        }
        try {
            $first = (string) fgets($handle);
            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $separator = self::separator($first);
            $headers = str_getcsv(rtrim($first, "\r\n"), $separator, '"', '');
            if (count(array_filter($headers, fn ($h) => trim((string) $h) !== '')) === 0) {
                throw new RuntimeException('The first line must hold the column names.');
            }
            $headers = self::unique($headers);

            $rows = [];
            while (($cells = fgetcsv($handle, null, $separator, '"', '')) !== false) {
                if ($cells === [null] || count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                    continue;
                }
                if (count($rows) >= self::MAX_ROWS) {
                    throw new RuntimeException('The file has more than '.number_format(self::MAX_ROWS).' rows. Split it and upload the parts one by one.');
                }
                $rows[] = array_map(fn ($c) => trim((string) $c), array_slice(array_pad($cells, count($headers), ''), 0, count($headers)));
            }
            if ($rows === []) {
                throw new RuntimeException('The file has column names but no rows.');
            }

            return [$headers, $rows];
        } finally {
            fclose($handle);
        }
    }

    private static function separator(string $line): string
    {
        $counts = [',' => substr_count($line, ','), ';' => substr_count($line, ';'), "\t" => substr_count($line, "\t")];
        arsort($counts);

        return (string) array_key_first($counts);
    }

    /** @return list<string> */
    private static function unique(array $headers): array
    {
        $seen = [];
        $out = [];
        foreach ($headers as $i => $header) {
            $name = trim((string) $header) ?: 'Column '.($i + 1);
            $base = $name;
            $n = 2;
            while (isset($seen[$name])) {
                $name = "$base ($n)";
                $n++;
            }
            $seen[$name] = true;
            $out[] = $name;
        }

        return $out;
    }

    /** A number written with dots or commas as thousands or decimal separators. */
    public static function number(string $value): ?float
    {
        $value = preg_replace('/[^\d.,\-]/', '', $value);
        if ($value === '' || $value === '-') {
            return null;
        }
        $dot = strrpos($value, '.');
        $comma = strrpos($value, ',');
        if ($dot !== false && $comma !== false) {
            // The last one is the decimal separator
            $decimal = $dot > $comma ? '.' : ',';
            $value = str_replace($decimal === '.' ? ',' : '.', '', $value);
            $value = str_replace(',', '.', $value);
        } elseif ($dot !== false || $comma !== false) {
            $sep = $dot !== false ? '.' : ',';
            $parts = explode($sep, $value);
            // 1.250.000 or 1,250 (three digits after) are thousands; 12.5 is a decimal
            $thousands = count($parts) > 2 || strlen(end($parts)) === 3;
            $value = $thousands ? str_replace($sep, '', $value) : str_replace($sep, '.', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    /** Y-m-d, d/m/Y, d-m-Y, Ymd, or an Excel day number as .xlsx files store dates. */
    public static function date(string $value): ?Carbon
    {
        $value = trim($value);
        if (preg_match('/^\d{4,5}(\.\d+)?$/', $value) && (float) $value > 3000 && (float) $value < 80000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $value));
        }
        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y', '!Ymd', '!Y/m/d', '!d/m/y'] as $format) {
            try {
                $date = Carbon::createFromFormat($format, $value);
                if ($date && $date->format(ltrim($format, '!')) === $value) {
                    return $date;
                }
            } catch (Throwable) {
            }
        }
        try {
            return str_contains($value, '-') || str_contains($value, ' ') ? Carbon::parse($value)->startOfDay() : null;
        } catch (Throwable) {
            return null;
        }
    }
}
