<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerUpload extends Model
{
    public const QUEUED = 'queued';

    public const PROCESSING = 'processing';

    public const DONE = 'done';

    public const FAILED = 'failed';

    protected $fillable = ['filename', 'path', 'status', 'sources', 'row_count', 'cif_count', 'report', 'formats', 'uploaded_by'];

    protected function casts(): array
    {
        return ['sources' => 'array', 'report' => 'array', 'formats' => 'array'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isRunning(): bool
    {
        return in_array($this->status, [self::QUEUED, self::PROCESSING], true);
    }
}
