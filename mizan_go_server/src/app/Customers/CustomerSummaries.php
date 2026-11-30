<?php

namespace App\Customers;

use App\Branches\BranchCodes;
use App\Imports\CsvReader;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerFormat;
use App\Models\CustomerGroup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Builds one customer per CIF from the accounts, with the pop-up summary:
 * {as_of, facts: [item], sections: [{source, label, total_idr, rows: [{product, currency, amount,
 * amount_idr, accounts, numbers: [item]}]}], groups: [{name, items: [item]}], unmapped: [item]}.
 * An item is {label, value, values, numeric}: value is the combined text or number, values the
 * list of {account, value} when the column is not combined. unmapped is for admins only.
 * Labels come from the formats, so a relabel only needs a rebuild, not a new upload.
 */
class CustomerSummaries
{
    private const CHUNK = 500;

    /** @return int customers that have data now */
    public function rebuild(): int
    {
        $now = now();
        $formats = CustomerFormat::orderBy('position')->get()->keyBy('source');
        $groups = CustomerGroup::orderBy('position')->get();
        $branches = Branch::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [mb_strtoupper($code) => $id])->all();

        // Customers missing from the latest data stay, without a summary;
        // the ones still there get theirs back below (all inside the upload's transaction)
        Customer::query()->update(['summary' => null]);

        $batch = [];
        $count = 0;
        $cif = null;
        $accounts = [];
        $flush = function () use (&$batch, &$accounts, &$cif, &$count, $formats, $groups, $branches, $now) {
            if ($cif !== null && $accounts) {
                $batch[] = $this->customer($cif, $accounts, $formats, $groups, $branches, $now);
                $count++;
            }
            $accounts = [];
            if (count($batch) >= self::CHUNK) {
                $this->save($batch);
                $batch = [];
            }
        };
        foreach (DB::table('customer_accounts')->orderBy('cif')->orderBy('id')->cursor() as $row) {
            if ($row->cif !== $cif) {
                $flush();
                $cif = $row->cif;
            }
            $accounts[] = $row;
        }
        $flush();
        if ($batch) {
            $this->save($batch);
        }

        return $count;
    }

    private function customer(string $cif, array $accounts, $formats, $groups, array $branches, Carbon $now): array
    {
        $name = $kind = $branch = null;
        $opened = null;
        $sales = [];
        // place|label => [col, values: list<[account, value]>]
        $shown = [];
        $unmapped = [];
        $products = [];

        foreach ($accounts as $a) {
            $format = $formats[$a->source] ?? null;
            if ($format === null) {
                continue;
            }
            $data = json_decode($a->data, true) ?: [];
            $cols = $format->columns;
            $account = $a->account_no ?? '';

            $key = $a->source.'|'.$a->product_key.'|'.$a->currency;
            $products[$key] ??= [
                'source' => $a->source,
                'product' => CustomerColumns::productLabel($cols, $data, $format->label),
                'currency' => $a->currency,
                'amount' => null,
                'amount_idr' => null,
                'accounts' => 0,
                'numbers' => [],
            ];
            $p = &$products[$key];
            $p['accounts']++;
            if ($a->amount !== null) {
                $p['amount'] = ($p['amount'] ?? 0) + (float) $a->amount;
            }
            if ($a->amount_idr !== null) {
                $p['amount_idr'] = ($p['amount_idr'] ?? 0) + (float) $a->amount_idr;
            }

            foreach ($cols as $col) {
                $v = trim((string) ($data[$col['header']] ?? ''));
                switch ($col['role']) {
                    case ColumnRole::Name->value:
                        $name ??= $v ?: null;
                        break;
                    case ColumnRole::Kind->value:
                        $kind ??= $v === '' ? null : (CustomerKind::fromText(CustomerColumns::labelOf($col, $v)) ?? CustomerKind::fromText($v));
                        break;
                    case ColumnRole::Branch->value:
                        $branch ??= $v === '' ? null : mb_strtoupper($v);
                        break;
                    case ColumnRole::OpenedAt->value:
                        $date = $v === '' ? null : CsvReader::date($v);
                        if ($date && ($opened === null || $date->lt($opened))) {
                            $opened = $date;
                        }
                        break;
                    case ColumnRole::Show->value:
                        if ($col['place'] === CustomerColumns::PRODUCT) {
                            $p['numbers'][$col['label']]['col'] ??= $col;
                            $p['numbers'][$col['label']]['values'][] = [$account, $v];
                        } else {
                            $shown[$col['place'].'|'.$col['label']]['col'] ??= $col;
                            $shown[$col['place'].'|'.$col['label']]['values'][] = [$account, $v];
                        }
                        break;
                    case ColumnRole::Unmapped->value:
                        if ($v !== '') {
                            $unmapped[$format->label.' · '.$col['header']]['label'] = $format->label.' · '.$col['header'];
                            $unmapped[$format->label.' · '.$col['header']]['values'][] = $v;
                        }
                        break;
                }
            }
            unset($p);
            if ($a->sales_code !== null && ! in_array(mb_strtolower($a->sales_code), array_map('mb_strtolower', $sales), true)) {
                $sales[] = $a->sales_code;
            }
        }

        $sections = [];
        foreach ($formats as $source => $format) {
            $rows = array_values(array_filter($products, fn ($r) => $r['source'] === $source));
            if ($rows === []) {
                continue;
            }
            usort($rows, fn ($a, $b) => [$a['product'], $a['currency']] <=> [$b['product'], $b['currency']]);
            $sections[] = [
                'source' => $source,
                'label' => $format->label,
                'total_idr' => self::fixed(array_sum(array_map(fn ($r) => $r['amount_idr'] ?? (($r['currency'] ?? 'IDR') === 'IDR' ? ($r['amount'] ?? 0) : 0), $rows))),
                'rows' => array_map(fn ($r) => [
                    'product' => $r['product'],
                    'currency' => $r['currency'],
                    'amount' => $r['amount'] === null ? null : self::fixed($r['amount']),
                    'amount_idr' => $r['amount_idr'] === null ? null : self::fixed($r['amount_idr']),
                    'accounts' => $r['accounts'],
                    'numbers' => array_values(array_filter(array_map(fn ($n) => self::item($n['col'], $n['values']), $r['numbers']))),
                ], $rows),
            ];
        }

        $items = fn (string $place) => array_values(array_filter(array_map(
            fn ($s) => self::item($s['col'], $s['values']),
            array_filter($shown, fn ($k) => str_starts_with($k, $place.'|'), ARRAY_FILTER_USE_KEY),
        )));
        $blocks = [];
        foreach ($groups as $group) {
            if ($list = $items($group->place())) {
                $blocks[] = ['name' => $group->name, 'items' => $list];
            }
        }

        return [
            'cif' => $cif,
            'name' => mb_substr($name ?? $cif, 0, 150),
            'branch_code' => $branch === null ? null : mb_substr($branch, 0, 20),
            'branch_id' => $branch === null ? null : ($branches[BranchCodes::canonical($branch)] ?? null),
            'kind' => $kind?->value,
            'sales_codes' => json_encode($sales),
            'opened_at' => $opened?->toDateString(),
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'summary' => json_encode([
                'as_of' => $now->toIso8601String(),
                'facts' => $items(CustomerColumns::HEADER),
                'sections' => $sections,
                'groups' => $blocks,
                'unmapped' => array_values(array_map(fn ($u) => [
                    'label' => $u['label'],
                    'value' => implode(', ', array_slice(array_values(array_unique($u['values'])), 0, 5)),
                    'values' => null,
                    'numeric' => false,
                ], $unmapped)),
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    /**
     * One shown column combined over the accounts it covers; null when there is nothing to show.
     *
     * @param  list<array{0: string, 1: string}>  $values  [account, raw value]
     */
    public static function item(array $col, array $values): ?array
    {
        $agg = $col['agg'] ?? 'first';
        $filled = array_values(array_filter($values, fn ($v) => $v[1] !== ''));
        // A date column of an .xlsx file holds Excel day numbers
        $dated = preg_match('/date|tgl|tanggal|jatuhtempo/', CustomerColumns::key($col['header']));
        $label = fn (string $v) => $dated && preg_match('/^\d{5}(\.\d+)?$/', $v) && ($d = CsvReader::date($v)) ? $d->toDateString() : CustomerColumns::labelOf($col, $v);
        $item = ['label' => $col['label'], 'value' => null, 'values' => null, 'numeric' => in_array($agg, CustomerColumns::NUMERIC, true)];

        switch ($agg) {
            case 'any_yes':
                $item['value'] = array_filter($values, fn ($v) => CustomerColumns::isYes($v[1])) ? 'Ya' : 'Tidak';
                break;
            case 'count':
                if (! $filled) {
                    return null;
                }
                $item['value'] = (string) count($filled);
                break;
            case 'none':
                if (! $filled) {
                    return null;
                }
                $item['values'] = array_map(fn ($v) => ['account' => $v[0], 'value' => $label($v[1])], $filled);
                break;
            case 'distinct':
                if (! $filled) {
                    return null;
                }
                $item['value'] = implode(', ', array_values(array_unique(array_filter(array_map(fn ($v) => $label($v[1]), $filled)))));
                break;
            case 'sum':
            case 'avg':
            case 'max':
            case 'min':
                $numbers = array_values(array_filter(array_map(fn ($v) => CsvReader::number($v[1]), $filled), fn ($n) => $n !== null));
                if (! $numbers) {
                    return null;
                }
                $item['value'] = self::fixed(match ($agg) {
                    'avg' => array_sum($numbers) / count($numbers),
                    'max' => max($numbers),
                    'min' => min($numbers),
                    default => array_sum($numbers),
                });
                break;
            default:
                if (! $filled) {
                    return null;
                }
                $item['value'] = $label($filled[0][1]);
        }

        return $item['value'] === '' ? null : $item;
    }

    private function save(array $batch): void
    {
        Customer::upsert($batch, ['cif'], ['name', 'branch_code', 'branch_id', 'kind', 'sales_codes', 'opened_at', 'last_seen_at', 'summary', 'updated_at']);
    }

    private static function fixed(float $n): string
    {
        return number_format($n, 2, '.', '');
    }
}
