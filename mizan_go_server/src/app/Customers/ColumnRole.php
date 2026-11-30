<?php

namespace App\Customers;

/** What a column of the customer data means. */
enum ColumnRole: string
{
    case Cif = 'cif';
    case Name = 'name';
    case Branch = 'branch';
    case Kind = 'kind';
    case OpenedAt = 'opened_at';
    case SalesCode = 'sales_code';
    case Account = 'account';
    // Part of the product name in the pop-up, e.g. prod_typ + lock_flag = "SA Lock"
    case Product = 'product';
    case Currency = 'currency';
    // Summed per product and currency
    case Amount = 'amount';
    // Summed as the Rupiah total
    case AmountIdr = 'amount_idr';
    // Shown in the pop-up: at the top, on each product row, or in a category the admin made,
    // combined with the column's agg (CustomerColumns::AGGS)
    case Show = 'show';
    // New and not decided yet: kept and shown to admins only, until someone decides
    case Unmapped = 'unmapped';
    // Decided not to show; kept with the account
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Cif => 'CIF',
            self::Name => 'Customer name',
            self::Branch => 'CIF branch',
            self::Kind => 'Customer type',
            self::OpenedAt => 'CIF open date',
            self::SalesCode => 'Sales code',
            self::Account => 'Account number',
            self::Product => 'Product name part',
            self::Currency => 'Currency',
            self::Amount => 'Amount (original currency)',
            self::AmountIdr => 'Amount in Rupiah',
            self::Show => 'Show in the pop-up',
            self::Unmapped => 'Not decided yet',
            self::Hidden => 'Don\'t show',
        };
    }

    /** At most one column per sheet may have it. */
    public function isSingle(): bool
    {
        return ! in_array($this, [self::Product, self::Show, self::Unmapped, self::Hidden], true);
    }

    /** What stops working when no column has this role. */
    public function missingEffect(): ?string
    {
        return match ($this) {
            self::Cif, self::Name => 'Required: the sheet can\'t be read without it.',
            self::Branch => 'No "customer from another branch" warning.',
            self::Kind => 'The pop-up shows no customer type.',
            self::OpenedAt => 'NTB closings are checked with the first upload date instead.',
            self::SalesCode => 'No "managed by another sales" warning, and amounts are hidden from every sales.',
            self::Amount => 'The pop-up shows products without amounts.',
            default => null,
        };
    }
}
