<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Users\Form;
use App\Livewire\Users\Index;
use App\Models\Branch;
use App\Models\Religion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $kc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->kc = config('keycloak.internal_url');
    }

    private function fakeKeycloak(int $createStatus = 201): void
    {
        $admin = $this->kc.'/admin/realms/mizan';

        Http::fake([
            $this->kc.'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc-token']),
            $admin.'/clients?clientId=mizan' => Http::response([['id' => 'client-uuid']]),
            $admin.'/clients/client-uuid/roles/*' => fn (Request $r) => Http::response(['id' => 'role-id', 'name' => basename($r->url()), 'attributes' => []]),
            $admin.'/users/*/role-mappings/clients/client-uuid' => fn (Request $r) => Http::response($r->method() === 'GET' ? [] : null, $r->method() === 'GET' ? 200 : 204),
            $admin.'/users' => Http::response(null, $createStatus, ['Location' => $admin.'/users/kc-new-id']),
            $admin.'/users/*/logout' => Http::response(null, 204),
            $admin.'/users/*' => fn (Request $r) => $r->method() === 'GET'
                ? Http::response(['id' => 'kc-1', 'username' => 'x@test.id', 'email' => 'x@test.id', 'enabled' => true, 'attributes' => ['idp_picture' => ['https://lh3.googleusercontent.com/a']]])
                : Http::response(null, 204),
            $admin.'/users/kc-new-id' => Http::response(null, 204),
        ]);
    }

    private function superAdmin(): User
    {
        return User::create(['name' => 'Super', 'email' => 'super@test.id', 'role' => Role::SuperAdmin, 'keycloak_id' => '00000000-0000-0000-0000-000000000001']);
    }

    public function test_mendaftarkan_user_baru_ke_keycloak_dan_database(): void
    {
        $this->fakeKeycloak();
        $branch = Branch::create(['code' => 'JKT01', 'name' => 'Jakarta']);
        $hindu = Religion::where('name', 'Hindu')->first();

        Livewire::actingAs($this->superAdmin())->test(Form::class)
            ->set('name', 'Budi')
            ->set('email', 'Budi@MegaSyariah.co.id')
            ->set('nip', '991')
            ->set('job_title', 'Teller')
            ->set('marketing_name', 'SC001')
            ->set('role', 'user')
            ->set('branch_id', (string) $branch->id)
            ->set('religion_id', (string) $hindu->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'budi@megasyariah.co.id', 'keycloak_id' => 'kc-new-id', 'nip' => '991', 'marketing_name' => 'SC001', 'role' => 'user', 'branch_id' => $branch->id,
            'religion_id' => $hindu->id,
        ]);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/admin/realms/mizan/users')
            && $r['email'] === 'budi@megasyariah.co.id'
            && $r['username'] === 'budi@megasyariah.co.id'
            && $r['attributes']['nip'] === ['991']
            && $r['attributes']['marketing_name'] === ['SC001']
            && $r['attributes']['branch'] === ['JKT01']
            && $r['attributes']['religion'] === ['Hindu']
            && ! isset($r['credentials']));

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_contains($r->url(), 'role-mappings')
            && $r->data() === [['id' => 'role-id', 'name' => 'user']]);
    }

    public function test_email_yang_sudah_ada_di_keycloak_ditolak(): void
    {
        $this->fakeKeycloak(409);

        Livewire::actingAs($this->superAdmin())->test(Form::class)
            ->set('name', 'Budi')->set('email', 'budi@test.id')->set('role', 'user')
            ->call('save')
            ->assertHasErrors('email');

        $this->assertDatabaseMissing('users', ['email' => 'budi@test.id']);
    }

    public function test_admin_biasa_tidak_bisa_memberi_role_super_admin(): void
    {
        $this->fakeKeycloak();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        Livewire::actingAs($admin)->test(Form::class)
            ->set('name', 'X')->set('email', 'x@test.id')->set('role', 'super_admin')
            ->call('save')
            ->assertHasErrors('role');

        Http::assertNothingSent();
    }

    public function test_edit_user_tidak_menghapus_atribut_lain_di_keycloak(): void
    {
        $this->fakeKeycloak();
        $user = User::create(['name' => 'X', 'email' => 'x@test.id', 'role' => Role::User, 'keycloak_id' => '00000000-0000-0000-0000-0000000000aa']);

        Livewire::actingAs($this->superAdmin())->test(Form::class, ['user' => $user])
            ->set('job_title', 'Manager')
            ->call('save')
            ->assertHasNoErrors();

        Http::assertSent(function (Request $r) {
            $body = json_decode($r->body(), true);

            return $r->method() === 'PUT'
                && $body['attributes']['job_title'] === ['Manager']
                && $body['attributes']['idp_picture'] === ['https://lh3.googleusercontent.com/a'];
        });
        $this->assertSame('Manager', $user->fresh()->job_title);
    }

    public function test_menonaktifkan_user_memutus_sesi_di_keycloak(): void
    {
        $this->fakeKeycloak();
        $user = User::create(['name' => 'X', 'email' => 'x@test.id', 'role' => Role::User, 'keycloak_id' => '00000000-0000-0000-0000-0000000000aa']);

        Livewire::actingAs($this->superAdmin())->test(Index::class)->call('toggleActive', $user->id);

        $this->assertFalse($user->fresh()->is_active);
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['enabled'] === false);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/users/00000000-0000-0000-0000-0000000000aa/logout'));
    }

    public function test_tidak_bisa_menonaktifkan_akun_sendiri(): void
    {
        $this->fakeKeycloak();
        $me = $this->superAdmin();

        Livewire::actingAs($me)->test(Index::class)->call('toggleActive', $me->id)->assertForbidden();

        $this->assertTrue($me->fresh()->is_active);
    }
}
