<?php

namespace App\Models;

use App\Dashboard\MaintenanceAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardMaintenanceLog extends Model
{
    public const SOURCE_APP = 'app';

    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_SYSTEM = 'system';

    public const UPDATED_AT = null;

    protected $fillable = ['dashboard_id', 'dashboard_title', 'user_id', 'action', 'source', 'note', 'down_since', 'created_at'];

    protected function casts(): array
    {
        return [
            'action' => MaintenanceAction::class,
            'down_since' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** How long the dashboard was down, on a finish row. */
    public function downMinutes(): ?int
    {
        return $this->action === MaintenanceAction::FINISH && $this->down_since
            ? (int) $this->down_since->diffInMinutes($this->created_at)
            : null;
    }
}
