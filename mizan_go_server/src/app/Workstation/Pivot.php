<?php

namespace App\Workstation;

/**
 * One person's lines of a sheet as a plain pivot: the text columns are the rows and the number columns are
 * added up. A text column with one value for all lines moves above the table as a fact, and an empty one
 * is left out. With two or more text columns each value of the first gets a subtotal, and with more than
 * one row there is a grand total.
 */
final class Pivot
{
    /**
     * @param  list<array{label: string, kind: string}>  $columns
     * @param  list<list<string|int|float|null>>  $lines  cells per line, in the order of $columns
     * @return array{facts: list<array{label: string, value: string}>, columns: list<array{label: string, kind: string}>, rows: list<array{kind: string, cells: list<string|int|float|null>}>}
     */
    public static function of(array $columns, array $lines): array
    {
        $facts = [];
        $dims = [];
        $values = [];
        foreach ($columns as $i => $column) {
            if ($column['kind'] !== 'text') {
                $values[] = $i;

                continue;
            }
            $seen = array_map(fn ($line) => $line[$i] ?? null, $lines);
            $distinct = array_values(array_unique(array_filter($seen, fn ($v) => $v !== null)));
            if ($distinct === []) {
                continue;
            }
            if (count($distinct) === 1 && ! in_array(null, $seen, true)) {
                $facts[] = ['label' => $column['label'], 'value' => $distinct[0]];

                continue;
            }
            $dims[] = $i;
        }

        // Group by the row columns, keeping the order of the file but each value of the first column together
        $groups = [];
        $firsts = [];
        foreach ($lines as $line) {
            $key = array_map(fn ($i) => $line[$i] ?? null, $dims);
            $id = json_encode($key);
            $firsts[$key[0] ?? ''] ??= count($firsts);
            $groups[$id] ??= ['key' => $key, 'sums' => array_fill(0, count($values), null)];
            foreach ($values as $n => $i) {
                if (($line[$i] ?? null) !== null) {
                    $groups[$id]['sums'][$n] = ($groups[$id]['sums'][$n] ?? 0) + $line[$i];
                }
            }
        }
        $groups = array_values($groups);
        usort($groups, fn ($a, $b) => $firsts[$a['key'][0] ?? ''] <=> $firsts[$b['key'][0] ?? '']);

        $add = fn (?array $sums, array $more) => array_map(fn ($a, $b) => $b === null ? $a : ($a ?? 0) + $b, $sums ?? array_fill(0, count($values), null), $more);
        $blank = array_fill(0, count($dims), null);
        $rows = [];
        $total = null;
        $part = [];
        $subtotal = count($dims) >= 2 && count($firsts) >= 2;
        foreach ($groups as $n => $group) {
            $rows[] = ['kind' => 'line', 'cells' => [...$group['key'], ...$group['sums']]];
            $total = $add($total, $group['sums']);
            if (! $subtotal) {
                continue;
            }
            $first = $group['key'][0];
            $part[] = $group['sums'];
            if (! isset($groups[$n + 1]) || $groups[$n + 1]['key'][0] !== $first) {
                if (count($part) > 1) {
                    $sums = array_reduce($part, $add);
                    $rows[] = ['kind' => 'subtotal', 'cells' => [$first, ...array_slice($blank, 1), ...$sums]];
                }
                $part = [];
            }
        }
        if (count($groups) > 1 && $values !== []) {
            $rows[] = ['kind' => 'total', 'cells' => [...$blank, ...$total]];
        }

        return [
            'facts' => $facts,
            'columns' => array_values(array_map(fn ($i) => $columns[$i], [...$dims, ...$values])),
            'rows' => $rows,
        ];
    }
}
