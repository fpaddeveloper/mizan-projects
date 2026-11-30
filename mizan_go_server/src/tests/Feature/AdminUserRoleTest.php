<?php

namespace Tests\Feature;

use App\Access\Permission;
use App\Access\UserGroups;
use App\Enums\Role;
use App\Livewire\Groups\Form as GroupForm;
use App\Livewire\Users\Form as UserForm;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AdminUserRoleTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->adminUser = User::create(['name' => 'Pegawai Tiga', 'email' => 'pegawai3@test.id', 'role' => Role::AdminUser]);
    }

    public function test_the_role_comes_from_keycloak_below_admin(): void
    {
        $this->assertSame(Role::AdminUser, Role::highestOf(['user', 'admin_user']));
        $this->assertSame(Role::Admin, Role::highestOf(['admin_user', 'admin']));
        $this->assertTrue(Role::AdminUser->canAccessAdmin());
    }

    public function test_only_users_and_groups_are_shown(): void
    {
        $this->actingAs($this->adminUser)->get('/dashboard')->assertRedirect(route('users.index'));
        $this->actingAs($this->adminUser)->get('/users')->assertOk()
            ->assertSee('Groups')->assertDontSee('Branches')->assertDontSee('Dashboards')->assertDontSee('href="'.route('dashboard').'"', false);
        $this->actingAs($this->adminUser)->get('/groups')->assertOk();
        foreach (['/branches', '/dashboards', '/notifications', '/activity', '/app-lock', '/rm-workstation'] as $page) {
            $this->actingAs($this->adminUser)->get($page)->assertForbidden();
        }
    }

    public function test_groups_they_are_in_add_nothing(): void
    {
        $group = Group::create(['name' => 'Content']);
        $group->setPermissions([Permission::PushSend]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        app(UserGroups::class)->sync($this->adminUser, [['group_id' => $group->id]], $admin);

        $this->assertFalse($this->adminUser->fresh()->hasPermission(Permission::PushSend));
        $this->actingAs($this->adminUser->fresh())->get('/notifications')->assertForbidden();
    }

    public function test_they_make_groups_with_any_permission_and_give_them(): void
    {
        Livewire::actingAs($this->adminUser)->test(GroupForm::class)
            ->set('name', 'Dashboard Team')->set('permissions', ['dashboard.manage', 'push.send'])->call('save')
            ->assertHasNoErrors();
        $group = Group::where('name', 'Dashboard Team')->firstOrFail();

        $rina = User::create(['name' => 'Rina']);
        app(UserGroups::class)->sync($rina, [['group_id' => $group->id]], $this->adminUser);
        $this->assertTrue($rina->fresh()->hasPermission(Permission::DashboardManage));
    }

    public function test_they_appoint_admins_but_not_super_admins(): void
    {
        $rina = User::create(['name' => 'Rina']);
        $super = User::create(['name' => 'Root', 'email' => 'root@test.id', 'role' => Role::SuperAdmin]);

        $this->assertSame([Role::Admin, Role::AdminUser, Role::User], Livewire::actingAs($this->adminUser)->test(UserForm::class, ['user' => $rina])->instance()->allowedRoles());
        Livewire::actingAs($this->adminUser)->test(UserForm::class, ['user' => $rina])->set('role', 'super_admin')->call('save')->assertHasErrors('role');
        Livewire::actingAs($this->adminUser)->test(UserForm::class, ['user' => $rina])->set('role', 'admin')->call('save')->assertHasNoErrors();
        $this->assertSame(Role::Admin, $rina->fresh()->role);

        $this->actingAs($this->adminUser)->get(route('users.edit', $super))->assertForbidden();
        Livewire::actingAs($this->adminUser)->test(UserForm::class, ['user' => $this->adminUser])->set('role', 'admin')->call('save')->assertHasErrors('role');
    }
}
