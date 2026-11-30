<?php

namespace App\Models;

use App\Push\Audience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Dashboard extends Model
{
    public const READY = 'ready';

    public const DOWN = 'down';

    protected $fillable = ['title', 'description', 'category', 'embed_url', 'thumbnail_path', 'sort_order', 'active', 'audience', 'created_by'];

    protected $attributes = ['maintenance_status' => self::READY];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'sort_order' => 'integer', 'down_since' => 'datetime', 'audience' => 'array'];
    }

    /** Who sees it; a dashboard saved before audiences existed is for everyone. */
    public function audienceOf(): Audience
    {
        return $this->audience === null ? new Audience(everyone: true) : Audience::fromArray($this->audience);
    }

    public function isDown(): bool
    {
        return $this->maintenance_status === self::DOWN;
    }

    /** People who check this dashboard every morning and bring it back with Finish. */
    public function maintainers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'dashboard_maintainers')->withTimestamps();
    }

    public function filters(): HasMany
    {
        return $this->hasMany(DashboardFilter::class)->orderBy('position');
    }

    /** null = card without an image. */
    public function thumbnailUrl(): ?string
    {
        return $this->thumbnail_path ? url(Storage::disk('public')->url($this->thumbnail_path)) : null;
    }
}
