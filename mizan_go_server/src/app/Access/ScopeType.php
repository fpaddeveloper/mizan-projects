<?php

namespace App\Access;

/** Which branches a group covers for one person. */
enum ScopeType: string
{
    case OwnBranch = 'own_branch';
    case Branches = 'branches';
    case Areas = 'areas';
    case OwnArea = 'own_area';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::OwnBranch => 'Own branch',
            self::Branches => 'Chosen branches',
            self::Areas => 'Chosen areas',
            self::OwnArea => 'Own area',
            self::All => 'All branches',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::OwnBranch => 'The branch this person works at; moves with them.',
            self::Branches => 'Pick branches, KCPs and KFs.',
            self::Areas => 'Every branch in the areas picked.',
            self::OwnArea => 'Every branch in the area of their branch; moves with them.',
            self::All => 'Every branch.',
        };
    }
}
