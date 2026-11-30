<?php

namespace App\Chat;

// What happened to a conversation, kept in chat_events
enum ChatAction: string
{
    case Opened = 'opened';
    case Claimed = 'claimed';
    case TransferRequested = 'transfer_requested';
    case TransferAccepted = 'transfer_accepted';
    case TransferDeclined = 'transfer_declined';
    case TransferExpired = 'transfer_expired';
    case TransferCancelled = 'transfer_cancelled';
    case MovedToDesk = 'moved_to_desk';
    case Released = 'released';
    case Closed = 'closed';
    case Reopened = 'reopened';
    case Reassigned = 'reassigned';
}
