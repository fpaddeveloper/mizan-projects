<?php

namespace App\Push;

use App\Chat\ChatNotifier;
use App\Chat\Helpdesk;
use App\Chat\MessageKind;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * What a phone that can't get pushes (iPhones, until Apple push is set up) should still ring for: the inbox
 * notifications and chat messages that came since it last asked and are still unread. The phone keeps the
 * cursor; the first time it has none, it only gets one, so an install doesn't ring for old news.
 */
class MissedNotifications
{
    public const LIMIT = 20;

    public function __construct(private ChatNotifier $chat, private Helpdesk $helpdesk) {}

    /**
     * @return array{inbox: list<array>, chat: list<array>, cursor: array{inbox: int, chat: int}}
     */
    public function for(User $user, ?int $inboxAfter, ?int $chatAfter): array
    {
        $inbox = $inboxAfter === null ? [] : $this->inbox($user, $inboxAfter);
        $chat = $chatAfter === null ? [] : $this->chat($user, $chatAfter);

        return [
            'inbox' => $inbox,
            'chat' => $chat,
            'cursor' => [
                // Where a full page stops, the next ask goes on from there
                'inbox' => count($inbox) === self::LIMIT ? end($inbox)['id'] : (int) DB::table('push_notification_recipients')->max('id'),
                'chat' => count($chat) === self::LIMIT ? end($chat)['id'] : (int) DB::table('chat_messages')->max('id'),
            ],
        ];
    }

    private function inbox(User $user, int $after): array
    {
        $rows = DB::table('push_notification_recipients as r')
            ->join('push_notifications as n', 'n.id', '=', 'r.notification_id')
            ->where('r.user_id', $user->id)
            ->where('r.id', '>', $after)
            ->whereNull('r.read_at')
            ->where('n.status', PushNotification::STATUS_SENT)
            ->where('r.created_at', '>=', now()->subDays(config('push.inbox_days')))
            ->orderBy('r.id')
            ->limit(self::LIMIT)
            ->get(['r.id as entry_id', 'r.created_at as received_at', 'n.*']);

        return PushNotification::hydrate($rows->map(fn ($r) => (array) $r)->all())->map(function (PushNotification $n) use ($user) {
            [$title, $body] = $n->renderFor($user);

            return [
                'id' => (int) $n->entry_id,
                'title' => $title,
                'body' => $body,
                'target' => $n->target,
                'target_id' => $n->target_id !== null ? (int) $n->target_id : null,
                'created_at' => Carbon::parse($n->received_at)->toIso8601String(),
            ];
        })->values()->all();
    }

    /**
     * The same messages ChatNotifier pushes: the helpdesk's replies to the person who asked, and the asker's
     * messages to the helpdesk handling the chat. Not notes or system lines, not their own, not read yet.
     */
    private function chat(User $user, int $after): array
    {
        $rows = DB::table('chat_messages as m')
            ->join('chat_conversations as c', 'c.id', '=', 'm.conversation_id')
            ->leftJoin('chat_reads as cr', fn ($j) => $j->on('cr.conversation_id', '=', 'c.id')->where('cr.user_id', $user->id))
            ->leftJoin('users as s', 's.id', '=', 'm.sender_id')
            ->where('m.id', '>', $after)
            ->whereIn('m.kind', [MessageKind::Text->value, MessageKind::Image->value])
            ->where('m.sender_id', '!=', $user->id)
            ->whereRaw('m.id > coalesce(cr.last_read_id, 0)')
            ->where(fn ($q) => $q
                ->where('c.requester_id', $user->id)
                ->orWhere(fn ($q) => $q->where('c.assignee_id', $user->id)->whereColumn('m.sender_id', 'c.requester_id')))
            ->orderBy('m.id')
            ->limit(self::LIMIT)
            ->get(['m.id', 'm.kind', 'm.body', 'm.conversation_id', 'm.created_at', 'c.requester_id', 'c.desk_id', 's.name as sender']);

        return $rows->map(fn ($m) => [
            'id' => (int) $m->id,
            // The asker sees the desk's name, never the person behind it
            'title' => (int) $m->requester_id === $user->id ? $this->helpdesk->name() : (string) $m->sender,
            'body' => $this->chat->previewOf(MessageKind::from($m->kind), $m->body),
            'conversation_id' => $m->conversation_id,
            'desk_id' => (int) $m->desk_id,
            'created_at' => Carbon::parse($m->created_at)->toIso8601String(),
        ])->values()->all();
    }
}
