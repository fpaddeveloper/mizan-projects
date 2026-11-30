<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Keycloak\AdminApi;
use App\Models\User;
use App\Services\UserDirectory;
use Illuminate\Console\Command;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'mizan:bootstrap {--email= : Super admin email (defaults to SUPER_ADMIN_EMAIL)} {--name= : Full name}';

    protected $description = 'Create the first super admin in Keycloak and the database';

    public function handle(UserDirectory $directory, AdminApi $keycloak): int
    {
        $email = mb_strtolower((string) ($this->option('email') ?: config('keycloak.super_admin.email')));
        $name = $this->option('name') ?: config('keycloak.super_admin.name');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Set SUPER_ADMIN_EMAIL in .env or pass --email=');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->info("Super admin $email already exists.");

            return self::SUCCESS;
        }

        // User sudah ada di Keycloak (misalnya setelah database Laravel di-reset): sambungkan saja
        if ($existing = $keycloak->findUserByEmail($email)) {
            $keycloak->setAppRole($existing['id'], Role::SuperAdmin->value);
            User::create([
                'keycloak_id' => $existing['id'], 'name' => $name, 'email' => $email,
                'role' => Role::SuperAdmin, 'is_active' => true,
            ]);
        } else {
            $directory->create([
                'name' => $name, 'email' => $email, 'nip' => null, 'job_title' => null,
                'role' => Role::SuperAdmin->value, 'branch_id' => null,
            ]);
        }

        $this->info("Super admin $email created. Sign in through SSO with this email.");

        return self::SUCCESS;
    }
}
