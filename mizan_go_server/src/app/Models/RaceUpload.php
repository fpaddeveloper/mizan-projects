<?php

namespace App\Models;

use App\Race\RaceImportMode;
use App\Race\RaceMetric;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** History of CSV uploads on the Race Data page. */
class RaceUpload extends Model
{
    protected $fillable = ['metric', 'mode', 'filename', 'rows_imported', 'rows_skipped', 'first_date', 'last_date', 'uploaded_by'];

    protected function casts(): array
    {
        return [
            'metric' => RaceMetric::class,
            'mode' => RaceImportMode::class,
            'first_date' => 'date',
            'last_date' => 'date',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
