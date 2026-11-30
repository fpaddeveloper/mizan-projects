<?php

namespace App\Enums;

/**
 * People the bank's auth-service doesn't know, who sign in with a username and password an admin gave them in
 * Mizan instead. Everyone else has none and signs in through the bank.
 */
enum AccountType: string
{
    case Board = 'bod';
    case Outsource = 'outsource';

    public function label(): string
    {
        return match ($this) {
            self::Board => 'Board of directors',
            self::Outsource => 'Outsource',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Board => 'Directors and commissioners.',
            self::Outsource => 'Staff from a vendor, not in the bank\'s directory.',
        };
    }
}
