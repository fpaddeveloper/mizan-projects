<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One upload of the RM Workstation workbook; the newest one's sheets are in use. */
class WorkstationUpload extends Model
{
    protected $table = 'rm_workstation_uploads';

    protected $fillable = ['filename', 'sheet_count', 'line_count', 'skipped_count', 'uploaded_by'];

    /** Sheets the last import left out and why; not stored */
    public array $notes = [];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
