<?php

namespace Tests\Feature;

use App\Access\Permission;
use App\Access\ScopeType;
use App\Access\UserGroups;
use App\Enums\Role;
use App\Livewire\Groups\Form as GroupForm;
use App\Livewire\Users\Form as UserForm;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class GroupAccessTest extends TestCase
{
    use RefreshDatabase;

    private Branch $solo;

    private Branch $klaten;

    private Branch $makassar;

    private Area $area3;

    protected function setUp(): void
    {
        parent::setUp();
        $this->area3 = Area::create(['name' => 'AREA 3']);
        $area5 = Area::create(['name' => 'AREA 5']);
        $this->solo = Branch::create(['code' => '20014', 'name' => 'KC Solo', 'area_id' => $this->area3->id]);
        $this->klaten = Branch::create(['code' => '30999', 'name' => 'KCP Klaten', 'area_id' => $this->area3->id]);
        $this->makassar = Branch::create(['code' => '30314', 'name' => 'KC Makassar', 'area_id' => $area5->id]);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function person(string $name, ?Branch $branch = null): User
    {
        return User::create(['name' => $name, 'email' => Str::slug($name).'@test.id', 'marketing_name' => strtoupper(Str::random(6)), 'branch_id' => $branch?->id]);
    }

    /** @param  list<Permission>  $permissions */
    private function group(string $name, array $permissions): Group
    {
        $group = Group::create(['name' => $name]);
        $group->setPermissions($permissions);

        return $group;
    }

    private function give(User $user, Group $group, ?ScopeType $scope = null, array $branches = [], array $areas = []): void
    {
        app(UserGroups::class)->sync($user, [...$user->groups()->get()->map(fn ($g) => ['group_id' => $g->group_id, 'scope_type' => $g->scope_type?->value, 'branch_ids' => $g->scopes()->pluck('branch_id')->filter()->all(), 'area_ids' => $g->scopes()->pluck('area_id')->filter()->all()])->all(),
            ['group_id' => $group->id, 'scope_type' => $scope?->value, 'branch_ids' => array_map(fn ($b) => $b->id, $branches), 'area_ids' => array_map(fn ($a) => $a->id, $areas)]], $this->admin());
    }

    public function test_a_group_opens_only_its_pages(): void
    {
        $sinta = $this->person('Sinta', $this->solo);
        $this->actingAs($sinta)->get('/notifications')->assertForbidden();

        $this->give($sinta, $this->group('Content', [Permission::PushSend, Permission::CampaignManage]));
        $sinta = $sinta->fresh();
        $this->actingAs($sinta)->get('/notifications')->assertOk()->assertSee('Campaigns')->assertDontSee('Branches');
        $this->actingAs($sinta)->get('/campaigns')->assertOk();
        $this->actingAs($sinta)->get('/users')->assertForbidden();
        $this->actingAs($sinta)->get('/rm-workstation')->assertForbidden();
        // The overview is for admins; she starts at her first page
        $this->actingAs($sinta)->get('/dashboard')->assertRedirect(route('notifications.index'));
        $this->actingAs($sinta, 'api')->getJson('/api/me')->assertJsonPath('data.permissions', ['push.send', 'campaign.manage']);
    }

    public function test_customer_data_opens_from_the_rm_workstation(): void
    {
        $both = $this->person('Rani', $this->solo);
        $this->give($both, $this->group('RM data', [Permission::WorkstationView, Permission::CustomerData]), ScopeType::All);
        $this->actingAs($both->fresh())->get('/rm-workstation')->assertOk()
            ->assertSee('Upload the workbook')
            ->assertDontSee('>Customer Data<', false);

        $viewer = $this->person('Vina', $this->solo);
        $this->give($viewer, $this->group('RM view', [Permission::WorkstationView]), ScopeType::All);
        $this->actingAs($viewer->fresh())->get('/rm-workstation')->assertOk()->assertDontSee('Upload the workbook');

        // Without the RM Workstation, customer data keeps its own menu entry
        $uploader = $this->person('Umar', $this->solo);
        $this->give($uploader, $this->group('Uploader', [Permission::CustomerData]));
        $this->actingAs($uploader->fresh())->get('/customers')->assertOk()->assertSee('Customer Data')->assertDontSee(route('rm-workstation'));
    }

    public function test_own_branch_own_area_and_areas_scopes(): void
    {
        $verifiers = $this->group('Verifier', [Permission::WorkstationView]);
        $klatenMaker = $this->person('Andi', $this->klaten);
        $makassarMaker = $this->person('Citra', $this->makassar);

        $sbm = $this->person('Sub BM', $this->klaten);
        $this->give($sbm, $verifiers, ScopeType::OwnBranch);
        $this->assertSame([$this->klaten->id], $sbm->fresh()->access()->branchIds(Permission::WorkstationView));

        $tl = $this->person('Team Leader', $this->solo);
        $this->give($tl, $verifiers, ScopeType::OwnArea);
        $this->assertEqualsCanonicalizing([$this->solo->id, $this->klaten->id], $tl->fresh()->access()->branchIds(Permission::WorkstationView));

        // An area manager who sits at head office picks the area instead
        $am = $this->person('Area Manager');
        $this->assertThrows(fn () => $this->give($am, $verifiers, ScopeType::OwnArea), ValidationException::class);
        $this->give($am, $verifiers, ScopeType::Areas, [], [$this->area3]);
        $access = $am->fresh()->access();
        $this->assertTrue($access->covers(Permission::WorkstationView, $klatenMaker->branch_id));
        $this->assertFalse($access->covers(Permission::WorkstationView, $makassarMaker->branch_id));

        $head = $this->person('Group Head');
        $this->give($head, $verifiers, ScopeType::All);
        $this->assertNull($head->fresh()->access()->branchIds(Permission::WorkstationView));

        // A scoped group needs a scope
        $this->assertThrows(fn () => $this->give($this->person('Lupa'), $verifiers), ValidationException::class);
    }

    public function test_nobody_hands_out_more_than_they_have(): void
    {
        $managers = $this->group('User Admin', [Permission::UsersManage, Permission::PushSend]);
        $verifiers = $this->group('Verifier', [Permission::WorkstationView]);
        $content = $this->group('Content', [Permission::PushSend]);
        $hr = $this->person('HR Staff', $this->solo);
        $this->give($hr, $managers);
        $hr = $hr->fresh();
        $rm = $this->person('Rina', $this->solo);
        $groups = app(UserGroups::class);

        $groups->sync($rm, [['group_id' => $content->id]], $hr);
        $this->assertTrue($rm->fresh()->hasPermission(Permission::PushSend));
        $this->assertThrows(fn () => $groups->sync($rm, [['group_id' => $content->id], ['group_id' => $verifiers->id, 'scope_type' => 'all']], $hr), ValidationException::class);
        // Not their own groups either
        $this->assertThrows(fn () => $groups->sync($hr, [], $hr), ValidationException::class);

        // Nor a group that does more than they may, nor an admin account
        Livewire::actingAs($hr)->test(GroupForm::class)
            ->set('name', 'Sneaky')->set('permissions', ['users.manage', 'groups.manage'])->call('save')->assertHasErrors('permissions');
        $this->actingAs($hr)->get(route('users.edit', $this->admin()))->assertForbidden();
        Livewire::actingAs($hr)->test(UserForm::class, ['user' => $rm])->set('role', 'admin')->call('save')->assertHasErrors('role');
    }

    public function test_groups_are_made_and_given_from_the_admin(): void
    {
        // Deleting a group asks with the admin's own dialog, not the browser's
        $this->actingAs($this->admin())->get('/groups')->assertOk()->assertSee('No groups yet')->assertSee('x-data="confirmDialog"', false);
        Livewire::actingAs($this->admin())->test(GroupForm::class)
            ->set('name', 'RM Workstation Viewer')
            ->set('permissions', ['customers.upload', 'workstation.view'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('groups.index'));
        $group = Group::where('name', 'RM Workstation Viewer')->firstOrFail();
        $this->assertSame([Permission::CustomerData, Permission::WorkstationView], $group->permissions());

        $bm = User::create(['name' => 'Joko', 'nip' => '22.0001.1.80', 'branch_id' => $this->solo->id]);
        $this->person('Andi', $this->solo);
        Livewire::actingAs($this->admin())->test(UserForm::class, ['user' => $bm])
            ->set('addGroup', (string) $group->id)
            ->call('addAssignment')
            ->assertSet('assignments.0.scope_type', 'own_branch')
            ->assertSee('Covers 2 active people')
            ->set('assignments.0.scope_type', 'branches')
            ->call('save')
            ->assertHasErrors('assignments.0.scope_type')
            ->set('assignments.0.branch_ids', [(string) $this->solo->id, (string) $this->klaten->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing([$this->solo->id, $this->klaten->id], $bm->fresh()->access()->branchIds(Permission::WorkstationView));
        $this->assertNull($bm->fresh()->keycloak_id, 'An employee without an email stays only in Mizan');
        $this->actingAs($this->admin())->get(route('groups.edit', $group->id))->assertOk()->assertSee('Joko')->assertSee('KC Solo, KCP Klaten');
        $this->actingAs($this->admin())->get(route('users.index', ['group' => $group->id]))->assertOk()->assertSee('Joko')->assertDontSee('Andi');
    }
}
