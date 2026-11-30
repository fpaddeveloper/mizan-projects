<?php

namespace App\Race;

/** Today = the latest month-end in the data. Season = the calendar year of that month. */
enum RacePeriod: string
{
    case Today = 'today';
    case Season = 'season';
}
