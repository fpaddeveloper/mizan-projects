<?php

namespace App\Help;

enum HelpEvent: string
{
    case Viewed = 'viewed';
    case Helpful = 'helpful';
    case NotHelpful = 'not_helpful';
    case Escalated = 'escalated';
}
