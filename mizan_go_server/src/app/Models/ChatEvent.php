<?php

namespace App\Models;

use App\Chat\ChatAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'conversation_id', 'action', 'actor_id', 'from_desk_id', 'to_desk_id', 'from_agent_id', 'to_agent_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'action' => ChatAction::class,
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function fromAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_agent_id');
    }

    public function toAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'to_agent_id');
    }
}
