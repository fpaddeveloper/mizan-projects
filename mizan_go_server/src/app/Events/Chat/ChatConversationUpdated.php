<?php

namespace App\Events\Chat;

use App\Chat\ChatPayload;
use App\Models\ChatConversation;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Status or handler changed. */
class ChatConversationUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public array $payload;

    private int $deskId;

    public function __construct(ChatConversation $conversation, public string $action)
    {
        $this->payload = ChatPayload::conversation(ChatPayload::load($conversation->refresh()));
        $this->deskId = $conversation->desk_id;
        $this->payload['action'] = $action;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("chat.user.{$this->payload['requester']['id']}"),
            new PresenceChannel("chat.desk.{$this->deskId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'conversation.updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
