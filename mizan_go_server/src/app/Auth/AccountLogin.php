<?php

namespace App\Auth;

use App\Keycloak\KeycloakException;
use App\Models\User;

/**
 * Sign-in with a username and password an admin gave someone the bank's auth-service doesn't know in Mizan: the
 * board of directors and outsource staff (an account type). Nobody else signs in this way: a username Mizan has
 * for anyone else still goes through the bank. Keycloak checks the password, so its brute-force lock applies
 * too. The username is the account's Keycloak username, or its email.
 */
class AccountLogin
{
    public function __construct(private PasswordGrant $grant) {}

    /**
     * @return array<string, mixed> Keycloak's token response
     *
     * @throws SignInFailed
     */
    public function signIn(string $username, string $password): array
    {
        $user = self::find($username);
        $tokens = null;
        try {
            if ($user) {
                $tokens = $this->grant->open($user->username ?? $user->email, $password);
            }
        } catch (KeycloakException $e) {
            report($e);
            throw new SignInFailed(SignInFailed::UNAVAILABLE, 'MIZAN cannot open your session right now. Please try again.', 503);
        }
        if ($tokens === null) {
            throw new SignInFailed(SignInFailed::WRONG_PASSWORD, 'Wrong username or password.');
        }

        return $tokens;
    }

    /** The account with its own password that this username or email belongs to. */
    public static function find(string $username): ?User
    {
        $username = mb_strtolower(trim($username));
        if ($username === '') {
            return null;
        }

        return User::whereNotNull('account_type')
            ->whereNotNull('password_set_at')
            ->whereNotNull('keycloak_id')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereRaw('lower(username) = ?', [$username])->orWhereRaw('lower(email) = ?', [$username]))
            ->first();
    }

    /** Whether anyone signs in this way, so the app's form asks for a password with the bank's fields. */
    public static function any(): bool
    {
        return User::whereNotNull('account_type')->whereNotNull('password_set_at')->whereNotNull('keycloak_id')->where('is_active', true)->exists();
    }
}
