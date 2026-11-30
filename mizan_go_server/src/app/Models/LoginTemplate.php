<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A login look an admin made for a day the app has no drawing for, used again by events. */
class LoginTemplate extends Model
{
    protected $fillable = ['name', 'hero_path', 'background', 'accent', 'headline', 'message', 'date_label', 'created_by'];

    public function themes(): HasMany
    {
        return $this->hasMany(LoginTheme::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
