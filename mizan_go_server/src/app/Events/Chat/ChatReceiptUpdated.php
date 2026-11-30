<?php

namespace App\Events\Chat;

use App\Models\ChatConversation;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** Someone's delivered or read position moved; the other side updates its ticks. */
class ChatReceiptUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    private int $requesterId;

    private int $deskId;

    public array $payload;

    public function __construct(ChatConversation $conversation, int $userId, int $deliveredId, int $readId)
    {
        $this->requesterId = $conversation->requester_id;
        $this->deskId = $conversation->desk_id;
        $this->payload = [
            'conversation_id' => $conversation->id,
            'user_id' => $userId,
            'side' => $userId === $conversation->requester_id ? 'requester' : 'agent',
            'delivered_id' => $deliveredId,
            'read_id' => $readId,
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("chat.user.{$this->requesterId}"),
            new PresenceChannel("chat.desk.{$this->deskId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'message.receipt';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
