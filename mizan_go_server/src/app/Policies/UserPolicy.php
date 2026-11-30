<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    // Admin biasa tidak bisa mengubah akun super admin; yang mengelola user lewat grup tidak bisa mengubah admin
    public function manage(User $actor, User $target): bool
    {
        return match ($actor->role) {
            Role::SuperAdmin => true,
            Role::Admin, Role::AdminUser => $target->role !== Role::SuperAdmin,
            default => $target->role === Role::User,
        };
    }
}
