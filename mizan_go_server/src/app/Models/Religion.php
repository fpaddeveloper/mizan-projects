<?php

namespace App\Models;

use App\Live\LiveUpdates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Religion extends Model
{
    protected $fillable = ['name', 'plays_adzan', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['plays_adzan' => 'boolean', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::updated(function (Religion $religion) {
            if ($religion->wasChanged(['name', 'plays_adzan'])) {
                app(LiveUpdates::class)->users($religion->users()->pluck('id'), LiveUpdates::PROFILE);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** As the app sees it. */
    public function toApi(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'plays_adzan' => $this->plays_adzan];
    }
}
