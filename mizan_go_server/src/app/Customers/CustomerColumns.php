<?php

namespace App\Customers;

use App\Imports\CsvReader;

/**
 * The columns of one sheet: guessing roles and labels from the header and the example values, and
 * checking that a mapping can be used. A column is
 * {header, role, label, place, agg, options: list<string>, labels: array<string, string>, samples: list<string>, new: bool, missing: bool}.
 * place is where a shown column goes: header, product, or group:<id> (a category the admin made).
 */
final class CustomerColumns
{
    public const HEADER = 'header';

    public const PRODUCT = 'product';

    /** How a shown column's values are combined for one customer, or one product row. */
    public const AGGS = [
        'none' => 'Don\'t combine: each account\'s value',
        'first' => 'First value',
        'distinct' => 'All different values',
        'any_yes' => 'Yes if any account says yes',
        'count' => 'Number of accounts with a value',
        'sum' => 'Sum',
        'avg' => 'Average',
        'max' => 'Highest (worst for kol / dpd)',
        'min' => 'Lowest',
    ];

    /** Combinings that need numbers. */
    public const NUMERIC = ['sum', 'avg', 'max', 'min'];

    private const YES = ['yes', 'y', 'ya', 'true', '1', 'aktif', 'active'];

    private const NO = ['no', 'n', 'tidak', 'false', '0', 'nonaktif', 'inactive', ''];

    /** Normalized header => role, and the agg for numbers. */
    private const GUESS = [
        'cifno' => 'cif', 'cif' => 'cif', 'nocif' => 'cif', 'cifnumber' => 'cif', 'nomorcif' => 'cif',
        'cusname' => 'name', 'customername' => 'name', 'nama' => 'name', 'namanasabah' => 'name', 'name' => 'name',
        'cifbranch' => 'branch', 'branchcif' => 'branch', 'kodecabang' => 'branch', 'cabangcif' => 'branch',
        'class' => 'kind', 'jenisnasabah' => 'kind', 'customertype' => 'kind', 'tipenasabah' => 'kind',
        'cifopndate' => 'opened_at', 'cifopendate' => 'opened_at', 'tanggalbukacif' => 'opened_at',
        'salescode' => 'sales_code', 'kodesales' => 'sales_code', 'kodemarketing' => 'sales_code', 'rmcode' => 'sales_code', 'kodrm' => 'sales_code',
        'acctno' => 'account', 'accountno' => 'account', 'norekening' => 'account', 'norek' => 'account',
        'prodtyp' => 'product', 'producttype' => 'product', 'jenisproduk' => 'product',
        'curtyp' => 'currency', 'currency' => 'currency', 'ccy' => 'currency', 'matauang' => 'currency',
        'amountori' => 'amount', 'amount' => 'amount', 'nominal' => 'amount',
        'amountconv' => 'amount_idr', 'amountkonv' => 'amount_idr', 'amountidr' => 'amount_idr',
        'rate' => 'show:product:avg', 'avgbal' => 'show:product:sum', 'dpd' => 'show:product:max', 'kol' => 'show:product:max', 'outstanding' => 'show:product:sum',
        'segment' => 'show:header:first', 'segmen' => 'show:header:first',
    ];

    /** Normalized value => label; an empty label hides the value from the product name. */
    private const VALUE_LABELS = [
        'ca' => 'CA', 'sa' => 'SA', 'td' => 'TD', 'lock' => 'Lock', 'nonlock' => 'Non-Lock',
        'digi' => 'Digital', 'nondigi' => '', 'hajj' => 'Haji', 'nonhajj' => '',
        'individu' => 'Individu', 'nonindividu' => 'Non Individu',
    ];

    public static function key(string $text): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower($text));
    }

    /**
     * Columns from a header row and the example values below it.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $examples
     * @param  list<array>  $previous  columns kept from an earlier format of the same sheet
     */
    public static function guess(array $headers, array $examples, array $previous = []): array
    {
        $known = [];
        foreach ($previous as $col) {
            $known[self::key($col['header'])] = $col;
        }
        $columns = [];
        $taken = [];
        foreach ($headers as $i => $header) {
            $header = trim((string) $header);
            if ($header === '') {
                continue;
            }
            $values = [];
            foreach ($examples as $row) {
                $v = trim((string) ($row[$i] ?? ''));
                if ($v !== '' && ! in_array(mb_strtolower($v), array_map('mb_strtolower', $values), true)) {
                    $values[] = $v;
                }
            }

            if ($old = $known[self::key($header)] ?? null) {
                $col = $old + self::blank($header);
                $col['header'] = $header;
                $col['new'] = false;
                $col['missing'] = false;
            } else {
                [$role, $place, $agg] = array_pad(explode(':', self::GUESS[self::key($header)] ?? (str_ends_with(self::key($header), 'flag') ? 'product' : 'unmapped')), 3, null);
                $col = self::blank($header, $role);
                $col['place'] = $place;
                $col['agg'] = $agg;
            }
            if (ColumnRole::from($col['role'])->isSingle() && isset($taken[$col['role']])) {
                $col['role'] = ColumnRole::Unmapped->value;
            }
            $taken[$col['role']] = true;
            $col = self::takesOptions($col) ? self::addOptions($col, $values) : self::addSamples($col, $values);
            $columns[] = $col;
        }

        return $columns;
    }

    /** A column with nothing decided but its role. */
    public static function blank(string $header, string $role = 'unmapped'): array
    {
        return ['header' => $header, 'role' => $role, 'label' => self::pretty($header), 'place' => null, 'agg' => null, 'options' => [], 'labels' => [], 'samples' => [], 'new' => false, 'missing' => false];
    }

    /** Its values are a short list worth labelling: product parts, currency, type, and shown text. */
    public static function takesOptions(array $col): bool
    {
        return match ($col['role']) {
            ColumnRole::Product->value, ColumnRole::Currency->value, ColumnRole::Kind->value => true,
            ColumnRole::Show->value => in_array($col['agg'] ?? null, ['none', 'first', 'distinct'], true),
            default => false,
        };
    }

    /** Needs number cells. */
    public static function isNumeric(array $col): bool
    {
        return in_array($col['role'], [ColumnRole::Amount->value, ColumnRole::AmountIdr->value], true)
            || ($col['role'] === ColumnRole::Show->value && in_array($col['agg'] ?? null, self::NUMERIC, true));
    }

    /** Keeps a few values of an undecided column, to help decide. */
    public static function addSamples(array $col, array $values): array
    {
        $col['samples'] ??= [];
        foreach ($values as $v) {
            if (count($col['samples']) >= 8) {
                break;
            }
            if ($v !== '' && ! in_array($v, $col['samples'], true)) {
                $col['samples'][] = $v;
            }
        }

        return $col;
    }

    /**
     * A first idea for an undecided column, from its sample values: yes/no goes to a category as
     * "yes if any", numbers to the product rows as a sum, the rest to the top as all values.
     *
     * @return array{place: string, agg: string, group: ?string}
     */
    public static function suggest(array $col): array
    {
        $samples = array_map(fn ($v) => mb_strtolower(trim((string) $v)), $col['samples'] ?? []);
        if ($samples && array_diff($samples, [...self::YES, ...self::NO]) === []) {
            return ['place' => 'group', 'agg' => 'any_yes', 'group' => 'Layanan'];
        }
        if ($samples && array_filter($samples, fn ($v) => CsvReader::number($v) === null) === []) {
            return ['place' => self::PRODUCT, 'agg' => 'sum', 'group' => null];
        }

        return ['place' => self::HEADER, 'agg' => 'distinct', 'group' => null];
    }

    public static function isYes(string $value): bool
    {
        return in_array(mb_strtolower(trim($value)), self::YES, true);
    }

    /** Adds values not known yet, each with a default label. Returns the column. */
    public static function addOptions(array $col, array $values): array
    {
        $have = array_map(fn ($o) => self::key($o), $col['options']);
        foreach ($values as $v) {
            if (! in_array(self::key($v), $have, true)) {
                $col['options'][] = $v;
                $col['labels'][$v] = self::VALUE_LABELS[self::key($v)] ?? (ColumnRole::from($col['role']) === ColumnRole::Currency ? mb_strtoupper($v) : $v);
                $have[] = self::key($v);
            }
        }

        return $col;
    }

    /** The label of a value, matched without case and spaces; the value itself when unknown. */
    public static function labelOf(array $col, string $value): string
    {
        $k = self::key($value);
        foreach ($col['labels'] ?? [] as $option => $label) {
            if (self::key((string) $option) === $k) {
                return (string) $label;
            }
        }

        return $value;
    }

    /**
     * Problems that stop the mapping from being used.
     *
     * @return list<string>
     */
    public static function problems(array $columns, array $groupIds = []): array
    {
        $problems = [];
        $count = [];
        foreach ($columns as $col) {
            $role = ColumnRole::tryFrom($col['role'] ?? '');
            if ($role === null) {
                $problems[] = "\"{$col['header']}\" has no role.";

                continue;
            }
            $count[$role->value] = ($count[$role->value] ?? 0) + 1;
            if ($role === ColumnRole::Show) {
                $place = (string) ($col['place'] ?? '');
                if (! in_array($place, [self::HEADER, self::PRODUCT], true) && ! (str_starts_with($place, 'group:') && in_array((int) substr($place, 6), $groupIds, true))) {
                    $problems[] = "Choose where \"{$col['header']}\" is shown.";
                }
                if (! isset(self::AGGS[$col['agg'] ?? ''])) {
                    $problems[] = "Choose how \"{$col['header']}\" is combined.";
                }
            }
        }
        foreach ([ColumnRole::Cif, ColumnRole::Name] as $role) {
            if (empty($count[$role->value])) {
                $problems[] = 'One column must be the '.$role->label().'.';
            }
        }
        foreach (ColumnRole::cases() as $role) {
            if ($role->isSingle() && ($count[$role->value] ?? 0) > 1) {
                $problems[] = 'Only one column can be the '.$role->label().'.';
            }
        }

        return $problems;
    }

    /**
     * Roles no column has, with what that means.
     *
     * @return list<string>
     */
    public static function gaps(array $columns): array
    {
        $roles = array_column($columns, 'role');
        $out = [];
        foreach ([ColumnRole::Branch, ColumnRole::Kind, ColumnRole::OpenedAt, ColumnRole::SalesCode, ColumnRole::Amount] as $role) {
            if (! in_array($role->value, $roles, true)) {
                $out[] = $role->label().': '.$role->missingEffect();
            }
        }

        return $out;
    }

    /** The product name of one account: its product columns' labels, or $fallback when all are empty or hidden. */
    public static function productLabel(array $columns, array $data, string $fallback): string
    {
        $parts = [];
        foreach (self::withRole($columns, ColumnRole::Product) as $col) {
            $v = trim((string) ($data[$col['header']] ?? ''));
            $label = $v === '' ? '' : self::labelOf($col, $v);
            if ($label !== '') {
                $parts[] = $label;
            }
        }

        return $parts ? implode(' ', $parts) : $fallback;
    }

    /** @return array<string, array> role => first column with it */
    public static function byRole(array $columns): array
    {
        $out = [];
        foreach ($columns as $col) {
            $out[$col['role']] ??= $col;
        }

        return $out;
    }

    /** @return list<array> */
    public static function withRole(array $columns, ColumnRole $role): array
    {
        return array_values(array_filter($columns, fn ($c) => $c['role'] === $role->value));
    }

    private static function pretty(string $header): string
    {
        $words = trim(str_replace(['_', '-'], ' ', $header));

        return mb_strtoupper(mb_substr($words, 0, 1)).mb_substr($words, 1);
    }
}
