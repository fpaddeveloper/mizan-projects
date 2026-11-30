<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAccountSeederTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> Keycloak passwords set, by user id */
    private array $passwords = [];

    /** @var list<string> app roles given in Keycloak, by user id */
    private array $roles = [];

    private array $created = [];

    protected function setUp(): void
    {
        parent::setUp();
        $kc = config('keycloak.internal_url');
        $admin = $kc.'/admin/realms/mizan';
        Http::fake([
            $kc.'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc']),
            $admin.'/clients?clientId=mizan' => Http::response([['id' => 'client-uuid']]),
            $admin.'/clients/client-uuid/roles/*' => fn (Request $r) => Http::response(['id' => 'role-id', 'name' => basename($r->url())]),
            $admin.'/users/*/role-mappings/clients/client-uuid' => function (Request $r) {
                if ($r->method() === 'POST') {
                    $this->roles[explode('/', parse_url($r->url(), PHP_URL_PATH))[5]] = $r->data()[0]['name'];
                }

                return Http::response($r->method() === 'GET' ? [] : null, $r->method() === 'GET' ? 200 : 204);
            },
            $admin.'/users/*/reset-password' => function (Request $r) {
                $this->passwords[explode('/', parse_url($r->url(), PHP_URL_PATH))[5]] = $r['value'];

                return Http::response(null, 204);
            },
            $admin.'/users?*' => Http::response([]),
            $admin.'/users' => function (Request $r) use ($admin) {
                $this->created[] = $r->data();

                return Http::response(null, 201, ['Location' => $admin.'/users/kc-new']);
            },
            $admin.'/users/*' => fn (Request $r) => $r->method() === 'GET'
                ? Http::response(['id' => basename($r->url()), 'username' => '219746194', 'attributes' => []])
                : Http::response(null, 204),
        ]);
    }

    public function test_hasrul_becomes_a_super_admin_with_his_email(): void
    {
        $hasrul = User::create(['name' => 'Hasrul Abdurahman', 'nip' => '219746194', 'role' => Role::User]);

        $this->seed(AdminAccountSeeder::class);

        $hasrul->refresh();
        $this->assertSame('hasrul@megasyariah.co.id', $hasrul->email);
        $this->assertSame(Role::SuperAdmin, $hasrul->role);
        $this->assertSame(2, User::count());
    }

    public function test_hasrul_signed_in_already_gets_the_role_in_keycloak_too(): void
    {
        User::create(['name' => 'Hasrul Abdurahman', 'nip' => '219746194', 'keycloak_id' => 'kc-hasrul']);

        $this->seed(AdminAccountSeeder::class);

        $this->assertSame('super_admin', $this->roles['kc-hasrul']);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/users/kc-hasrul')
            && $r['email'] === 'hasrul@megasyariah.co.id' && $r['username'] === '219746194');
    }

    public function test_pegawai1_is_a_super_admin_with_its_password(): void
    {
        $this->seed(AdminAccountSeeder::class);

        $user = User::where('email', 'pegawai1@mizan.account')->sole();
        $this->assertSame(Role::SuperAdmin, $user->role);
        $this->assertSame('kc-new', $user->keycloak_id);
        $this->assertSame('pegawai1@mizan.account', $this->created[0]['username']);
        $this->assertSame('Pegawai1#2026', $this->passwords['kc-new']);
        $this->assertSame('super_admin', $this->roles['kc-new']);

        // Again: nothing doubled
        $this->seed(AdminAccountSeeder::class);
        $this->assertSame(1, User::where('email', 'pegawai1@mizan.account')->count());
        $this->assertCount(1, $this->created);
    }
}
