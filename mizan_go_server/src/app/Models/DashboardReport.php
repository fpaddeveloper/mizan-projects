<?php

namespace App\Models;

use App\Dashboard\ReportReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DashboardReport extends Model
{
    protected $fillable = ['dashboard_id', 'user_id', 'reason', 'note', 'selections', 'resolved_at', 'resolved_by'];

    protected function casts(): array
    {
        return [
            'reason' => ReportReason::class,
            'selections' => 'array',
            'resolved_at' => 'datetime',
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

    public function photo(): HasOne
    {
        return $this->hasOne(DashboardReportPhoto::class, 'report_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(DashboardReportReply::class, 'report_id')->orderBy('id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
