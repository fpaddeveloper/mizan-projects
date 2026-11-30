<?php

namespace App\Models;

use App\Race\RaceMetric;
use Illuminate\Database\Eloquent\Model;

/** Month-end volume of one person for one metric, in full Rupiah. */
class SalesVolume extends Model
{
    protected $fillable = ['metric', 'marketing_name', 'date', 'volume'];

    protected function casts(): array
    {
        return [
            'metric' => RaceMetric::class,
            'date' => 'date',
            'volume' => 'decimal:2',
        ];
    }
}
