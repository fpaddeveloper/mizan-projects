<?php

namespace Tests\Feature;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Livewire\Users\Form;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** The board of directors and outsource staff, who sign in with a username and password set in Mizan instead of the bank. */
class AccountLoginTest extends TestCase
{
    use RefreshDatabase;

    private const BANK = [
        'url' => 'https://bank.test/auth-service', 'api_key' => 'key', 'client_id' => 'mizan', 'client_secret' => 'secret',
        'version' => 'v1', 'check_role' => false, 'timeout' => 5, 'mock' => false,
    ];

    /** @var array<string, string> Keycloak passwords set, by user id */
    private array $passwords = [];

    private array $created = [];

    /** @var array<string, string> usernames Keycloak knows, by id */
    private array $keycloakUsers = [];

    private bool $loggedOut = false;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        // The bank's form is on, so the app's direct grant is too
        config(['keycloak.login.password' => false, 'megasyariah.auth' => self::BANK]);
        $kc = config('keycloak.internal_url');
        $admin = $kc.'/admin/realms/mizan';
        Http::fake([
            $kc.'/realms/mizan/protocol/openid-connect/token' => function (Request $r) {
                if ($r['grant_type'] !== 'password') {
                    return Http::response(['access_token' => 'svc']);
                }
                $id = array_search($r['username'], $this->keycloakUsers, true);

                return $id !== false && ($this->passwords[$id] ?? null) === $r['password']
                    ? Http::response(['access_token' => 'at', 'refresh_token' => 'rt', 'expires_in' => 300])
                    : Http::response(['error' => 'invalid_grant', 'error_description' => 'Invalid user credentials'], 401);
            },
            $admin.'/clients?clientId=mizan' => Http::response([['id' => 'client-uuid']]),
            $admin.'/clients/client-uuid/roles/*' => fn (Request $r) => Http::response(['id' => 'role-id', 'name' => basename($r->url())]),
            $admin.'/users/*/role-mappings/clients/client-uuid' => fn (Request $r) => Http::response($r->method() === 'GET' ? [] : null, $r->method() === 'GET' ? 200 : 204),
            $admin.'/users/*/reset-password' => function (Request $r) {
                $this->passwords[explode('/', parse_url($r->url(), PHP_URL_PATH))[5]] = $r['value'];

                return Http::response(null, 204);
            },
            $admin.'/users/*/logout' => function () {
                $this->loggedOut = true;

                return Http::response(null, 204);
            },
            $admin.'/users?*' => fn (Request $r) => Http::response(
                in_array($r['username'], $this->keycloakUsers, true) ? [['id' => array_search($r['username'], $this->keycloakUsers, true)]] : []
            ),
            $admin.'/users' => function (Request $r) use ($admin) {
                $this->created[] = $r->data();
                $this->keycloakUsers['kc-new'] = $r['username'];

                return Http::response(null, 201, ['Location' => $admin.'/users/kc-new']);
            },
            $admin.'/users/*' => fn (Request $r) => $r->method() === 'GET'
                ? Http::response(['id' => basename($r->url()), 'username' => $this->keycloakUsers[basename($r->url())] ?? 'x', 'attributes' => []])
                : Http::response(null, 204),
        ]);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::SuperAdmin, 'keycloak_id' => 'kc-admin']);
    }

    public function test_an_admin_gives_a_director_a_username_and_password_and_they_sign_in_with_it(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('name', 'Direktur Utama')
            ->set('role', 'user')
            ->set('account_type', 'bod')
            ->set('login_username', 'Direktur.Utama')
            ->set('password', 'rahasia-123')
            ->set('password_confirmation', 'rahasia-123')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('users.index'));

        $director = User::where('name', 'Direktur Utama')->sole();
        $this->assertSame('kc-new', $director->keycloak_id);
        $this->assertSame('direktur.utama', $director->username);
        $this->assertNotNull($director->password_set_at);
        $this->assertSame(AccountType::Board, $director->account_type);
        $this->assertCount(1, $this->created);
        $this->assertSame('direktur.utama', $this->created[0]['username']);
        $this->assertArrayNotHasKey('email', $this->created[0]);
        $this->assertSame('rahasia-123', $this->passwords['kc-new']);

        // The bank's form now offers it
        $this->getJson('/api/auth/config')->assertJsonPath('login.form.accounts', true);

        $this->postJson('/api/auth/account-login', ['username' => ' DIREKTUR.utama ', 'password' => 'rahasia-123'])
            ->assertOk()
            ->assertJsonPath('access_token', 'at');

        $this->postJson('/api/auth/account-login', ['username' => 'direktur.utama', 'password' => 'salah'])
            ->assertStatus(401)
            ->assertJsonPath('code', 'invalid_grant');
    }

    public function test_only_accounts_with_their_own_password_sign_in_this_way(): void
    {
        $this->keycloakUsers['kc-1'] = '220072179';
        $this->passwords['kc-1'] = 'random-from-the-bank-login';
        User::create(['name' => 'Sigit', 'nip' => '220072179', 'username' => '220072179', 'keycloak_id' => 'kc-1']);

        $this->getJson('/api/auth/config')->assertJsonPath('login.form.accounts', false);
        $this->postJson('/api/auth/account-login', ['username' => '220072179', 'password' => 'random-from-the-bank-login'])
            ->assertStatus(401)
            ->assertJsonPath('code', 'invalid_grant');
    }

    public function test_a_deactivated_account_does_not_sign_in(): void
    {
        $this->keycloakUsers['kc-1'] = 'komisaris';
        $this->passwords['kc-1'] = 'rahasia-123';
        User::create(['name' => 'Komisaris', 'keycloak_id' => 'kc-1', 'is_active' => false])
            ->forceFill(['username' => 'komisaris', 'password_set_at' => now(), 'account_type' => 'bod'])->save();

        $this->postJson('/api/auth/account-login', ['username' => 'komisaris', 'password' => 'rahasia-123'])->assertStatus(401);
    }

    public function test_a_board_member_typing_their_nip_is_sent_to_their_username(): void
    {
        Http::fake([
            'https://bank.test/auth-service/auth/*/login' => Http::response(['code' => '00', 'status' => 'success', 'data' => [
                'client_id' => 'mizan', 'username' => '220072179', 'name' => 'Sigit', 'roles' => [],
                'access_token' => 'bank-token', 'expires_token' => '2026-11-29 10:00:00', 'expires_second' => 1800,
            ]]),
            'https://bank.test/auth-service/auth/v1/logout' => Http::response(['code' => '00']),
        ]);
        $this->keycloakUsers['kc-1'] = 'sigit.direktur';
        $this->passwords['kc-1'] = 'their-own';
        User::create(['name' => 'Sigit', 'nip' => '220072179', 'keycloak_id' => 'kc-1'])
            ->forceFill(['username' => 'sigit.direktur', 'password_set_at' => now(), 'account_type' => 'bod'])->save();

        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => 'ldap'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'use_account');
        $this->assertSame('their-own', $this->passwords['kc-1']);
    }

    public function test_a_username_already_in_keycloak_is_refused_before_anything_is_made(): void
    {
        $this->keycloakUsers['kc-9'] = 'direktur';

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('name', 'Direktur')->set('role', 'user')->set('account_type', 'bod')
            ->set('login_username', 'direktur')
            ->set('password', 'rahasia-123')->set('password_confirmation', 'rahasia-123')
            ->call('save')
            ->assertHasErrors('login_username');

        $this->assertDatabaseMissing('users', ['name' => 'Direktur']);
        $this->assertSame([], $this->created);
    }

    public function test_removing_the_password_signs_them_out_and_stops_it_working(): void
    {
        $this->keycloakUsers['kc-1'] = 'komisaris';
        $this->passwords['kc-1'] = 'rahasia-123';
        $user = User::create(['name' => 'Komisaris', 'keycloak_id' => 'kc-1']);
        $user->forceFill(['username' => 'komisaris', 'password_set_at' => now(), 'account_type' => 'bod'])->save();

        Livewire::actingAs($this->admin())->test(Form::class, ['user' => $user])
            ->call('removePassword')
            ->assertHasNoErrors();

        $this->assertNull($user->fresh()->password_set_at);
        $this->assertNull($user->fresh()->account_type);
        $this->assertNotSame('rahasia-123', $this->passwords['kc-1']);
        $this->assertTrue($this->loggedOut);
        $this->postJson('/api/auth/account-login', ['username' => 'komisaris', 'password' => 'rahasia-123'])->assertStatus(401);
    }

    public function test_editing_an_account_that_signs_in_with_a_username_keeps_it(): void
    {
        $this->keycloakUsers['kc-1'] = 'komisaris';
        $user = User::create(['name' => 'Komisaris', 'username' => 'komisaris', 'keycloak_id' => 'kc-1']);

        Livewire::actingAs($this->admin())->test(Form::class, ['user' => $user])
            ->set('job_title', 'Komisaris Utama')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/users/kc-1')
            && $r['username'] === 'komisaris' && ! array_key_exists('email', $r->data()));
        $this->assertSame('Komisaris Utama', $user->fresh()->job_title);
    }

    private function boardMember(string $username = 'komisaris', string $password = 'rahasia-123'): User
    {
        $this->keycloakUsers['kc-1'] = $username;
        $this->passwords['kc-1'] = $password;
        $user = User::create(['name' => 'Komisaris', 'nip' => '990000001', 'keycloak_id' => 'kc-1']);
        $user->forceFill(['username' => $username, 'password_set_at' => now(), 'account_type' => 'bod'])->save();

        return $user;
    }

    public function test_the_app_form_lets_a_board_member_in_without_asking_the_bank(): void
    {
        $this->boardMember();

        $this->postJson('/api/auth/bank-login', ['username' => 'Komisaris', 'password' => 'rahasia-123'])
            ->assertOk()
            ->assertJsonPath('access_token', 'at');
        $this->postJson('/api/auth/bank-login', ['username' => 'komisaris', 'password' => 'salah'])
            ->assertStatus(401)
            ->assertJsonPath('code', 'invalid_grant');

        Http::assertNotSent(fn (Request $r) => str_starts_with($r->url(), self::BANK['url']));
    }

    public function test_a_board_member_needs_a_password_also_where_the_bank_asks_only_the_code(): void
    {
        config(['megasyariah.auth.version' => 'v3']);
        $this->boardMember();

        $this->getJson('/api/auth/config')->assertJsonPath('login.form.password', false)->assertJsonPath('login.form.accounts', true);
        $this->postJson('/api/auth/bank-login', ['username' => 'komisaris', 'code' => '123456'])->assertJsonValidationErrors('password');
        $this->postJson('/api/auth/bank-login', ['username' => 'komisaris', 'password' => 'rahasia-123'])->assertOk();
    }

    public function test_someone_off_the_board_goes_through_the_bank_even_with_a_password_in_mizan(): void
    {
        Http::fake([
            'https://bank.test/auth-service/auth/*/login' => Http::response(['code' => '01', 'status' => 'failed', 'message' => 'Invalid credentials'], 401),
        ]);
        $this->keycloakUsers['kc-1'] = 'mantan.direktur';
        $this->passwords['kc-1'] = 'rahasia-123';
        User::create(['name' => 'Mantan', 'keycloak_id' => 'kc-1'])
            ->forceFill(['username' => 'mantan.direktur', 'password_set_at' => now(), 'account_type' => null])->save();

        $this->postJson('/api/auth/account-login', ['username' => 'mantan.direktur', 'password' => 'rahasia-123'])->assertStatus(401);
        $this->postJson('/api/auth/bank-login', ['username' => 'mantan.direktur', 'password' => 'rahasia-123'])->assertStatus(401);

        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), self::BANK['url'].'/auth/'));
        Http::assertNotSent(fn (Request $r) => ($r->data()['grant_type'] ?? null) === 'password');
    }

    public function test_unticking_the_board_takes_the_password_away(): void
    {
        $user = $this->boardMember();

        Livewire::actingAs($this->admin())->test(Form::class, ['user' => $user])
            ->assertSet('account_type', 'bod')
            ->set('account_type', '')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertNull($user->account_type);
        $this->assertNull($user->password_set_at);
        $this->assertNotSame('rahasia-123', $this->passwords['kc-1']);
        $this->assertTrue($this->loggedOut);
    }

    public function test_a_new_board_member_needs_a_password(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('name', 'Direktur')->set('role', 'user')->set('account_type', 'bod')
            ->set('login_username', 'direktur')
            ->call('save')
            ->assertHasErrors('password');
    }

    public function test_a_board_username_cannot_be_someone_elses_nip(): void
    {
        User::create(['name' => 'Siti', 'nip' => '220072179', 'nip_formatted' => '22.0072.1.79']);
        $admin = $this->admin();
        $form = fn () => Livewire::actingAs($admin)->test(Form::class)
            ->set('name', 'Direktur')->set('role', 'user')->set('account_type', 'bod')
            ->set('password', 'rahasia-123')->set('password_confirmation', 'rahasia-123');

        foreach (['220072179', '22.0072.1.79', '229999999'] as $username) {
            $form()->set('login_username', $username)->call('save')->assertHasErrors('login_username');
        }
        $this->assertSame([], $this->created);

        // Their own NIP is fine: the bank's sign-in for it is theirs anyway
        $form()->set('nip', '330000001')->set('login_username', '330000001')->call('save')->assertHasNoErrors();
        $this->assertSame('330000001', User::where('name', 'Direktur')->value('username'));
    }

    public function test_an_admin_gives_outsource_staff_a_username_and_password_and_they_sign_in_from_the_app_form(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('name', 'Budi Outsource')
            ->set('role', 'user')
            ->set('account_type', 'outsource')
            ->set('login_username', 'budi.santoso')
            ->set('password', 'rahasia-123')
            ->set('password_confirmation', 'rahasia-123')
            ->call('save')
            ->assertHasNoErrors();

        $staff = User::where('name', 'Budi Outsource')->sole();
        $this->assertSame(AccountType::Outsource, $staff->account_type);
        $this->assertSame('budi.santoso', $staff->username);
        $this->assertSame('rahasia-123', $this->passwords['kc-new']);

        $this->getJson('/api/auth/config')->assertJsonPath('login.form.accounts', true);
        $this->postJson('/api/auth/bank-login', ['username' => 'Budi.Santoso', 'password' => 'rahasia-123'])
            ->assertOk()
            ->assertJsonPath('access_token', 'at');
        $this->postJson('/api/auth/account-login', ['username' => 'budi.santoso', 'password' => 'rahasia-123'])->assertOk();

        Http::assertNotSent(fn (Request $r) => str_starts_with($r->url(), self::BANK['url']));
    }

    public function test_outsource_staff_known_to_the_bank_are_sent_to_their_username(): void
    {
        Http::fake([
            'https://bank.test/auth-service/auth/*/login' => Http::response(['code' => '00', 'status' => 'success', 'data' => [
                'client_id' => 'mizan', 'username' => '880000001', 'name' => 'Budi', 'roles' => [],
                'access_token' => 'bank-token', 'expires_token' => '2026-11-29 10:00:00', 'expires_second' => 1800,
            ]]),
            'https://bank.test/auth-service/auth/v1/logout' => Http::response(['code' => '00']),
        ]);
        $this->keycloakUsers['kc-1'] = 'budi.santoso';
        $this->passwords['kc-1'] = 'their-own';
        User::create(['name' => 'Budi', 'nip' => '880000001', 'keycloak_id' => 'kc-1'])
            ->forceFill(['username' => 'budi.santoso', 'password_set_at' => now(), 'account_type' => 'outsource'])->save();

        $this->postJson('/api/auth/bank-login', ['username' => '880000001', 'password' => 'ldap'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'use_account');
        $this->assertSame('their-own', $this->passwords['kc-1']);
    }

    public function test_switching_between_board_and_outsource_keeps_the_password(): void
    {
        $user = $this->boardMember();

        Livewire::actingAs($this->admin())->test(Form::class, ['user' => $user])
            ->set('account_type', 'outsource')
            ->call('save')
            ->assertHasNoErrors();

        $user->refresh();
        $this->assertSame(AccountType::Outsource, $user->account_type);
        $this->assertNotNull($user->password_set_at);
        $this->assertSame('rahasia-123', $this->passwords['kc-1']);
        $this->assertFalse($this->loggedOut);
    }

    public function test_an_unknown_account_type_is_refused(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('name', 'Siapa')->set('role', 'user')->set('account_type', 'vendor')
            ->call('save')
            ->assertHasErrors('account_type');
    }
}
