<?php

namespace App\Customers;

use App\Imports\CsvReader;
use App\Models\Customer;

/**
 * The fields an account row keeps in its own columns (CIF, account number, product key, currency,
 * amounts, sales code), read from the row's cells with a sheet's mapping. Used on upload, and again
 * on every saved mapping, so a role given to any column applies to the data already uploaded.
 */
final class AccountFields
{
    /** @var array<string, ?string> role => header */
    private array $single = [];

    /** @var list<string> */
    private array $product = [];

    /** @var list<string> headers whose values must be numbers */
    private array $numbers = [];

    public function __construct(array $columns)
    {
        foreach ($columns as $col) {
            $role = ColumnRole::from($col['role']);
            if ($role->isSingle()) {
                $this->single[$role->value] ??= $col['header'];
            }
            if ($role === ColumnRole::Product) {
                $this->product[] = $col['header'];
            }
            if (CustomerColumns::isNumeric($col)) {
                $this->numbers[] = $col['header'];
            }
        }
    }

    /**
     * @param  array<string, string>  $data  cell values by header
     * @return array{0: ?string, 1: array} a problem for the admin, or the fields
     */
    public function read(array $data): array
    {
        $get = fn (ColumnRole $r) => isset($this->single[$r->value]) ? trim((string) ($data[$this->single[$r->value]] ?? '')) : '';
        $cif = Customer::normalizeCif($get(ColumnRole::Cif));
        if ($cif === '') {
            return ['the CIF is empty', []];
        }
        if (mb_strlen($cif) > 30) {
            return ['the CIF is longer than 30 characters', []];
        }
        foreach ($this->numbers as $header) {
            $v = trim((string) ($data[$header] ?? ''));
            if ($v !== '' && CsvReader::number($v) === null) {
                return ["\"$v\" in $header is not a number", []];
            }
        }

        $product = implode('|', array_map(fn ($h) => CustomerColumns::key((string) ($data[$h] ?? '')), $this->product));
        $number = fn (ColumnRole $r) => $get($r) === '' ? null : CsvReader::number($get($r));

        return [null, [
            'cif' => $cif,
            'account_no' => mb_substr($get(ColumnRole::Account), 0, 50) ?: null,
            'product_key' => trim($product, '|') === '' ? null : mb_substr($product, 0, 200),
            'currency' => mb_substr(mb_strtoupper($get(ColumnRole::Currency)), 0, 10) ?: null,
            'amount' => $number(ColumnRole::Amount),
            'amount_idr' => $number(ColumnRole::AmountIdr),
            'sales_code' => mb_substr($get(ColumnRole::SalesCode), 0, 60) ?: null,
        ]];
    }
}
