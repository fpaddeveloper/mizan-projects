<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One applied upload of the HR employee file. */
class EmployeeImport extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['file_name', 'user_id', 'summary'];

    protected function casts(): array
    {
        return ['summary' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
