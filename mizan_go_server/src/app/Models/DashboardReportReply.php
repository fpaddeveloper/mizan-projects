<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardReportReply extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['report_id', 'user_id', 'body', 'closing'];

    protected function casts(): array
    {
        return ['closing' => 'boolean', 'created_at' => 'datetime'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(DashboardReport::class, 'report_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
