<?php

namespace App\Enums;

/** Where a self sign-up (Google, not registered by an admin) is. A normal account has none. */
enum SignupStatus: string
{
    // Signed in for the first time: the profile must be filled in
    case Profile = 'profile';
    // Profile sent: locked until an admin approves
    case Waiting = 'waiting';
    // Turned down by an admin; the profile can be fixed and sent again
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Profile => 'Filling in profile',
            self::Waiting => 'Waiting for approval',
            self::Rejected => 'Sign-up rejected',
        };
    }

    /** What the app shows when it is locked. */
    public function message(): string
    {
        return match ($this) {
            self::Profile => 'Complete your profile to request access.',
            self::Waiting => 'Your account is waiting for an admin to approve it.',
            self::Rejected => 'Your sign-up was not approved.',
        };
    }
}
