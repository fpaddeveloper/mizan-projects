<?php

namespace App\Chat;

use App\Events\Chat\ChatConversationUpdated;
use App\Events\Chat\ChatMessageCreated;
use App\Events\Chat\ChatReceiptUpdated;
use App\Models\ChatConversation;
use App\Models\ChatEvent;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Every change to a conversation goes through here: one transaction, one row lock, one history entry.
 * Real-time events and push notifications are sent only after the transaction commits.
 */
class ChatService
{
    public function __construct(
        private ChatAccess $access,
        private ChatNotifier $notify,
        private ChatImages $images,
        private Helpdesk $helpdesk,
    ) {}

    /**
     * First message to the helpdesk; joins the open conversation if there is one. $context: the help answer read
     * before asking (help_topic_id, help_article_id), kept on the conversation.
     */
    public function start(User $user, string $body, ?string $clientId, array $context = []): ChatMessage
    {
        if ($existing = $this->sameClientMessage($clientId, $user)) {
            return $existing;
        }

        $open = ChatConversation::where('requester_id', $user->id)
            ->where('status', '!=', ConversationStatus::Closed)
            ->first();
        if ($open) {
            if ($context) {
                $open->update($context);
            }

            return $this->send($user, $open, $body, $clientId);
        }

        return $this->retryOnDuplicate($clientId, $user, fn () => DB::transaction(function () use ($user, $body, $clientId, $context) {
            $c = ChatConversation::create([
                'requester_id' => $user->id,
                'desk_id' => $this->helpdesk->desk()->id,
                ...$this->handler($user),
                ...$context,
            ]);
            $this->log($c, ChatAction::Opened, $user, toAgent: $c->assignee_id);

            $message = $this->addMessage($c, $user, MessageKind::Text, $body, $clientId);
            $this->markOwn($c, $user, $message->id);

            $this->notify->messageSent($c, $message, $user);

            return $message;
        }));
    }

    /** With $image the message is a photo and $body its caption. */
    public function send(User $user, ChatConversation $c, string $body, ?string $clientId, MessageKind $kind = MessageKind::Text, ?PreparedChatImage $image = null): ChatMessage
    {
        if ($existing = $this->sameClientMessage($clientId, $user, $c)) {
            return $existing;
        }
        $kind = $image ? MessageKind::Image : $kind;

        return $this->retryOnDuplicate($clientId, $user, fn () => $this->cleaningUp($image, fn () => DB::transaction(function () use ($user, $c, $body, $clientId, $kind, $image) {
            $c = $this->locked($c);

            if ($kind === MessageKind::Note) {
                $this->authorize($this->access->canNote($user, $c));
            } else {
                $this->authorize($this->access->canReply($user, $c), 'Only the agent handling this chat can reply.');
            }

            // Writing to a finished conversation opens it again, with whoever is the helpdesk now
            if ($kind !== MessageKind::Note && $c->status === ConversationStatus::Closed) {
                $c->update(['closed_at' => null, ...$this->handler($c->requester)]);
                $this->log($c, ChatAction::Reopened, $user, toAgent: $c->assignee_id);
                event(new ChatConversationUpdated($c, 'reopened'));
            }

            $message = $this->addMessage($c, $user, $kind, $body, $clientId, image: $image);
            if ($kind !== MessageKind::Note) {
                $this->markOwn($c, $user, $message->id);
            }
            $this->notify->messageSent($c, $message, $user);

            return $message;
        })));
    }

    public function close(User $user, ChatConversation $c): ChatConversation
    {
        return DB::transaction(function () use ($user, $c) {
            $c = $this->locked($c);
            $this->authorize($this->access->canClose($user, $c));
            if ($c->status === ConversationStatus::Closed) {
                throw ChatException::conflict('closed', 'This chat is already closed.');
            }

            $c->update(['status' => ConversationStatus::Closed, 'closed_at' => now()]);
            $this->log($c, ChatAction::Closed, $user);

            $byRequester = $this->access->isRequester($user, $c);
            $this->system($c, $byRequester ? 'Marked as done by the requester.' : 'Closed by the agent.', [
                'event' => 'closed',
                'by' => $byRequester ? 'requester' : 'agent',
            ]);

            event(new ChatConversationUpdated($c, 'closed'));

            return $c;
        });
    }

    /** Moves this person's delivered and read marks forward (never back). */
    public function markRead(User $user, ChatConversation $c, ?int $deliveredId, ?int $readId): array
    {
        $max = (int) $c->messages()->max('id');
        $read = min((int) $readId, $max);
        $delivered = min(max((int) $deliveredId, $read), $max);

        $row = DB::table('chat_reads')->where(['conversation_id' => $c->id, 'user_id' => $user->id])->first();
        $newDelivered = max($row->last_delivered_id ?? 0, $delivered);
        $newRead = max($row->last_read_id ?? 0, $read);

        if (! $row || $newDelivered !== (int) $row->last_delivered_id || $newRead !== (int) $row->last_read_id) {
            DB::table('chat_reads')->upsert([[
                'conversation_id' => $c->id,
                'user_id' => $user->id,
                'last_delivered_id' => $newDelivered,
                'last_read_id' => $newRead,
                'updated_at' => now(),
            ]], ['conversation_id', 'user_id'], ['last_delivered_id', 'last_read_id', 'updated_at']);

            event(new ChatReceiptUpdated($c, $user->id, $newDelivered, $newRead));
        }

        return ['delivered_id' => $newDelivered, 'read_id' => $newRead];
    }

    private function locked(ChatConversation $c): ChatConversation
    {
        return ChatPayload::load(ChatConversation::whereKey($c->id)->lockForUpdate()->firstOrFail());
    }

    private function addMessage(
        ChatConversation $c,
        ?User $sender,
        MessageKind $kind,
        string $body,
        ?string $clientId = null,
        ?array $meta = null,
        ?PreparedChatImage $image = null,
    ): ChatMessage {
        $message = ChatMessage::create([
            'conversation_id' => $c->id,
            'sender_id' => $sender?->id,
            'kind' => $kind,
            'body' => $body,
            'client_id' => $clientId,
            'meta' => $meta,
        ]);
        $message->setRelation('sender', $sender);
        $message->setRelation('conversation', $c);
        $message->setRelation('attachment', $image ? $this->images->store($message, $image) : null);

        // Notes stay out of the list preview, which the person asking also sees
        if ($kind !== MessageKind::Note) {
            $c->update(['last_message_id' => $message->id, 'last_message_at' => $message->created_at]);
        }

        event(new ChatMessageCreated($message));

        return $message;
    }

    private function system(ChatConversation $c, string $body, array $meta): ChatMessage
    {
        return $this->addMessage($c, null, MessageKind::System, $body, meta: $meta);
    }

    /** Status and handler for a conversation $requester opens: the helpdesk, or waiting while there is none. */
    private function handler(User $requester): array
    {
        $person = $this->helpdesk->personId();
        if ($person === null || $person === $requester->id) {
            return ['status' => ConversationStatus::Waiting, 'assignee_id' => null, 'claimed_at' => null];
        }

        return ['status' => ConversationStatus::Active, 'assignee_id' => $person, 'claimed_at' => now()];
    }

    private function log(
        ChatConversation $c,
        ChatAction $action,
        ?User $actor,
        ?int $fromAgent = null,
        ?int $toAgent = null,
        ?string $note = null,
    ): void {
        ChatEvent::create([
            'conversation_id' => $c->id,
            'action' => $action,
            'actor_id' => $actor?->id,
            'from_agent_id' => $fromAgent,
            'to_agent_id' => $toAgent,
            'note' => filled($note) ? $note : null,
        ]);
    }

    private function markOwn(ChatConversation $c, User $user, int $messageId): void
    {
        DB::table('chat_reads')->upsert([[
            'conversation_id' => $c->id,
            'user_id' => $user->id,
            'last_delivered_id' => $messageId,
            'last_read_id' => $messageId,
            'updated_at' => now(),
        ]], ['conversation_id', 'user_id'], ['last_delivered_id', 'last_read_id', 'updated_at']);
    }

    private function sameClientMessage(?string $clientId, User $user, ?ChatConversation $c = null): ?ChatMessage
    {
        if (! $clientId) {
            return null;
        }
        $m = ChatMessage::where('client_id', $clientId)->first();
        if (! $m) {
            return null;
        }
        if ($m->sender_id !== $user->id || ($c && $m->conversation_id !== $c->id)) {
            throw ChatException::conflict('client_id_taken', 'client_id is already used by another message.');
        }

        return $m;
    }

    // Photo files are written inside the transaction; when it does not commit they are removed again
    private function cleaningUp(?PreparedChatImage $image, callable $write): ChatMessage
    {
        try {
            return $write();
        } catch (Throwable $e) {
            if ($image) {
                $this->images->discard($image);
            }
            throw $e;
        }
    }

    // Two sends with the same client_id at the same moment: the loser returns the winner's message
    private function retryOnDuplicate(?string $clientId, User $user, callable $write): ChatMessage
    {
        try {
            return $write();
        } catch (UniqueConstraintViolationException $e) {
            if ($clientId && ($m = $this->sameClientMessage($clientId, $user))) {
                return $m;
            }
            throw $e;
        }
    }

    private function authorize(bool $allowed, ?string $message = null): void
    {
        if (! $allowed) {
            throw ChatException::forbidden($message ?? 'You are not allowed to do this.');
        }
    }
}
