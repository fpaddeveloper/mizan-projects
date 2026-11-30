<?php

namespace App\Models;

use App\Chat\ConversationStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    use HasUuids;

    protected $fillable = [
        'requester_id', 'desk_id', 'assignee_id', 'status',
        'last_message_id', 'last_message_at', 'claimed_at', 'closed_at', 'help_topic_id', 'help_article_id',
    ];

    protected $attributes = ['status' => 'waiting'];

    protected function casts(): array
    {
        return [
            'status' => ConversationStatus::class,
            'last_message_at' => 'datetime',
            'claimed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function desk(): BelongsTo
    {
        return $this->belongsTo(ChatDesk::class, 'desk_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function lastMessage(): BelongsTo
    {
        return $this->belongsTo(ChatMessage::class, 'last_message_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class, 'conversation_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ChatEvent::class, 'conversation_id');
    }

    public function isOpen(): bool
    {
        return $this->status !== ConversationStatus::Closed;
    }

    public function helpTopic(): BelongsTo
    {
        return $this->belongsTo(HelpTopic::class, 'help_topic_id');
    }

    public function helpArticle(): BelongsTo
    {
        return $this->belongsTo(HelpArticle::class, 'help_article_id');
    }
}
