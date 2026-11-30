<?php

namespace App\Chat;

enum MessageKind: string
{
    case Text = 'text';
    // A photo; the body is its caption (can be empty)
    case Image = 'image';
    // Shown to everyone in the middle of the chat, e.g. "Dialihkan ke Call Center IT"
    case System = 'system';
    // Internal note, only agents can see it
    case Note = 'note';
}
