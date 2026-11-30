<?php

namespace Tests\Feature;

use App\Dashboard\DashboardMaintenance;
use App\Dashboard\MaintenanceAction;
use App\Enums\Role;
use App\Livewire\Dashboards\Maintenance;
use App\Models\Dashboard;
use App\Models\DashboardMaintenanceLog;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    private function dashboard(string $title = 'Funding Overview', bool $active = true): Dashboard
    {
        return Dashboard::create([
            'title' => $title, 'active' => $active, 'created_by' => 'admin@test.id',
            'embed_url' => 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz',
        ]);
    }

    private function user(string $email = 'sales@test.id', Role $role = Role::User): User
    {
        return User::create(['name' => ucfirst(strtok($email, '@')).' Person', 'email' => $email, 'role' => $role]);
    }

    private function maintained(User $maintainer, string $title = 'Funding Overview'): Dashboard
    {
        $dashboard = $this->dashboard($title);
        $dashboard->maintainers()->attach($maintainer->id);

        return $dashboard;
    }

    private function runTakedown(): ?int
    {
        return app(DashboardMaintenance::class)->runDailyTakedown();
    }

    public function test_daily_takedown_starts_at_six_wib(): void
    {
        $dashboard = $this->maintained($this->user('keeper@test.id'));

        // 05:59 WIB on 12 Nov
        Carbon::setTestNow('2026-11-11 22:59:00');
        $this->assertNull($this->runTakedown());
        $this->assertFalse($dashboard->fresh()->isDown());

        // 06:00 WIB on 12 Nov
        Carbon::setTestNow('2026-11-11 23:00:00');
        $this->assertSame(1, $this->runTakedown());
        $fresh = $dashboard->fresh();
        $this->assertTrue($fresh->isDown());
        $this->assertSame('2026-11-11 23:00:00', $fresh->down_since->utc()->format('Y-m-d H:i:s'));

        $log = DashboardMaintenanceLog::sole();
        $this->assertSame(MaintenanceAction::AUTO_TAKEDOWN, $log->action);
        $this->assertSame(DashboardMaintenanceLog::SOURCE_SYSTEM, $log->source);
        $this->assertNull($log->user_id);
        $this->assertSame('Funding Overview', $log->dashboard_title);
    }

    public function test_only_active_dashboards_with_an_active_maintainer_go_down(): void
    {
        $keeper = $this->user('keeper@test.id');
        $kept = $this->maintained($keeper, 'Kept');
        $alone = $this->dashboard('No maintainer');
        $off = $this->dashboard('Turned off', active: false);
        $off->maintainers()->attach($keeper->id);
        $gone = $this->dashboard('Inactive maintainer');
        $gone->maintainers()->attach($this->user('left@test.id')->id);
        User::where('email', 'left@test.id')->update(['is_active' => false]);

        Carbon::setTestNow('2026-11-11 23:00:00');
        $this->assertSame(1, $this->runTakedown());

        $this->assertTrue($kept->fresh()->isDown());
        $this->assertFalse($alone->fresh()->isDown());
        $this->assertFalse($off->fresh()->isDown());
        $this->assertFalse($gone->fresh()->isDown());
    }

    public function test_takedown_runs_once_per_wib_day(): void
    {
        $keeper = $this->user('keeper@test.id');
        $dashboard = $this->maintained($keeper);

        Carbon::setTestNow('2026-11-11 23:00:00');
        $this->assertSame(1, $this->runTakedown());
        app(DashboardMaintenance::class)->finish($dashboard, $keeper, DashboardMaintenanceLog::SOURCE_APP);

        // Later the same WIB day: nothing happens, the finish holds
        Carbon::setTestNow('2026-11-12 10:00:00');
        $this->assertNull($this->runTakedown());
        $this->assertFalse($dashboard->fresh()->isDown());

        // Next morning it goes down again
        Carbon::setTestNow('2026-11-12 23:00:00');
        $this->assertSame(1, $this->runTakedown());
        $this->assertTrue($dashboard->fresh()->isDown());
        $this->assertSame(2, DashboardMaintenanceLog::where('action', MaintenanceAction::AUTO_TAKEDOWN)->count());
    }

    public function test_missed_run_catches_up_later_the_same_day(): void
    {
        $dashboard = $this->maintained($this->user('keeper@test.id'));

        // Server was off at 06:00 WIB and came back at 08:00 WIB
        Carbon::setTestNow('2026-11-12 01:00:00');
        $this->assertSame(1, $this->runTakedown());
        $this->assertTrue($dashboard->fresh()->isDown());
    }

    public function test_finish_before_six_is_taken_down_again_at_six(): void
    {
        $keeper = $this->user('keeper@test.id');
        $dashboard = $this->maintained($keeper);
        $service = app(DashboardMaintenance::class);

        Carbon::setTestNow('2026-11-11 22:00:00');
        $service->takedown($dashboard, $keeper, DashboardMaintenanceLog::SOURCE_APP);
        // 05:50 WIB
        Carbon::setTestNow('2026-11-11 22:50:00');
        $service->finish($dashboard, $keeper, DashboardMaintenanceLog::SOURCE_APP);

        Carbon::setTestNow('2026-11-11 23:00:00');
        $this->assertSame(1, $this->runTakedown());
        $this->assertTrue($dashboard->fresh()->isDown());
    }

    public function test_command_is_scheduled_and_reports(): void
    {
        $this->maintained($this->user('keeper@test.id'));
        Carbon::setTestNow('2026-11-11 23:00:00');

        Artisan::call('dashboards:daily-takedown');
        $this->assertStringContainsString('1 dashboard(s) taken down', Artisan::output());
        Artisan::call('dashboards:daily-takedown');
        $this->assertStringContainsString('Nothing due', Artisan::output());
    }

    public function test_maintainers_get_one_push_each_with_their_waiting_count(): void
    {
        $keeper = $this->user('keeper@test.id');
        $other = $this->user('other@test.id');
        $this->maintained($keeper, 'One');
        $this->maintained($keeper, 'Two');
        $this->maintained($other, 'Three');

        Carbon::setTestNow('2026-11-11 23:00:00');
        $this->runTakedown();

        $pushes = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_MAINTENANCE)->get();
        $this->assertCount(2, $pushes);
        $mine = $pushes->first(fn ($p) => $p->audience['users'] === [$keeper->id]);
        $this->assertStringStartsWith('2 dashboards were', $mine->body);
        $this->assertSame('maintenance', $mine->target);
    }

    public function test_users_see_the_card_without_a_url_while_it_is_down(): void
    {
        $keeper = $this->user('keeper@test.id');
        $viewer = $this->user('viewer@test.id');
        $dashboard = $this->maintained($keeper);
        app(DashboardMaintenance::class)->takedown($dashboard, $keeper, DashboardMaintenanceLog::SOURCE_APP);

        $card = $this->actingAs($viewer, 'api')->getJson('/api/dashboards')->assertOk()->json('0');
        $this->assertFalse($card['available']);
        $this->assertSame('', $card['url']);
        $this->assertNotNull($card['downSince']);
        $this->actingAs($viewer, 'api')->postJson("/api/dashboards/{$dashboard->id}/url")
            ->assertStatus(423)->assertJsonPath('code', 'dashboard_unavailable');

        // The maintainer can still open it to check
        $card = $this->actingAs($keeper, 'api')->getJson('/api/dashboards')->json('0');
        $this->assertFalse($card['available']);
        $this->assertStringStartsWith('https://', $card['url']);
        $this->actingAs($keeper, 'api')->postJson("/api/dashboards/{$dashboard->id}/url")->assertOk();
    }

    public function test_maintainer_api_lists_finishes_and_takes_down(): void
    {
        $keeper = $this->user('keeper@test.id');
        $one = $this->maintained($keeper, 'One');
        $two = $this->maintained($keeper, 'Two');
        $notMine = $this->dashboard('Not mine');

        Carbon::setTestNow('2026-11-11 23:00:00');
        $this->runTakedown();

        $this->actingAs($keeper, 'api')->getJson('/api/maintenance/dashboards')->assertOk()
            ->assertJsonCount(2, 'dashboards')
            ->assertJsonPath('dashboards.0.available', false)
            ->assertJsonPath('nextTakedown', '2026-11-12T23:00:00Z');

        // Finish one
        Carbon::setTestNow('2026-11-12 00:30:00');
        $this->actingAs($keeper, 'api')->postJson("/api/maintenance/dashboards/{$one->id}/finish")->assertOk()
            ->assertJsonPath('dashboards.0.available', true)
            ->assertJsonPath('dashboards.1.available', false);
        $finish = DashboardMaintenanceLog::where('action', MaintenanceAction::FINISH)->sole();
        $this->assertSame($keeper->id, $finish->user_id);
        $this->assertSame(90, $finish->downMinutes());

        // Finishing again writes nothing
        $this->actingAs($keeper, 'api')->postJson("/api/maintenance/dashboards/{$one->id}/finish")->assertOk();
        $this->assertSame(1, DashboardMaintenanceLog::where('action', MaintenanceAction::FINISH)->count());

        // Finish all brings back the rest
        $this->actingAs($keeper, 'api')->postJson('/api/maintenance/dashboards/finish-all')->assertOk()
            ->assertJsonPath('finished', 1);
        $this->assertFalse($two->fresh()->isDown());

        // Take down with a note
        $this->actingAs($keeper, 'api')->postJson("/api/maintenance/dashboards/{$two->id}/takedown", ['note' => '  Data belum update  '])->assertOk();
        $this->assertTrue($two->fresh()->isDown());
        $this->assertSame('Data belum update', DashboardMaintenanceLog::where('action', MaintenanceAction::TAKEDOWN)->sole()->note);

        // Someone else's dashboard is out of reach
        $this->actingAs($keeper, 'api')->postJson("/api/maintenance/dashboards/{$notMine->id}/takedown")->assertNotFound();
        $this->actingAs($this->user('viewer@test.id'), 'api')->getJson('/api/maintenance/dashboards')->assertOk()
            ->assertJsonCount(0, 'dashboards');
    }

    public function test_admin_manages_maintainers_and_reads_the_log(): void
    {
        $admin = $this->user('admin@test.id', Role::Admin);
        $keeper = $this->user('keeper@test.id');
        $dashboard = $this->dashboard();

        Livewire::actingAs($admin)->test(Maintenance::class)
            ->call('manage', $dashboard->id)
            ->call('addMaintainer', $keeper->id)
            ->call('takedown', $dashboard->id)
            ->call('finish', $dashboard->id)
            ->call('setTab', 'log')
            ->assertSee('Taken down')
            ->assertSee('Finished')
            ->assertSee('Admin page');

        $this->assertTrue($dashboard->maintainers()->whereKey($keeper->id)->exists());
        $this->assertSame([DashboardMaintenanceLog::SOURCE_ADMIN], DashboardMaintenanceLog::distinct()->pluck('source')->all());

        $this->actingAs($admin)->get('/dashboards/maintenance')->assertOk();
    }
}
