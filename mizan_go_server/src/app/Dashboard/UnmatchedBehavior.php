<?php

namespace App\Dashboard;

/** User value not in the list: NO_FILTER = show the dashboard without this filter; HIDE = hide it. */
enum UnmatchedBehavior: string
{
    case NO_FILTER = 'NO_FILTER';
    case HIDE = 'HIDE';

    public function label(): string
    {
        return match ($this) {
            self::NO_FILTER => 'Show the dashboard without this filter',
            self::HIDE => 'Hide the dashboard from this user',
        };
    }
}
