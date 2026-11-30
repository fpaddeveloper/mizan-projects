<?php

namespace Tests\Feature;

use App\Employees\EmployeeFile;
use App\Employees\EmployeeSync;
use App\Imports\XlsxWriter;
use App\Models\Branch;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BankLoginTest extends TestCase
{
    use RefreshDatabase;

    private const BANK = 'https://bank.test/auth-service';

    /** @var list<Request> what went to the bank */
    private array $bankCalls = [];

    /** @var array<string, string> Keycloak passwords set, by user id */
    private array $passwords = [];

    private array $created = [];

    /** @var array{0: int, 1: array} what the bank answers now */
    private array $answer = [200, []];

    private bool $faked = false;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['megasyariah.auth' => [
            'url' => self::BANK, 'api_key' => 'key', 'client_id' => 'mizan', 'client_secret' => 'secret',
            'version' => 'v1', 'check_role' => false, 'timeout' => 5, 'mock' => false,
        ]]);
    }

    /** The bank answers with [status, body] for every login. */
    private function fake(int $status, array $body, bool $keycloakHasUser = false): void
    {
        $this->answer = [$status, $body];
        // Fakes registered later don't replace earlier ones, so the bank's answer is read from $answer
        if ($this->faked) {
            return;
        }
        $this->faked = true;
        $kc = config('keycloak.internal_url');
        $admin = $kc.'/admin/realms/mizan';
        Http::fake([
            self::BANK.'/auth/*/login' => function (Request $r) {
                $this->bankCalls[] = $r;

                return Http::response($this->answer[1], $this->answer[0]);
            },
            self::BANK.'/auth/v1/logout' => function (Request $r) {
                $this->bankCalls[] = $r;

                return Http::response(['code' => '00', 'status' => 'success']);
            },
            $kc.'/realms/mizan/protocol/openid-connect/token' => fn (Request $r) => $r['grant_type'] === 'password'
                ? Http::response(['access_token' => 'at', 'refresh_token' => 'rt', 'expires_in' => 300, 'pw' => $r['password'], 'user' => $r['username']])
                : Http::response(['access_token' => 'svc']),
            $admin.'/clients?clientId=mizan' => Http::response([['id' => 'client-uuid']]),
            $admin.'/clients/client-uuid/roles/*' => Http::response(['id' => 'role-id', 'name' => 'user']),
            $admin.'/users/*/role-mappings/clients/client-uuid' => fn (Request $r) => Http::response($r->method() === 'GET' ? [] : null, $r->method() === 'GET' ? 200 : 204),
            $admin.'/users/*/reset-password' => function (Request $r) {
                $this->passwords[explode('/', parse_url($r->url(), PHP_URL_PATH))[5]] = $r['value'];

                return Http::response(null, 204);
            },
            $admin.'/users?*' => Http::response($keycloakHasUser ? [['id' => 'kc-old', 'username' => '220072179']] : []),
            $admin.'/users' => function (Request $r) use ($admin) {
                $this->created[] = $r->data();

                return Http::response(null, 201, ['Location' => $admin.'/users/kc-new']);
            },
            $admin.'/users/*' => fn (Request $r) => Http::response(['id' => basename($r->url()), 'username' => '220072179', 'attributes' => []]),
        ]);
    }

    private function ok(string $username = '220072179'): array
    {
        return ['code' => '00', 'status' => 'success', 'data' => [
            'client_id' => 'mizan', 'username' => $username, 'name' => 'Sigit Suryawan', 'roles' => [],
            'access_token' => 'bank-token', 'expires_token' => '2026-11-29 10:00:00', 'expires_second' => 1800,
        ]];
    }

    private function employee(array $attrs = []): User
    {
        return User::create(['name' => 'Sigit Suryawan', 'nip' => '220072179', 'nip_formatted' => '22.0072.1.79', 'job_title' => 'Group Head', ...$attrs]);
    }

    public function test_the_bank_says_who_it_is_and_mizan_opens_their_session(): void
    {
        $this->fake(200, $this->ok());
        $sigit = $this->employee();

        $res = $this->postJson('/api/auth/bank-login', ['username' => '22.0072.1.79', 'password' => 'ldap-pass'])
            ->assertOk()
            ->assertJsonPath('access_token', 'at')
            ->assertJsonPath('refresh_token', 'rt');

        // The bank got the NIP without dots, the app's credentials and the API key, and its token back at once
        [$login, $logout] = $this->bankCalls;
        $this->assertSame(['username' => '220072179', 'password' => 'ldap-pass'], $login->data());
        $this->assertSame('key', $login->header('ApiKey')[0]);
        $this->assertSame('mizan', $login->header('client-id')[0]);
        $this->assertSame('false', $login->header('check-role')[0]);
        $this->assertSame('Bearer bank-token', $logout->header('Authorization')[0]);

        // A Keycloak account with the NIP as username and no email, opened with a password used once
        $this->assertSame('220072179', $this->created[0]['username']);
        $this->assertArrayNotHasKey('email', $this->created[0]);
        $this->assertSame('kc-new', $sigit->fresh()->keycloak_id);
        $this->assertSame($this->passwords['kc-new'], $res->json('pw'));
        $this->assertGreaterThanOrEqual(40, strlen($res->json('pw')));
    }

    public function test_either_nip_column_finds_the_employee(): void
    {
        $byPlain = User::create(['name' => 'A', 'nip' => '220001190']);
        $byFormatted = User::create(['name' => 'B', 'nip' => null, 'nip_formatted' => '22.0002.1.91']);

        $this->assertTrue(User::employeeWithNip('220001190')->is($byPlain));
        $this->assertTrue(User::employeeWithNip('22.0001.1.90')->is($byPlain));
        $this->assertTrue(User::employeeWithNip('220002191')->is($byFormatted));
        $this->assertNull(User::employeeWithNip('229999999'));
    }

    public function test_the_hr_file_keeps_the_nip_both_ways(): void
    {
        $this->seed(BranchSeeder::class);
        $path = tempnam(sys_get_temp_dir(), 'hr').'.xlsx';
        XlsxWriter::write($path, ['Sheet1' => [
            ['No', 'Emp ID', 'Full Name', 'Position', 'Divisi', 'Office'],
            ['1', '22.0072.1.79', 'Sigit Suryawan', 'Group Head', '-', 'Head Office'],
        ]]);
        $sync = app(EmployeeSync::class);
        $sync->apply($sync->plan(EmployeeFile::read($path)), null, 'hr.xlsx');

        $sigit = User::where('nip', '220072179')->firstOrFail();
        $this->assertSame('22.0072.1.79', $sigit->nip_formatted);
        $this->assertNotNull(Branch::find($sigit->branch_id));
    }

    public function test_an_existing_keycloak_account_is_picked_up(): void
    {
        $this->fake(200, $this->ok(), keycloakHasUser: true);
        $sigit = $this->employee();

        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => 'x'])->assertOk();
        $this->assertSame([], $this->created);
        $this->assertSame('kc-old', $sigit->fresh()->keycloak_id);
    }

    public function test_the_bank_turning_someone_down_says_why(): void
    {
        $this->employee();
        $cases = [
            [401, ['code' => '20', 'status' => 'BusinessError', 'message' => 'invalid_grant Invalid user credentials'], 'wrong_credentials', 401],
            [401, ['code' => '10', 'status' => 'BusinessError', 'message' => 'Secure code not valid'], 'wrong_code', 401],
            [423, ['code' => '50', 'status' => 'BusinessError', 'message' => 'Your account is locked until 10:00'], 'locked', 423],
            [400, ['code' => '10', 'status' => 'BusinessError', 'message' => 'User 220072179 is not registered for client mizan'], 'no_access', 403],
            [500, ['code' => '99', 'status' => 'SystemError', 'message' => 'Connection refused'], 'unavailable', 503],
        ];
        foreach ($cases as [$status, $body, $code, $answer]) {
            $this->fake($status, $body);
            $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => 'x'])
                ->assertStatus($answer)
                ->assertJsonPath('code', $code);
        }
    }

    public function test_someone_the_bank_knows_but_mizan_does_not_is_sent_to_an_admin(): void
    {
        $this->fake(200, $this->ok('229999999'));
        $this->postJson('/api/auth/bank-login', ['username' => '229999999', 'password' => 'x'])
            ->assertForbidden()
            ->assertJsonPath('code', 'not_employee');

        $this->fake(200, $this->ok());
        $this->employee(['is_active' => false]);
        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => 'x'])
            ->assertJsonPath('code', 'deactivated');
    }

    public function test_the_login_version_decides_what_is_asked(): void
    {
        $this->employee();
        $this->fake(200, $this->ok());

        config(['megasyariah.auth.version' => 'v3']);
        $this->getJson('/api/auth/config')
            ->assertJsonPath('login.password', true)
            ->assertJsonPath('login.form', ['via' => 'bank', 'password' => false, 'code' => true, 'accounts' => false]);
        $this->postJson('/api/auth/bank-login', ['username' => '220072179'])->assertJsonValidationErrors('code');
        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'code' => '123456'])->assertOk();
        $this->assertSame(['username' => '220072179', 'secure_token' => '123456'], $this->bankCalls[0]->data());
        $this->assertStringEndsWith('/auth/v3/login', $this->bankCalls[0]->url());

        config(['megasyariah.auth.version' => 'v2']);
        $this->getJson('/api/auth/config')->assertJsonPath('login.form', ['via' => 'bank', 'password' => true, 'code' => true, 'accounts' => false]);

        // Without the bank set up the form goes to Keycloak, and this endpoint isn't there
        config(['megasyariah.auth.url' => '']);
        $this->getJson('/api/auth/config')->assertJsonPath('login.form.via', 'keycloak');
        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => 'x'])->assertNotFound();
    }

    public function test_the_stand_in_bank_only_runs_locally(): void
    {
        $this->employee();
        $this->fake(200, $this->ok());
        config(['megasyariah.auth.mock' => true, 'megasyariah.auth.url' => '']);

        // Tests run as "testing": the stand-in answers, password = NIP
        $this->postJson('/api/auth/bank-login', ['username' => '22.0072.1.79', 'password' => '220072179'])->assertOk();
        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => 'nope'])->assertJsonPath('code', 'wrong_credentials');
        $this->assertSame([], $this->bankCalls);

        $this->app['env'] = 'production';
        $this->postJson('/api/auth/bank-login', ['username' => '220072179', 'password' => '220072179'])->assertNotFound();
    }
}
