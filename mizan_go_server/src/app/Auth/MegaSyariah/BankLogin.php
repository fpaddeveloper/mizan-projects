<?php

namespace App\Auth\MegaSyariah;

use App\Auth\PasswordGrant;
use App\Auth\SignInFailed;
use App\Keycloak\AdminApi;
use App\Keycloak\KeycloakException;
use App\Models\User;
use App\Services\UserDirectory;
use Illuminate\Support\Str;

/**
 * Signs an employee in with the bank's credentials: the auth-service says who they are, their NIP finds them
 * in Mizan's employee data, and they get an ordinary Mizan session (Keycloak tokens for the app), so
 * refreshing, Face ID and everything after works as with any other sign-in.
 *
 * Keycloak has no way to take the bank's word for someone, so Mizan gives the account a fresh random
 * password nobody ever sees and uses it once, right away, to open the session.
 */
class BankLogin
{
    public function __construct(
        private AuthService $bank,
        private UserDirectory $directory,
        private AdminApi $keycloak,
        private PasswordGrant $grant,
    ) {}

    /**
     * @return array<string, mixed> Keycloak's token response (access_token, refresh_token, expires_in, …)
     *
     * @throws SignInFailed
     */
    public function signIn(string $username, ?string $password, ?string $code): array
    {
        $identity = $this->bank->login($username, $password, $code);

        $user = User::employeeWithNip($identity['username']);
        if (! $user) {
            throw new SignInFailed(SignInFailed::NOT_EMPLOYEE, 'Your NIP is not in MIZAN\'s employee data yet. Please contact an admin.', 403);
        }
        if (! $user->is_active) {
            throw new SignInFailed(SignInFailed::DEACTIVATED, 'Your account is deactivated. Please contact an admin.', 403);
        }
        // The board and outsource staff sign in with the password an admin gave them, which the fresh one below
        // would replace
        if ($user->account_type !== null) {
            throw new SignInFailed(SignInFailed::USE_ACCOUNT, 'This account signs in with its MIZAN username and password.', 409);
        }

        try {
            $id = $this->directory->ensureLogin($user);
            $username = $this->keycloak->getUser($id)['username'];
            $secret = Str::password(40);
            $this->keycloak->setPassword($id, $secret);
            // Any password of their own goes
            if ($user->password_set_at !== null) {
                $user->forceFill(['password_set_at' => null])->save();
            }

            return $this->grant->open($username, $secret)
                ?? throw new KeycloakException('Keycloak turned down the password MIZAN just set');
        } catch (KeycloakException $e) {
            report($e);
            throw new SignInFailed(SignInFailed::UNAVAILABLE, 'MIZAN cannot open your session right now. Please try again.', 503);
        }
    }
}
