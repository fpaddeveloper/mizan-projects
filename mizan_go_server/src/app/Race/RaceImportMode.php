<?php

namespace App\Race;

/** What an upload does to months that already have data. */
enum RaceImportMode: string
{
    /** Every month in the file is replaced; people missing from the file lose that month. */
    case Replace = 'replace';

    /** Only people in the file are added or updated; everybody else keeps their values. */
    case Update = 'update';

    public function label(): string
    {
        return match ($this) {
            self::Replace => 'Replace whole months',
            self::Update => 'Update people in file',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Replace => 'For the full monthly report. People not in the file lose their values for those months.',
            self::Update => 'For corrections. Only people in the file change; everyone else stays as is.',
        };
    }
}
