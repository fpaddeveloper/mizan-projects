<?php

namespace App\Chat;

enum ConversationStatus: string
{
    case Waiting = 'waiting';
    case Active = 'active';
    case Closed = 'closed';
}
