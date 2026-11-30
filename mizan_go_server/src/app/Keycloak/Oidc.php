<?php

namespace App\Keycloak;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Login OIDC ke Keycloak dan verifikasi token (ID token & access token).
 */
class Oidc
{
    private const JWKS_CACHE_KEY = 'keycloak.jwks';

    public function issuer(): string
    {
        return config('keycloak.public_url').'/realms/'.config('keycloak.realm');
    }

    private function internalRealmUrl(): string
    {
        return config('keycloak.internal_url').'/realms/'.config('keycloak.realm');
    }

    /** URL halaman login Keycloak (dibuka di browser). */
    public function authorizationUrl(string $redirectUri, string $state, string $nonce, string $codeVerifier, ?string $idpHint = null): string
    {
        $params = [
            'client_id' => config('keycloak.admin_client_id'),
            'response_type' => 'code',
            'scope' => 'openid',
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::codeChallenge($codeVerifier),
            'code_challenge_method' => 'S256',
        ];

        if ($idpHint) {
            // Langsung diarahkan ke IdP (Mega Syariah / Google) tanpa halaman Keycloak
            $params['kc_idp_hint'] = $idpHint;
        }

        return $this->issuer().'/protocol/openid-connect/auth?'.http_build_query($params);
    }

    /** Tukar authorization code dengan token. */
    public function exchangeCode(string $code, string $redirectUri, string $codeVerifier): array
    {
        $response = Http::asForm()->timeout(10)->post($this->internalRealmUrl().'/protocol/openid-connect/token', [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'code_verifier' => $codeVerifier,
            'client_id' => config('keycloak.admin_client_id'),
            'client_secret' => config('keycloak.admin_client_secret'),
        ]);

        if ($response->failed()) {
            throw new KeycloakException('Failed to exchange authorization code: '.$response->body());
        }

        return $response->json();
    }

    public function logoutUrl(?string $idToken, string $postLogoutRedirectUri): string
    {
        return $this->issuer().'/protocol/openid-connect/logout?'.http_build_query(array_filter([
            'client_id' => config('keycloak.admin_client_id'),
            'id_token_hint' => $idToken,
            'post_logout_redirect_uri' => $postLogoutRedirectUri,
        ]));
    }

    /** Verifikasi ID token hasil login web. */
    public function verifyIdToken(string $jwt, string $nonce): array
    {
        $claims = $this->decode($jwt);

        $this->assertAudience($claims, config('keycloak.admin_client_id'));

        if (($claims['typ'] ?? null) !== 'ID') {
            throw new KeycloakException('Token is not an ID token.');
        }
        if (! hash_equals($nonce, (string) ($claims['nonce'] ?? ''))) {
            throw new KeycloakException('Nonce mismatch.');
        }

        return $claims;
    }

    /** Verifikasi access token dari aplikasi mobile. */
    public function verifyAccessToken(string $jwt): array
    {
        $claims = $this->decode($jwt);

        $this->assertAudience($claims, config('keycloak.app_client_id'));

        if (($claims['typ'] ?? null) !== 'Bearer') {
            throw new KeycloakException('Token is not an access token.');
        }
        if (! in_array($claims['azp'] ?? null, config('keycloak.api_allowed_clients'), true)) {
            throw new KeycloakException('Client is not allowed to use the API.');
        }

        return $claims;
    }

    /** Cek tanda tangan, masa berlaku, dan issuer. */
    private function decode(string $jwt): array
    {
        JWT::$leeway = 30;

        try {
            $claims = (array) JWT::decode($jwt, $this->keys());
        } catch (Throwable $e) {
            // Kunci Keycloak mungkin baru diganti: ambil ulang JWKS sekali
            if (! str_contains($e->getMessage(), '"kid"')) {
                throw new KeycloakException('Invalid token: '.$e->getMessage(), previous: $e);
            }
            Cache::forget(self::JWKS_CACHE_KEY);
            try {
                $claims = (array) JWT::decode($jwt, $this->keys());
            } catch (Throwable $e) {
                throw new KeycloakException('Invalid token: '.$e->getMessage(), previous: $e);
            }
        }

        $claims = json_decode(json_encode($claims), true);

        if (($claims['iss'] ?? null) !== $this->issuer()) {
            throw new KeycloakException('Token issuer mismatch.');
        }

        return $claims;
    }

    private function assertAudience(array $claims, string $expected): void
    {
        $aud = (array) ($claims['aud'] ?? []);

        if (! in_array($expected, $aud, true)) {
            throw new KeycloakException('Token audience mismatch.');
        }
    }

    private function keys(): array
    {
        $jwks = Cache::remember(self::JWKS_CACHE_KEY, now()->addHour(), function () {
            $response = Http::timeout(10)->get($this->internalRealmUrl().'/protocol/openid-connect/certs');

            if ($response->failed()) {
                throw new KeycloakException('Failed to fetch JWKS from Keycloak.');
            }

            // Hanya kunci untuk tanda tangan (bukan enkripsi)
            $keys = array_values(array_filter($response->json('keys', []), fn ($k) => ($k['use'] ?? 'sig') === 'sig'));

            return ['keys' => $keys];
        });

        return JWK::parseKeySet($jwks, 'RS256');
    }

    public static function randomString(int $bytes = 32): string
    {
        return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
    }

    private static function codeChallenge(string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }
}
