<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\Religion;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private $key;

    /** @var list<Request> what Mizan wrote to Keycloak's admin API */
    private array $keycloakWrites = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Kunci RSA palsu sebagai pengganti kunci Keycloak
        $this->key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $d = openssl_pkey_get_details($this->key)['rsa'];
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');

        Http::fake([
            config('keycloak.internal_url').'/realms/mizan/protocol/openid-connect/certs' => Http::response(['keys' => [
                ['kid' => 'test-kid', 'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'n' => $b64($d['n']), 'e' => $b64($d['e'])],
            ]]),
        ]);
    }

    private function token(array $overrides = []): string
    {
        return JWT::encode(array_merge([
            'iss' => config('keycloak.public_url').'/realms/mizan',
            'aud' => ['mizan', 'account'],
            'azp' => 'mizan-mobile',
            'typ' => 'Bearer',
            'sub' => '11111111-1111-1111-1111-111111111111',
            'exp' => time() + 300,
            'iat' => time(),
            'email' => 'budi@test.id',
            'given_name' => 'Budi',
            'nip' => '991',
            'job_title' => 'Teller',
            'marketing_name' => 'SC001',
            'branch' => 'JKT01',
            'mizan_roles' => ['user'],
        ], $overrides), $this->key, 'RS256', 'test-kid');
    }

    private function registeredUser(array $attrs = []): User
    {
        return User::create(array_merge([
            'name' => 'Budi', 'email' => 'budi@test.id', 'role' => Role::User,
            'keycloak_id' => '11111111-1111-1111-1111-111111111111',
        ], $attrs));
    }

    public function test_me_mengembalikan_profil_dan_menyinkronkan_data(): void
    {
        $branch = Branch::create(['code' => 'JKT01', 'name' => 'Jakarta']);
        $this->registeredUser();

        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token()])
            ->assertOk()
            ->assertJsonPath('data.nip', '991')
            ->assertJsonPath('data.job_title', 'Teller')
            ->assertJsonPath('data.marketing_name', 'SC001')
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.branch.code', 'JKT01');

        $this->assertNotNull(User::first()->last_login_at);
        $this->assertSame($branch->id, User::first()->branch_id);
    }

    public function test_agama_dari_keycloak_disalin_saat_login(): void
    {
        $islam = Religion::where('name', 'Islam')->value('id');
        $katolik = Religion::where('name', 'Katolik')->value('id');

        $this->registeredUser();
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token(['religion' => 'islam'])])
            ->assertJsonPath('data.religion.name', 'Islam');
        $this->assertSame($islam, User::first()->religion_id);

        // No religion or an unknown one in Keycloak keeps what Mizan has
        foreach ([[], ['religion' => 'Lainnya']] as $claims) {
            User::first()->update(['religion_id' => $katolik, 'last_login_at' => null]);
            $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token($claims)])->assertOk();
            $this->assertSame($katolik, User::first()->religion_id);
        }
    }

    public function test_token_ditolak_kalau_tidak_valid(): void
    {
        $this->registeredUser();

        $cases = [
            'tanpa token' => null,
            'kedaluwarsa' => $this->token(['exp' => time() - 3600]),
            'issuer lain' => $this->token(['iss' => 'http://evil.test/realms/mizan']),
            'audience lain' => $this->token(['aud' => 'account']),
            'client lain' => $this->token(['azp' => 'client-lain']),
            'id token' => $this->token(['typ' => 'ID']),
            'tanda tangan rusak' => $this->token().'x',
        ];

        foreach ($cases as $name => $token) {
            $headers = $token ? ['Authorization' => "Bearer $token"] : [];
            $this->getJson('/api/me', $headers)->assertUnauthorized();
        }
    }

    public function test_user_nonaktif_atau_tanpa_email_ditolak(): void
    {
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token(['email' => null])])->assertUnauthorized();

        $this->registeredUser(['is_active' => false]);
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token()])->assertUnauthorized();
    }

    public function test_belum_terdaftar_mendapat_akun_terkunci(): void
    {
        // Keycloak made this user for a Google sign-in: Mizan opens a locked account to fill in
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token(['given_name' => 'Sari', 'family_name' => 'Dewi', 'email' => 'Sari@Gmail.com'])])
            ->assertOk()
            ->assertJsonPath('data.signup_status', 'profile')
            ->assertJsonPath('data.name', 'Sari Dewi')
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.nip', null);
        $this->assertSame('sari@gmail.com', User::first()->email);

        $this->getJson('/api/dashboards', ['Authorization' => 'Bearer '.$this->token()])
            ->assertForbidden()
            ->assertJsonPath('code', 'signup_required')
            ->assertJsonPath('signup_status', 'profile');
    }

    private function fakeKeycloakAdmin(): void
    {
        $admin = config('keycloak.internal_url').'/admin/realms/mizan';
        $writes = &$this->keycloakWrites;
        Http::fake([
            config('keycloak.internal_url').'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc']),
            $admin.'/clients?clientId=mizan' => Http::response([['id' => 'client-uuid']]),
            $admin.'/clients/client-uuid/roles/*' => Http::response(['id' => 'role-id', 'name' => 'admin']),
            $admin.'/users/*/role-mappings/clients/client-uuid' => function ($r) use (&$writes) {
                if ($r->method() !== 'GET') {
                    $writes[] = $r;
                }

                return Http::response($r->method() === 'GET' ? [] : null, $r->method() === 'GET' ? 200 : 204);
            },
            $admin.'/users/*' => function ($r) use (&$writes) {
                if ($r->method() === 'GET') {
                    return Http::response(['username' => '220072179', 'enabled' => true, 'attributes' => []]);
                }
                $writes[] = $r;

                return Http::response(null, 204);
            },
        ]);
    }

    private function bankToken(string $nip, array $overrides = []): string
    {
        // A user the bank's portal just made in Keycloak: named after the NIP, nothing else on it yet
        return $this->token([
            'sub' => '22222222-2222-2222-2222-222222222222', 'preferred_username' => $nip, 'identity_provider' => 'megasyariah',
            'email' => null, 'given_name' => null, 'nip' => null, 'job_title' => null, 'marketing_name' => null, 'mizan_roles' => [],
            ...$overrides,
        ]);
    }

    public function test_the_bank_portal_finds_the_employee_by_nip(): void
    {
        $this->fakeKeycloakAdmin();
        $employee = User::create(['name' => 'Siti Aminah', 'nip' => '220072179', 'job_title' => 'Relationship Manager', 'role' => Role::Admin]);

        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->bankToken('220072179')])
            ->assertOk()
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath('data.nip', '220072179')
            ->assertJsonPath('data.job_title', 'Relationship Manager')
            ->assertJsonPath('data.role', 'admin');

        $employee->refresh();
        $this->assertSame('22222222-2222-2222-2222-222222222222', $employee->keycloak_id);
        $this->assertSame('220072179', $employee->username);
        $this->assertSame(1, User::count());
        // Keycloak gets Mizan's data, so the next token carries it
        $put = collect($this->keycloakWrites)->first(fn ($r) => $r->method() === 'PUT');
        $this->assertSame(['220072179'], json_decode($put->body(), true)['attributes']['nip']);
        $this->assertSame('Siti Aminah', $put['firstName']);
        $this->assertTrue(collect($this->keycloakWrites)->contains(fn ($r) => str_contains($r->url(), 'role-mappings') && $r->method() === 'POST'));
    }

    public function test_the_bank_portal_turns_away_people_not_in_the_employee_data(): void
    {
        $this->fakeKeycloakAdmin();
        User::create(['name' => 'Siti', 'nip' => '220072179']);

        foreach (['229999999', '220072179x'] as $nip) {
            $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->bankToken($nip, ['email' => 'someone@megasyariah.co.id'])])
                ->assertUnauthorized();
        }
        $this->assertSame(1, User::count());
    }

    public function test_a_nip_linked_to_another_login_or_deactivated_is_turned_away(): void
    {
        $this->fakeKeycloakAdmin();
        $linked = User::create(['name' => 'Siti', 'nip' => '220072179', 'keycloak_id' => 'kc-other']);
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->bankToken('220072179')])->assertUnauthorized();
        $this->assertSame('kc-other', $linked->fresh()->keycloak_id);

        User::create(['name' => 'Andi', 'nip' => '220001190', 'is_active' => false]);
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->bankToken('220001190')])->assertUnauthorized();
        $this->assertNull(User::where('nip', '220001190')->value('keycloak_id'));
    }

    public function test_the_nip_claim_never_links_an_employee(): void
    {
        // Someone signing up with Google types a NIP that Keycloak keeps as their `nip` attribute
        $employee = User::create(['name' => 'Budi', 'nip' => '991']);

        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$this->token(['preferred_username' => 'budi@test.id'])])
            ->assertOk()
            ->assertJsonPath('data.signup_status', 'profile');

        $this->assertNull($employee->fresh()->keycloak_id);
        $this->assertSame(2, User::count());
    }

    public function test_auth_config_publik(): void
    {
        $this->getJson('/api/auth/config')
            ->assertOk()
            ->assertJsonPath('issuer', config('keycloak.public_url').'/realms/mizan')
            ->assertJsonPath('client_id', 'mizan-mobile');
    }

    public function test_the_ways_to_log_in_follow_the_deploy_settings(): void
    {
        $bank = ['alias' => 'megasyariah', 'name' => 'Mega Syariah'];
        config(['keycloak.identity_providers' => [$bank], 'keycloak.login' => ['password' => true, 'portal' => true]]);
        $this->getJson('/api/auth/config')
            ->assertJsonPath('login.password', true)
            ->assertJsonPath('login.portal', $bank);

        config(['keycloak.login' => ['password' => false, 'portal' => true]]);
        $this->getJson('/api/auth/config')
            ->assertJsonPath('login.password', false)
            ->assertJsonPath('login.portal', $bank);

        // Portal switched on but the bank's SSO not set up: no button to a page that isn't there
        config(['keycloak.identity_providers' => [], 'keycloak.login' => ['password' => true, 'portal' => true]]);
        $this->getJson('/api/auth/config')
            ->assertJsonPath('login.password', true)
            ->assertJsonPath('login.portal', null);
    }
}
