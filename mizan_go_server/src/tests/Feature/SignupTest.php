<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SignupStatus;
use App\Livewire\Users\Index;
use App\Models\Branch;
use App\Models\PushNotification;
use App\Models\User;
use App\Services\LoginSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class SignupTest extends TestCase
{
    use RefreshDatabase;

    private User $sari;

    private Branch $branch;

    /** @var array<string, array> what was saved in Keycloak, by user id */
    private array $saved = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->branch = Branch::create(['code' => 'T100', 'name' => 'KCU Test']);
        $this->sari = User::create([
            'name' => 'Sari Dewi', 'email' => 'sari@gmail.com', 'keycloak_id' => 'kc-sari',
            'role' => Role::User, 'signup_status' => SignupStatus::Profile, 'last_login_at' => now(),
        ]);
        $kc = config('keycloak.internal_url');
        Http::fake([
            $kc.'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc']),
            $kc.'/admin/realms/mizan/users/*' => function (Request $r) {
                $id = basename(parse_url($r->url(), PHP_URL_PATH));
                if ($r->method() === 'GET') {
                    return Http::response(['id' => $id, 'username' => 'sari@gmail.com', 'email' => 'sari@gmail.com', 'firstName' => 'Sari', 'lastName' => 'Dewi', 'enabled' => true, 'attributes' => []]);
                }
                $this->saved[$id] = $r->data();

                return Http::response(null, 204);
            },
        ]);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function profile(array $more = []): array
    {
        return ['name' => 'Sari Dewi Lestari', 'nip' => '', 'branch_id' => $this->branch->id, 'job_title' => 'Relationship Manager', 'marketing_name' => 'RM77', ...$more];
    }

    public function test_a_locked_account_sees_only_its_sign_up(): void
    {
        $this->actingAs($this->sari, 'api')->getJson('/api/signup')->assertOk()
            ->assertJsonPath('data.status', 'profile')
            ->assertJsonPath('data.profile.email', 'sari@gmail.com')
            ->assertJsonPath('data.branches.0.code', 'T100');
        $this->actingAs($this->sari, 'api')->getJson('/api/me')->assertOk();
        $this->actingAs($this->sari, 'api')->getJson('/api/notifications')->assertOk();
        foreach (['/api/dashboards', '/api/race/portfolio', '/api/campaigns'] as $path) {
            $this->actingAs($this->sari, 'api')->getJson($path)->assertForbidden()->assertJsonPath('code', 'signup_required');
        }
    }

    public function test_the_profile_goes_to_keycloak_and_waits_for_an_admin(): void
    {
        User::create(['name' => 'Rina', 'email' => 'rina@test.id', 'marketing_name' => 'RM01']);
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', $this->profile(['marketing_name' => 'RM01']))
            ->assertUnprocessable()->assertJsonValidationErrors('marketing_name');
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => 'Sari'])
            ->assertUnprocessable()->assertJsonValidationErrors(['branch_id', 'job_title']);

        $this->admin();
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', $this->profile())
            ->assertOk()
            ->assertJsonPath('data.signup_status', 'waiting')
            ->assertJsonPath('data.branch.code', 'T100')
            ->assertJsonPath('data.nip', null);

        $saved = $this->saved['kc-sari'];
        $saved['attributes'] = (array) $saved['attributes'];
        $this->assertSame('Sari Dewi Lestari', $saved['firstName']);
        $this->assertSame('', $saved['lastName']);
        $this->assertSame(['RM77'], $saved['attributes']['marketing_name']);
        $this->assertSame(['T100'], $saved['attributes']['branch']);
        $this->assertArrayNotHasKey('nip', $saved['attributes'], 'NIP is optional');

        $push = PushNotification::where('kind', PushNotification::KIND_SIGNUP)->first();
        $this->assertSame('Pendaftaran baru', $push->title);
        $this->assertSame(['admin', 'admin_user', 'super_admin'], $push->audience['roles']);

        // Still locked while waiting; signing in again keeps what they sent
        $this->actingAs($this->sari->fresh(), 'api')->getJson('/api/dashboards')->assertForbidden()->assertJsonPath('signup_status', 'waiting');
        app(LoginSync::class)->sync(['sub' => 'kc-sari', 'email' => 'sari@gmail.com', 'given_name' => 'Sari']);
        $this->assertSame('RM77', $this->sari->fresh()->marketing_name);
    }

    public function test_an_admin_approves_or_rejects_from_the_users_page(): void
    {
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', $this->profile())->assertOk();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('users.index', ['status' => 'signups']))->assertOk()->assertSee('Sari Dewi Lestari')->assertSee('Waiting for approval');

        Livewire::actingAs($admin)->test(Index::class)
            ->call('startReject', $this->sari->id)
            ->call('reject')
            ->assertHasErrors('rejectNote')
            ->set('rejectNote', 'Kode sales salah')
            ->call('reject')
            ->assertHasNoErrors();
        $this->assertSame(SignupStatus::Rejected, $this->sari->fresh()->signup_status);
        $this->actingAs($this->sari->fresh(), 'api')->getJson('/api/me')->assertJsonPath('data.signup_note', 'Kode sales salah');

        // Fixed and sent again, then approved
        $this->actingAs($this->sari->fresh(), 'api')->postJson('/api/signup', $this->profile(['marketing_name' => 'RM78']))->assertOk();
        Livewire::actingAs($admin)->test(Index::class)->call('approve', $this->sari->id)->assertHasNoErrors();

        $sari = $this->sari->fresh();
        $this->assertNull($sari->signup_status);
        $this->assertSame('Active', $sari->status());
        $this->actingAs($sari, 'api')->getJson('/api/dashboards')->assertOk();
        $this->assertSame('Akun disetujui', PushNotification::latest('id')->value('title'));
        $this->actingAs($sari, 'api')->postJson('/api/signup', $this->profile())->assertUnprocessable();
    }

    private function employee(array $more = []): User
    {
        return User::create(['name' => 'Sari Dewi Lestari', 'nip' => '220001190', 'job_title' => 'General Banking RM', 'division' => 'Sales and Distribution Division', 'branch_id' => $this->branch->id, ...$more]);
    }

    public function test_nip_and_name_find_the_employee_and_approval_links_the_login(): void
    {
        // Sending is not under test here; a fake phone would be dropped as dead
        Queue::fake();
        $employee = $this->employee();
        $this->admin();
        DB::table('device_tokens')->insert(['user_id' => $this->sari->id, 'token' => 'phone-1', 'platform' => 'android', 'created_at' => now(), 'updated_at' => now()]);

        // The NIP alone is not enough: the name has to match too
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => 'Someone Else', 'nip' => '22.0001.1.90'])
            ->assertUnprocessable()->assertJsonValidationErrors('nip');

        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => '  sari dewi  lestari ', 'nip' => '22.0001.1.90'])
            ->assertOk()
            ->assertJsonPath('data.signup_status', 'waiting')
            ->assertJsonPath('data.signup_matched', true)
            ->assertJsonPath('data.job_title', 'General Banking RM');
        $this->actingAs($this->sari->fresh(), 'api')->getJson('/api/signup')->assertJsonPath('data.employee.nip', '220001190');
        $this->assertSame(['220001190'], ((array) $this->saved['kc-sari']['attributes'])['nip']);
        $this->assertStringContainsString('NIP 220001190', PushNotification::where('kind', PushNotification::KIND_SIGNUP)->value('body'));
        $this->assertNull($employee->fresh()->keycloak_id, 'Nothing is linked before an admin approves');

        Livewire::actingAs($this->admin())->test(Index::class)->call('approve', $this->sari->id)->assertHasNoErrors();

        $this->assertNull(User::find($this->sari->id), 'The sign-up account is merged into the employee');
        $employee->refresh();
        $this->assertSame('kc-sari', $employee->keycloak_id);
        $this->assertSame('sari@gmail.com', $employee->email);
        $this->assertNull($employee->signup_status);
        $this->assertSame($employee->id, DB::table('device_tokens')->where('token', 'phone-1')->value('user_id'));
        $synced = app(LoginSync::class)->sync(['sub' => 'kc-sari', 'email' => 'sari@gmail.com', 'nip' => '22.0001.1.90', 'branch' => 'T100']);
        $this->assertSame($employee->id, $synced->id);
        $this->assertSame('220001190', $synced->nip, 'A NIP with dots from Keycloak is kept without them');
    }

    public function test_without_a_nip_the_name_and_branch_find_the_employee(): void
    {
        $employee = $this->employee();
        $other = Branch::create(['code' => 'T200', 'name' => 'KC Lain']);

        // Same name, other branch: not them, so they need a job title like a new person
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => 'Sari Dewi Lestari', 'branch_id' => $other->id])
            ->assertUnprocessable()->assertJsonValidationErrors('job_title');

        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => 'SARI DEWI LESTARI', 'branch_id' => $this->branch->id])
            ->assertOk()->assertJsonPath('data.signup_matched', true);
        $this->assertSame($employee->id, $this->sari->fresh()->signup_match_id);

        // Two people with that name in the branch: the name can't tell them apart
        $this->employee(['nip' => '220002191']);
        $this->actingAs($this->sari->fresh(), 'api')->postJson('/api/signup', ['name' => 'Sari Dewi Lestari', 'branch_id' => $this->branch->id, 'job_title' => 'RM'])
            ->assertOk()->assertJsonPath('data.signup_matched', false);
    }

    public function test_an_employee_who_already_has_a_login_is_not_matched_and_rejecting_unlinks(): void
    {
        $this->employee(['email' => 'sari.lestari@megasyariah.co.id', 'keycloak_id' => 'kc-real']);
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => 'Sari Dewi Lestari', 'nip' => '22.0001.1.90'])
            ->assertUnprocessable()->assertJsonValidationErrors('nip');

        $free = $this->employee(['nip' => '220003192']);
        $this->actingAs($this->sari, 'api')->postJson('/api/signup', ['name' => 'Sari Dewi Lestari', 'nip' => '22.0003.1.92'])->assertOk();
        Livewire::actingAs($this->admin())->test(Index::class)
            ->call('startReject', $this->sari->id)->set('rejectNote', 'Bukan Anda')->call('reject')->assertHasNoErrors();
        $this->assertNull($this->sari->fresh()->signup_match_id);
        $this->assertNull($free->fresh()->keycloak_id);
    }
}
