<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardReportPhoto extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['id', 'report_id', 'path', 'thumb_path', 'width', 'height', 'size'];

    // Where the files are stays on the server
    protected $hidden = ['path', 'thumb_path'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(DashboardReport::class, 'report_id');
    }
}
