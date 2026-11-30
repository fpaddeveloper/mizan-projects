<?php

namespace App\Models;

use App\Dashboard\LookerUrl;
use App\Dashboard\ProfileAttribute;
use App\Dashboard\UnmatchedBehavior;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Looker filter filled from a profile attribute (always operator IN). The choices come from the system
 * (ProfileAttribute::values()).
 */
class DashboardFilter extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'dashboard_id', 'position', 'param_id', 'attribute',
        'unmatched', 'user_selectable', 'button_label', 'visible_positions',
    ];

    protected function casts(): array
    {
        return [
            'attribute' => ProfileAttribute::class,
            'unmatched' => UnmatchedBehavior::class,
            'user_selectable' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class);
    }

    /** Positions that see the filter button; empty = every position. */
    public function visiblePositions(): array
    {
        return LookerUrl::splitItems($this->visible_positions);
    }

    /** The filter button shows for $user (enabled by an admin and their position is included). Positions match exactly. */
    public function buttonVisibleTo(?User $user): bool
    {
        if (! $this->user_selectable || $user === null) {
            return false;
        }
        $positions = $this->visiblePositions();

        return $positions === [] || in_array($user->job_title, $positions, true);
    }
}
