<?php

namespace App\Auth;

use App\Keycloak\KeycloakException;
use Illuminate\Support\Facades\Http;

/** Opens a Mizan session for the app with a Keycloak username and password (direct grant of mizan-mobile). */
class PasswordGrant
{
    /**
     * @return array<string, mixed>|null Keycloak's token response, or null when the password is wrong
     *
     * @throws KeycloakException when Keycloak can't be reached or turns the client down
     */
    public function open(string $username, string $password): ?array
    {
        $response = Http::asForm()->timeout(10)->post(
            config('keycloak.internal_url').'/realms/'.config('keycloak.realm').'/protocol/openid-connect/token',
            [
                'grant_type' => 'password',
                'client_id' => 'mizan-mobile',
                'username' => $username,
                'password' => $password,
                'scope' => 'openid offline_access',
            ],
        );
        // Wrong password, or an account Keycloak has disabled or locked after too many tries
        if ($response->clientError() && $response->json('error') === 'invalid_grant') {
            return null;
        }
        if ($response->failed()) {
            throw new KeycloakException('Keycloak did not open the session: '.$response->body(), $response->status());
        }

        return $response->json();
    }
}
