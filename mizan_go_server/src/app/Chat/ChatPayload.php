<?php

namespace App\Chat;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\User;

/**
 * JSON shapes shared by the API and the real-time events, so the app parses one format. The helpdesk is never shown by
 * name: their messages and the handler carry the desk's name (e.g. "Human Agent") and no photo.
 */
class ChatPayload
{
    /** $requesterId: who asked, when the message's conversation isn't loaded. */
    public static function message(ChatMessage $m, ?int $requesterId = null): array
    {
        $requesterId ??= $m->conversation?->requester_id;
        $sender = $m->sender;

        return [
            'id' => $m->id,
            'conversation_id' => $m->conversation_id,
            'kind' => $m->kind->value,
            'body' => $m->body,
            'sender' => $sender ? ($sender->id === $requesterId ? self::person($sender) : self::agent($sender)) : null,
            'client_id' => $m->client_id,
            'meta' => $m->meta,
            // Only the id: the app builds the download path itself and sends its token to its own server only
            'image' => $m->kind === MessageKind::Image && $m->attachment ? [
                'id' => $m->attachment->id,
                'width' => $m->attachment->width,
                'height' => $m->attachment->height,
            ] : null,
            'created_at' => $m->created_at?->toIso8601String(),
        ];
    }

    public static function conversation(ChatConversation $c): array
    {
        return [
            'id' => $c->id,
            'status' => $c->status->value,
            'desk' => ['id' => $c->desk->id, 'code' => $c->desk->code, 'name' => $c->desk->name],
            'requester' => self::person($c->requester, detailed: true),
            'assignee' => $c->assignee ? self::agent($c->assignee) : null,
            'last_message' => $c->lastMessage ? self::message($c->lastMessage, $c->requester_id) : null,
            'last_message_at' => $c->last_message_at?->toIso8601String(),
            'claimed_at' => $c->claimed_at?->toIso8601String(),
            'closed_at' => $c->closed_at?->toIso8601String(),
            'created_at' => $c->created_at?->toIso8601String(),
            // The help answer read before asking, so the agent knows what was already tried
            'help' => $c->help_topic_id ? [
                'topic' => $c->helpTopic ? ['en' => $c->helpTopic->name('en'), 'id' => $c->helpTopic->name('id')] : null,
                'question' => $c->helpArticle ? ['en' => $c->helpArticle->question('en'), 'id' => $c->helpArticle->question('id')] : null,
            ] : null,
        ];
    }

    public static function person(User $u, bool $detailed = false): array
    {
        $out = ['id' => $u->id, 'name' => $u->name, 'avatar_url' => $u->avatarUrl()];
        if ($detailed) {
            $out['division'] = $u->division;
            $out['job_title'] = $u->job_title;
        }

        return $out;
    }

    /** The helpdesk as employees see them. */
    public static function agent(User $u): array
    {
        return ['id' => $u->id, 'name' => app(Helpdesk::class)->name(), 'avatar_url' => null];
    }

    public static function load(ChatConversation $c): ChatConversation
    {
        return $c->loadMissing(['desk', 'requester', 'assignee', 'lastMessage.sender', 'lastMessage.attachment']);
    }
}
