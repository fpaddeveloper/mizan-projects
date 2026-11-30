<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Keycloak\AdminApi;
use App\Keycloak\KeycloakException;
use App\Models\User;
use App\Services\UserDirectory;
use Illuminate\Database\Seeder;

/**
 * The people who run Mizan as super admins. Needs EmployeeSeeder first, so Hasrul is found by his NIP, and
 * Keycloak running for the logins. Safe to run again.
 */
class AdminAccountSeeder extends Seeder
{
    private const HASRUL_NIP = '219746194';

    private const HASRUL_EMAIL = 'hasrul@megasyariah.co.id';

    private const PEGAWAI1_EMAIL = 'pegawai1@mizan.account';

    /** The standard password of pegawai1; change it in the admin after the first sign-in. */
    public const PEGAWAI1_PASSWORD = 'Pegawai1#2026';

    public function __construct(private UserDirectory $directory, private AdminApi $keycloak) {}

    public function run(): void
    {
        $this->hasrul();
        $this->pegawai1();
    }

    /** Signs in through the bank or the portal; the email lets the portal find him too. */
    private function hasrul(): void
    {
        $user = User::employeeWithNip(self::HASRUL_NIP) ?? User::where('email', self::HASRUL_EMAIL)->first()
            ?? new User(['name' => 'Hasrul Abdurahman', 'nip' => self::HASRUL_NIP]);
        if (User::where('email', self::HASRUL_EMAIL)->whereKeyNot($user->id ?? 0)->exists()) {
            $this->command?->warn('Another account has '.self::HASRUL_EMAIL.'; Hasrul was left as he is.');

            return;
        }
        $user->fill(['email' => self::HASRUL_EMAIL, 'role' => Role::SuperAdmin, 'is_active' => true])->save();

        // The role in the token wins at every sign-in, so Keycloak has to know it too
        if ($user->keycloak_id) {
            $this->inKeycloak(function () use ($user) {
                $this->keycloak->updateUser($user->keycloak_id, ['email' => self::HASRUL_EMAIL, 'emailVerified' => true]);
                $this->keycloak->setAppRole($user->keycloak_id, Role::SuperAdmin->value);
            });
        }
        $this->command?->info('Hasrul Abdurahman is a super admin with '.self::HASRUL_EMAIL.'.');
    }

    /** Signs in with the email and a password, on the Keycloak sign-in page of the admin console. */
    private function pegawai1(): void
    {
        $password = self::PEGAWAI1_PASSWORD;
        $user = User::firstOrCreate(['email' => self::PEGAWAI1_EMAIL], ['name' => 'Pegawai 1', 'role' => Role::SuperAdmin, 'is_active' => true]);
        $user->fill(['role' => Role::SuperAdmin, 'is_active' => true])->save();

        $this->inKeycloak(function () use ($user, $password) {
            // Keycloak kept the user while Mizan's database was reset
            if (! $user->keycloak_id && ($existing = $this->keycloak->findUserByUsername(self::PEGAWAI1_EMAIL))) {
                $user->forceFill(['keycloak_id' => $existing['id']])->save();
            }
            $this->directory->setPassword($user, null, $password);
            $this->keycloak->setAppRole($user->keycloak_id, Role::SuperAdmin->value);
        });
        $this->command?->info(self::PEGAWAI1_EMAIL.' is a super admin with its password.');
    }

    private function inKeycloak(callable $change): void
    {
        try {
            $change();
        } catch (KeycloakException $e) {
            report($e);
            $this->command?->warn('Keycloak could not be reached; run the seeder again once it is up.');
        }
    }
}
