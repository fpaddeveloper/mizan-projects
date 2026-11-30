<?php

namespace App\Chat;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Read side: lists with unread counts, receipts, and what the viewer may do. */
class ChatQuery
{
    public function __construct(private ChatAccess $access) {}

    public function base(User $viewer, bool $withNotes): Builder
    {
        return ChatConversation::query()
            ->select('chat_conversations.*')
            ->addSelect(['unread' => ChatMessage::query()
                ->selectRaw('count(*)')
                ->whereColumn('chat_messages.conversation_id', 'chat_conversations.id')
                ->where(fn ($q) => $q->whereNull('chat_messages.sender_id')->orWhere('chat_messages.sender_id', '!=', $viewer->id))
                ->when(! $withNotes, fn ($q) => $q->where('chat_messages.kind', '!=', MessageKind::Note->value))
                ->whereRaw(
                    'chat_messages.id > coalesce((select r.last_read_id from chat_reads r where r.conversation_id = chat_conversations.id and r.user_id = ?), 0)',
                    [$viewer->id],
                ),
            ])
            ->with(['desk', 'requester', 'assignee', 'lastMessage.sender', 'lastMessage.attachment', 'helpTopic', 'helpArticle']);
    }

    public function summary(ChatConversation $c): array
    {
        return ChatPayload::conversation($c) + ['unread' => (int) ($c->unread ?? 0)];
    }

    /** Full detail for one viewer: their role, allowed actions, and both sides' ticks. */
    public function detail(User $viewer, ChatConversation $c): array
    {
        $c = $this->base($viewer, $this->access->canSeeInternal($viewer, $c))->whereKey($c->id)->firstOrFail();

        $reads = DB::table('chat_reads')->where('conversation_id', $c->id)->get();
        $requester = $reads->firstWhere('user_id', $c->requester_id);
        $agents = $reads->where('user_id', '!=', $c->requester_id);

        $isRequester = $this->access->isRequester($viewer, $c);

        return $this->summary($c) + [
            'viewer_role' => $isRequester ? 'requester' : 'agent',
            'can' => [
                'reply' => $this->access->canReply($viewer, $c),
                'note' => $this->access->canNote($viewer, $c),
                'close' => $c->isOpen() && $this->access->canClose($viewer, $c),
                'see_internal' => $this->access->canSeeInternal($viewer, $c),
            ],
            'receipts' => [
                'requester' => [
                    'delivered_id' => (int) ($requester->last_delivered_id ?? 0),
                    'read_id' => (int) ($requester->last_read_id ?? 0),
                ],
                'agent' => [
                    'delivered_id' => (int) ($agents->max('last_delivered_id') ?? 0),
                    'read_id' => (int) ($agents->max('last_read_id') ?? 0),
                ],
            ],
        ];
    }
}
