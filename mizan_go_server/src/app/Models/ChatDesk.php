<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ChatDesk extends Model
{
    protected $fillable = ['code', 'name', 'description', 'is_active'];

    protected $attributes = ['is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'chat_desk_agents', 'desk_id', 'user_id')
            ->withPivot('is_supervisor')
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
