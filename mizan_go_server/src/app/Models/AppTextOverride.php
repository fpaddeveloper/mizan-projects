<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A text set in the admin; the app shows it in place of its own. */
class AppTextOverride extends Model
{
    protected $fillable = ['locale', 'key', 'text', 'updated_by'];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
