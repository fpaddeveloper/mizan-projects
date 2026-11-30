<?php

namespace App\Models;

use App\Campaigns\Placeholders;
use App\Push\Audience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/** A campaign poster: a popup when the app opens and a banner on Home while it runs. */
class Campaign extends Model
{
    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_LIVE = 'live';

    public const STATUS_ENDED = 'ended';

    public const STATUS_PAUSED = 'paused';

    /** Where a campaign can lead: the app's notification targets, a page of text, or a website. */
    public const TARGETS = PushNotification::TARGETS + ['page' => 'A page of text', 'link' => 'A website (outside the app)'];

    protected $fillable = [
        'title', 'alt_text', 'banner_path', 'popup_path', 'bg_color', 'cta_label', 'target', 'target_id', 'body', 'body_values', 'link_url',
        'audience', 'priority', 'version', 'starts_at', 'ends_at', 'active', 'show_on_login', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'body_values' => 'array',
            'priority' => 'integer',
            'version' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'active' => 'boolean',
            'show_on_login' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Active and inside its dates at $at (default now). */
    public function scopeLive(Builder $query, ?Carbon $at = null): Builder
    {
        $at ??= now();

        return $query->where('active', true)->where('starts_at', '<=', $at)->where('ends_at', '>', $at);
    }

    /** The page text with each {name} replaced by its value. */
    public function filledBody(): string
    {
        return Placeholders::fill($this->body, $this->body_values);
    }

    public function audienceOf(): Audience
    {
        return Audience::fromArray($this->audience ?? []);
    }

    public function status(): string
    {
        return match (true) {
            ! $this->active => self::STATUS_PAUSED,
            $this->starts_at->isFuture() => self::STATUS_SCHEDULED,
            ! $this->ends_at->isFuture() => self::STATUS_ENDED,
            default => self::STATUS_LIVE,
        };
    }

    /** Path on this server, e.g. "/storage/campaigns/x.jpg". The app puts its own server address in front. */
    public static function imagePath(?string $path): ?string
    {
        return $path ? parse_url(Storage::disk('public')->url($path), PHP_URL_PATH) : null;
    }

    /** Full URL, for the admin. */
    public static function imageUrl(?string $path): ?string
    {
        return $path ? url(Storage::disk('public')->url($path)) : null;
    }
}
