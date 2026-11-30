<?php

namespace App\Chat;

use App\Jobs\SendChatPush;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Decides who gets a push notification. The server always sends; the app hides it when that chat is open.
 */
class ChatNotifier
{
    public function messageSent(ChatConversation $c, ChatMessage $m, User $sender): void
    {
        // Notes are the helpdesk's own
        if ($m->kind === MessageKind::Note) {
            return;
        }
        $preview = $this->previewOf($m->kind, $m->body);

        if ($sender->id === $c->requester_id) {
            $this->push([$c->assignee_id], $sender->name, $preview, $c, 'message');

            return;
        }

        $this->push([$c->requester_id], $c->desk->name, $preview, $c, 'message');
    }

    private function push(array $userIds, string $title, string $body, ChatConversation $c, string $type): void
    {
        $userIds = array_values(array_unique(array_filter($userIds)));
        if ($userIds === []) {
            return;
        }

        SendChatPush::dispatch($userIds, $title, $body, [
            'type' => $type,
            'conversation_id' => $c->id,
            'desk_id' => (string) $c->desk_id,
        ])->afterCommit();
    }

    /** The message as a notification shows it. The photo itself never goes in (it would pass through Google and Apple). */
    public function previewOf(MessageKind $kind, string $body): string
    {
        $preview = Str::limit(Str::squish($body), (int) config('chat.preview_length'));
        if ($kind === MessageKind::Image) {
            return $preview === '' ? '📷 Photo' : "📷 {$preview}";
        }

        return $preview;
    }
}
