<?php

namespace App\Chat;

use App\Models\ChatConversation;
use App\Models\User;

/**
 * Who may see and do what in a conversation: the person who asked, and the helpdesk. The app only hides buttons;
 * these checks are the real gate.
 */
class ChatAccess
{
    public function __construct(private Helpdesk $helpdesk) {}

    public function isRequester(User $user, ChatConversation $c): bool
    {
        return $c->requester_id === $user->id;
    }

    public function isAgent(User $user, ChatConversation $c): bool
    {
        return ! $this->isRequester($user, $c) && $this->helpdesk->is($user);
    }

    public function canView(User $user, ChatConversation $c): bool
    {
        return $this->isRequester($user, $c) || $this->helpdesk->is($user);
    }

    // Internal notes and the handling history; never for the person who asked
    public function canSeeInternal(User $user, ChatConversation $c): bool
    {
        return $this->isAgent($user, $c);
    }

    public function canReply(User $user, ChatConversation $c): bool
    {
        if ($this->isRequester($user, $c)) {
            return true;
        }

        return $c->status === ConversationStatus::Active && $c->assignee_id === $user->id && $this->isAgent($user, $c);
    }

    public function canNote(User $user, ChatConversation $c): bool
    {
        return $this->isAgent($user, $c);
    }

    public function canClose(User $user, ChatConversation $c): bool
    {
        return $this->isRequester($user, $c) || $this->isAgent($user, $c);
    }
}
