<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatAttachment extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['id', 'message_id', 'path', 'thumb_path', 'width', 'height', 'size'];

    protected $hidden = ['path', 'thumb_path'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'message_id');
    }
}
