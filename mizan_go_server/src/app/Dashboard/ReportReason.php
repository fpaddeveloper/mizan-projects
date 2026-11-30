<?php

namespace App\Dashboard;

/** Why a user reported a dashboard from the app; the app sends the key. */
enum ReportReason: string
{
    case DATA_WRONG = 'data_wrong';
    case NOT_LOADING = 'not_loading';
    case FILTER_WRONG = 'filter_wrong';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::DATA_WRONG => 'Data looks wrong',
            self::NOT_LOADING => "Doesn't load",
            self::FILTER_WRONG => 'Filter not right for me',
            self::OTHER => 'Something else',
        };
    }

    /** In the maintainers' push, which is in Indonesian. */
    public function pushLabel(): string
    {
        return match ($this) {
            self::DATA_WRONG => 'Data terlihat salah',
            self::NOT_LOADING => 'Tidak bisa dimuat',
            self::FILTER_WRONG => 'Filter tidak sesuai',
            self::OTHER => 'Masalah lain',
        };
    }
}
