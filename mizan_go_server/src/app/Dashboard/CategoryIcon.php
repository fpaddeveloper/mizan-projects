<?php

namespace App\Dashboard;

/** Animated icons drawn in the app's Rive file; the app picks one by its key. */
enum CategoryIcon: string
{
    case MONEYBAG = 'moneybag';
    case RECEIPT = 'receipt';
    case JAR = 'jar';
    case COINHAND = 'coinhand';
    case CROWN = 'crown';
    case BARCHART = 'barchart';
    case CALCULATOR = 'calculator';
    case LOCK = 'lock';
    case GROWTH = 'growth';
    case FLOW = 'flow';
    case BANK = 'bank';
    case WALLET = 'wallet';
    case COIN = 'coin';
    case STAR = 'star';

    public function label(): string
    {
        return match ($this) {
            self::MONEYBAG => 'Money bag (funding)',
            self::RECEIPT => 'Receipt (fees)',
            self::JAR => 'Savings jar',
            self::COINHAND => 'Coin in hand (financing)',
            self::CROWN => 'Crown (priority)',
            self::BARCHART => 'Bar chart',
            self::CALCULATOR => 'Calculator',
            self::LOCK => 'Lock',
            self::GROWTH => 'Growing plant (investment)',
            self::FLOW => 'Money flow',
            self::BANK => 'Bank building',
            self::WALLET => 'Wallet',
            self::COIN => 'Coin',
            self::STAR => 'Star',
        };
    }

    /** Best guess for a category nobody has set an icon for yet. */
    public static function guess(string $category): self
    {
        $name = mb_strtolower($category);
        $words = [
            'lock' => self::LOCK, 'saving' => self::JAR, 'tabungan' => self::JAR, 'mutual' => self::GROWTH,
            'reksa' => self::GROWTH, 'invest' => self::GROWTH, 'financ' => self::COINHAND, 'pembiayaan' => self::COINHAND,
            'priority' => self::CROWN, 'prioritas' => self::CROWN, 'reclass' => self::CALCULATOR, 'pnl' => self::BARCHART,
            'laba' => self::BARCHART, 'flow' => self::FLOW, 'fee' => self::RECEIPT, 'income' => self::RECEIPT,
            'funding' => self::MONEYBAG, 'dana' => self::MONEYBAG, 'casa' => self::WALLET, 'bank' => self::BANK,
        ];
        foreach ($words as $word => $icon) {
            if (str_contains($name, $word)) {
                return $icon;
            }
        }

        return self::STAR;
    }
}
