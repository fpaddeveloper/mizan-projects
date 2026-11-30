<?php

namespace Tests\Feature;

use App\Chat\Helpdesk as HelpdeskService;
use App\Enums\Role;
use App\Jobs\SendChatPush;
use App\Livewire\Helpdesk;
use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Support\HelpFixtures;
use Tests\TestCase;

class HelpdeskAdminTest extends TestCase
{
    use HelpFixtures;
    use RefreshDatabase;

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    public function test_page_is_for_admins_only(): void
    {
        $this->actingAs($this->admin())->get('/help/helpdesk')->assertOk()->assertSee('Helpdesk');
        $this->actingAs(User::create(['name' => 'U', 'email' => 'u@test.id']))->get('/help/helpdesk')->assertForbidden();
    }

    public function test_the_help_center_links_to_it_for_admins(): void
    {
        $this->actingAs($this->admin())->get('/help')->assertOk()->assertSee(route('help.helpdesk'));
    }

    public function test_admin_renames_what_employees_see(): void
    {
        Livewire::actingAs($this->admin())->test(Helpdesk::class)
            ->set('name', '  Tim Bantuan  ')
            ->call('saveName')
            ->assertHasNoErrors();

        $this->assertSame('Tim Bantuan', app(HelpdeskService::class)->desk()->fresh()->name);

        Livewire::actingAs($this->admin())->test(Helpdesk::class)
            ->set('name', '')
            ->call('saveName')
            ->assertHasErrors(['name' => 'required']);
    }

    public function test_admin_picks_and_changes_the_person(): void
    {
        Queue::fake([SendChatPush::class]);
        $budi = User::create(['name' => 'Budi', 'email' => 'budi@test.id']);
        $sari = User::create(['name' => 'Sari', 'email' => 'sari@test.id']);
        $asker = User::create(['name' => 'Andi', 'email' => 'andi@test.id']);
        $this->actingAs($asker, 'api')->postJson($this->escalateUrl(), ['body' => 'Halo'])->assertCreated();

        Livewire::actingAs($this->admin())->test(Helpdesk::class)
            ->set('userSearch', 'bud')
            ->assertSee('Budi')
            ->call('pick', $budi->id)
            ->assertSee('Budi');
        $this->assertSame($budi->id, ChatConversation::first()->assignee_id);

        app()->forgetScopedInstances();
        Livewire::actingAs($this->admin())->test(Helpdesk::class)->call('pick', $sari->id);
        app()->forgetScopedInstances();
        $this->assertSame($sari->id, app(HelpdeskService::class)->personId());
        $this->assertSame($sari->id, ChatConversation::first()->assignee_id);
        $this->assertDatabaseCount('chat_desk_agents', 1);

        app()->forgetScopedInstances();
        Livewire::actingAs($this->admin())->test(Helpdesk::class)->call('clear');
        app()->forgetScopedInstances();
        $this->assertNull(app(HelpdeskService::class)->personId());
        $this->assertSame('waiting', ChatConversation::first()->status->value);
    }

    public function test_an_inactive_user_cannot_be_picked(): void
    {
        $gone = User::create(['name' => 'Gone', 'email' => 'gone@test.id', 'is_active' => false]);

        Livewire::actingAs($this->admin())->test(Helpdesk::class)->call('pick', $gone->id)->assertNotFound();
    }
}
