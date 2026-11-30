<?php

namespace App\Models;

use App\LoginScreen\LoginPreset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A look of the app's login screen: an event with dates, or new text for one time of day. */
class LoginTheme extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_LIVE = 'live';

    public const STATUS_ENDED = 'ended';

    public const STATUS_PAUSED = 'paused';

    protected $fillable = [
        'preset', 'login_template_id', 'name', 'starts_at', 'ends_at', 'headline', 'message', 'date_label', 'date_value',
        'background', 'accent', 'hero_path', 'active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'preset' => LoginPreset::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LoginTemplate::class, 'login_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeEvents(Builder $query): Builder
    {
        return $query->whereNotNull('starts_at')->whereNotNull('ends_at');
    }

    public function scopeDefaults(Builder $query): Builder
    {
        return $query->whereNull('starts_at');
    }

    public function isEvent(): bool
    {
        return $this->starts_at !== null && $this->ends_at !== null;
    }

    public function status(): string
    {
        return match (true) {
            ! $this->active => self::STATUS_PAUSED,
            ! $this->isEvent() => self::STATUS_LIVE,
            $this->starts_at->isFuture() => self::STATUS_SCHEDULED,
            ! $this->ends_at->isFuture() => self::STATUS_ENDED,
            default => self::STATUS_LIVE,
        };
    }

    public function title(): string
    {
        return $this->name ?: $this->artLabel();
    }

    /** What the app draws: a built-in illustration or the admin's template. */
    public function artLabel(): string
    {
        return $this->template?->name ?? $this->preset->label();
    }

    public function headlineShown(): string
    {
        return $this->headline ?? $this->template?->headline ?? $this->preset->headline();
    }

    public function backgroundShown(): string
    {
        return $this->background ?? $this->template?->background ?? $this->preset->background();
    }
}
