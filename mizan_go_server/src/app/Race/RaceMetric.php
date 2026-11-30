<?php

namespace App\Race;

/** What the sales race ranks people by. Each metric has its own CSV upload. */
enum RaceMetric: string
{
    case Position = 'position';
    case Acquisition = 'acquisition';

    public function label(): string
    {
        return match ($this) {
            self::Position => 'Position',
            self::Acquisition => 'Acquisition',
        };
    }

    /** Header of the volume column in the CSV. */
    public function csvColumn(): string
    {
        return match ($this) {
            self::Position => 'Volume Posisi',
            self::Acquisition => 'Volume Akuisisi',
        };
    }

    /**
     * Position is a balance: each month-end is a snapshot. Acquisition is a flow:
     * the season total adds the months up.
     */
    public function isCumulative(): bool
    {
        return $this === self::Acquisition;
    }
}
