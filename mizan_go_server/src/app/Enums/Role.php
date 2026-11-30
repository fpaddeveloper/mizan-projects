<?php

namespace App\Enums;

// Nama role harus sama dengan client role "mizan" di Keycloak
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case AdminUser = 'admin_user';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Admin',
            self::AdminUser => 'Admin User',
            self::User => 'User',
        };
    }

    public function canAccessAdmin(): bool
    {
        return $this !== self::User;
    }

    // Kalau user punya beberapa role di Keycloak, ambil yang tertinggi
    public static function highestOf(array $names): self
    {
        foreach ([self::SuperAdmin, self::Admin, self::AdminUser, self::User] as $role) {
            if (in_array($role->value, $names, true)) {
                return $role;
            }
        }

        return self::User;
    }
}
