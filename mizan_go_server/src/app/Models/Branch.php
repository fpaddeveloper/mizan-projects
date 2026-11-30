<?php

namespace App\Models;

use App\Live\LiveUpdates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    protected $fillable = ['code', 'name', 'area_id', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        // The app shows the branch's code and name on the profile, and dashboard filters match on the name
        static::updated(function (Branch $branch) {
            if ($branch->wasChanged(['code', 'name'])) {
                app(LiveUpdates::class)->users($branch->users()->pluck('id'), LiveUpdates::PROFILE, LiveUpdates::DASHBOARDS);
            }
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
