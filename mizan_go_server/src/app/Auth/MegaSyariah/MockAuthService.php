<?php

namespace App\Auth\MegaSyariah;

use App\Auth\SignInFailed;
use App\Models\User;

/**
 * The bank's auth-service played inside Mizan, for local development only (MEGASYARIAH_AUTH_MOCK with
 * APP_ENV=local): the password is the NIP without dots, like the bank's own test users, and the code 123456.
 */
class MockAuthService
{
    public const CODE = '123456';

    /** @return array{username: string, name: string, roles: list<string>} */
    public function login(string $username, ?string $password, ?string $code, string $version): array
    {
        if ($username === '' || ($version !== 'v3' && $password !== $username)) {
            throw new SignInFailed(SignInFailed::WRONG_CREDENTIALS, 'The NIP or password is wrong.');
        }
        if ($version !== 'v1' && $code !== self::CODE) {
            throw new SignInFailed(SignInFailed::WRONG_CODE, 'The code is wrong or has expired.');
        }

        return [
            'username' => $username,
            'name' => User::whereRaw('upper(nip) = ?', [$username])->value('name') ?? 'Pegawai Uji',
            'roles' => [],
        ];
    }
}
