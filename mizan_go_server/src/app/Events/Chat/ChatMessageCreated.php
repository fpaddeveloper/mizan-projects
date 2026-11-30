<?php

namespace App\Events\Chat;

use App\Chat\ChatPayload;
use App\Chat\MessageKind;
use App\Models\ChatMessage;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/** A new message. Internal notes only reach the desk channel, which only the helpdesk can join. */
class ChatMessageCreated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    public array $payload;

    private int $requesterId;

    private int $deskId;

    private bool $internal;

    public function __construct(ChatMessage $message)
    {
        $message->loadMissing(['sender', 'conversation', 'attachment']);
        $this->payload = ChatPayload::message($message);
        $this->requesterId = $message->conversation->requester_id;
        $this->deskId = $message->conversation->desk_id;
        $this->internal = $message->kind === MessageKind::Note;
    }

    public function broadcastOn(): array
    {
        $channels = [new PresenceChannel("chat.desk.{$this->deskId}")];
        if (! $this->internal) {
            $channels[] = new PrivateChannel("chat.user.{$this->requesterId}");
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'message.created';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
