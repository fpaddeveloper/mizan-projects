<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Signing in to the admin console through Keycloak. */
class AdminSignInTest extends TestCase
{
    use RefreshDatabase;

    private $key;

    protected function setUp(): void
    {
        parent::setUp();
        config(['keycloak.identity_providers' => [
            ['alias' => 'megasyariah', 'name' => 'Mega Syariah'],
            ['alias' => 'google', 'name' => 'Google'],
        ]]);

        $this->key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $d = openssl_pkey_get_details($this->key)['rsa'];
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        Http::fake([
            config('keycloak.internal_url').'/realms/mizan/protocol/openid-connect/certs' => Http::response(['keys' => [
                ['kid' => 'test-kid', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'n' => $b64($d['n']), 'e' => $b64($d['e'])],
            ]]),
        ]);
    }

    /** Keycloak answers the callback with an ID token for someone who came through [idp]. */
    private function returnFromKeycloak(?string $idp, string $email): TestResponse
    {
        $idToken = JWT::encode(array_filter([
            'iss' => config('keycloak.public_url').'/realms/mizan',
            'aud' => config('keycloak.admin_client_id'),
            'azp' => config('keycloak.admin_client_id'),
            'typ' => 'ID',
            'sub' => 'kc-'.md5($email),
            'nonce' => 'n',
            'exp' => time() + 300,
            'iat' => time(),
            'email' => $email,
            'given_name' => 'Someone',
            'mizan_roles' => ['admin'],
            'identity_provider' => $idp,
        ]), $this->key, 'RS256', 'test-kid');
        Http::fake([config('keycloak.internal_url').'/realms/mizan/protocol/openid-connect/token' => Http::response(['id_token' => $idToken])]);

        return $this->withSession(['oidc' => ['state' => 's', 'nonce' => 'n', 'verifier' => 'v']])
            ->get('/auth/callback?state=s&code=c');
    }

    public function test_the_admin_console_offers_no_google_sign_in(): void
    {
        $this->get('/login')->assertOk()->assertSee('Continue with Mega Syariah')->assertDontSee('Continue with Google');

        $this->get('/auth/redirect?idp=google')->assertRedirect();
        $this->assertStringNotContainsString('kc_idp_hint', $this->get('/auth/redirect?idp=google')->headers->get('Location'));
        $this->assertStringContainsString('kc_idp_hint=megasyariah', $this->get('/auth/redirect?idp=megasyariah')->headers->get('Location'));
    }

    public function test_a_google_session_is_turned_away_without_opening_a_sign_up(): void
    {
        $this->returnFromKeycloak('google', 'someone@gmail.com')->assertRedirect();

        $this->assertGuest();
        $this->assertSame(0, User::count());
        $this->assertSame('Google sign-in is not available for the admin console.', session('error'));
    }

    public function test_an_admin_from_another_way_in_still_signs_in(): void
    {
        User::create(['name' => 'Admin', 'email' => 'admin@megasyariah.co.id', 'role' => Role::Admin]);

        $this->returnFromKeycloak('megasyariah', 'admin@megasyariah.co.id')->assertRedirect();

        $this->assertAuthenticated();
    }
}
