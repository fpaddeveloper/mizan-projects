<?php

namespace Tests\Feature;

use App\Access\Permission;
use App\Access\UserGroups;
use App\AppGate\AppGate;
use App\Dashboard\DashboardMaintenance;
use App\Dashboard\DashboardService;
use App\Dashboard\ReportReason;
use App\Enums\Role;
use App\Events\AppChanged;
use App\Live\LiveUpdates;
use App\Models\Branch;
use App\Models\Dashboard;
use App\Models\DashboardMaintenanceLog;
use App\Models\DashboardReport;
use App\Models\Group;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class LiveUpdatesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([AppChanged::class]);
    }

    private function user(string $name, array $attrs = []): User
    {
        return User::create(['name' => $name, 'email' => strtolower($name).'@test.id', ...$attrs]);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    /** @return list<array{parts: list<string>, channels: list<string>}> what was broadcast, after a flush */
    private function sent(): array
    {
        app(LiveUpdates::class)->flush();

        return collect(Event::dispatched(AppChanged::class))->map(fn ($e) => [
            'parts' => $e[0]->broadcastWith()['parts'],
            'channels' => array_map(fn ($c) => $c->name, $e[0]->broadcastOn()),
        ])->values()->all();
    }

    public function test_one_signal_per_person_with_everything_that_changed_for_them(): void
    {
        $live = app(LiveUpdates::class);
        $live->users([1, 2], LiveUpdates::PROFILE);
        $live->users([2, 2], LiveUpdates::GATE);
        $live->users([1], LiveUpdates::PROFILE);

        $this->assertEqualsCanonicalizing([
            ['parts' => ['profile'], 'channels' => ['private-user.1']],
            ['parts' => ['gate', 'profile'], 'channels' => ['private-user.2']],
        ], $this->sent());

        // Sent once: the next flush has nothing
        $this->assertCount(2, $this->sent());
    }

    public function test_a_change_for_everyone_covers_the_people_too(): void
    {
        $live = app(LiveUpdates::class);
        $live->users([1], LiveUpdates::PROFILE, LiveUpdates::GATE);
        $live->everyone(LiveUpdates::PROFILE);

        $this->assertEqualsCanonicalizing([
            ['parts' => ['profile'], 'channels' => ['private-app']],
            ['parts' => ['gate'], 'channels' => ['private-user.1']],
        ], $this->sent());
    }

    public function test_many_people_go_by_hundreds_and_very_many_become_everyone(): void
    {
        app(LiveUpdates::class)->users(range(1, 250), LiveUpdates::PROFILE);
        $sent = $this->sent();
        $this->assertSame([100, 100, 50], array_map(fn ($s) => count($s['channels']), $sent));

        Event::fake([AppChanged::class]);
        app(LiveUpdates::class)->users(range(1, LiveUpdates::EVERYONE_FROM), LiveUpdates::PROFILE);
        $this->assertSame([['parts' => ['profile'], 'channels' => ['private-app']]], $this->sent());
    }

    public function test_unknown_parts_are_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        app(LiveUpdates::class)->users([1], 'everything');
    }

    public function test_a_new_photo_reaches_only_that_persons_phones(): void
    {
        $andi = $this->user('Andi');
        $this->user('Budi');

        $andi->update(['avatar_path' => 'avatars/new.jpg']);
        $this->assertSame([['parts' => ['profile'], 'channels' => ["private-user.{$andi->id}"]]], $this->sent());

        // Logging in again changes nothing the app shows
        Event::fake([AppChanged::class]);
        $andi->update(['last_login_at' => now()]);
        $this->assertSame([], $this->sent());
    }

    public function test_a_finished_request_sends_what_it_collected(): void
    {
        $andi = $this->user('Andi');
        app(LiveUpdates::class)->users([$andi->id], LiveUpdates::PROFILE);

        $this->actingAs($andi, 'api')->getJson('/api/me')->assertOk();

        Event::assertDispatched(AppChanged::class, fn (AppChanged $e) => $e->userIds === [$andi->id]);
    }

    public function test_groups_and_branches_reach_their_members(): void
    {
        $branch = Branch::create(['code' => '10001', 'name' => 'KC Satu']);
        $rina = $this->user('Rina', ['branch_id' => $branch->id]);
        // Someone outside the group and the branch hears nothing
        $this->user('Budi');
        $group = Group::create(['name' => 'Uploaders']);
        $group->setPermissions([Permission::RaceUpload]);
        app(UserGroups::class)->sync($rina, [['group_id' => $group->id]], $this->admin());
        $this->assertSame([['parts' => ['profile'], 'channels' => ["private-user.{$rina->id}"]]], $this->sent());

        Event::fake([AppChanged::class]);
        $group->setPermissions([Permission::RaceUpload, Permission::PushSend]);
        $this->assertSame([["private-user.{$rina->id}"]], array_column($this->sent(), 'channels'));

        Event::fake([AppChanged::class]);
        $branch->update(['name' => 'KC Satu Baru']);
        $this->assertSame([["private-user.{$rina->id}"]], array_column($this->sent(), 'channels'));

        Event::fake([AppChanged::class]);
        $group->delete();
        $this->assertSame([["private-user.{$rina->id}"]], array_column($this->sent(), 'channels'));
    }

    public function test_the_app_lock_reaches_everyone(): void
    {
        app(AppGate::class)->save(app(AppGate::class)->settings(), $this->admin());
        $this->assertSame([['parts' => ['gate'], 'channels' => ['private-app']]], $this->sent());
    }

    private function dashboard(User ...$maintainers): Dashboard
    {
        $dashboard = Dashboard::create([
            'title' => 'Funding Harian', 'category' => 'Funding', 'active' => true, 'created_by' => 'admin@test.id',
            'embed_url' => 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz',
        ]);
        $dashboard->maintainers()->attach(array_map(fn (User $u) => $u->id, $maintainers));

        return $dashboard;
    }

    public function test_the_morning_takedown_and_each_finish_reach_the_maintainers_and_users(): void
    {
        // 06:00 WIB
        Carbon::setTestNow('2026-11-11 23:00:00');
        $keeper = $this->user('Keeper');
        $other = $this->user('Other');
        $funding = $this->dashboard($keeper, $other);
        $maintenance = app(DashboardMaintenance::class);

        $maintenance->runDailyTakedown();
        $this->assertEqualsCanonicalizing([
            ['parts' => ['dashboards'], 'channels' => ['private-app']],
            ['parts' => ['maintenance'], 'channels' => ["private-user.{$keeper->id}", "private-user.{$other->id}"]],
        ], $this->sent());

        // The first Finish only tells the other maintainer; users still wait
        Event::fake([AppChanged::class]);
        $maintenance->finish($funding, $keeper, DashboardMaintenanceLog::SOURCE_APP);
        $this->assertSame([['parts' => ['maintenance'], 'channels' => ["private-user.{$keeper->id}", "private-user.{$other->id}"]]], $this->sent());

        // The last one brings it back for everyone
        Event::fake([AppChanged::class]);
        $maintenance->finish($funding, $other, DashboardMaintenanceLog::SOURCE_APP);
        $this->assertContains(['parts' => ['dashboards'], 'channels' => ['private-app']], $this->sent());
        Carbon::setTestNow();
    }

    public function test_reports_reach_the_maintainers(): void
    {
        $keeper = $this->user('Keeper');
        $ani = $this->user('Ani');
        $funding = $this->dashboard($keeper);
        $report = DashboardReport::create(['dashboard_id' => $funding->id, 'user_id' => $ani->id, 'reason' => ReportReason::cases()[0]]);

        app(DashboardMaintenance::class)->reported($report);
        $this->assertSame([['parts' => ['maintenance'], 'channels' => ["private-user.{$keeper->id}"]]], $this->sent());

        Event::fake([AppChanged::class]);
        app(DashboardMaintenance::class)->finishReport($report, $keeper, null);
        $this->assertSame([["private-user.{$keeper->id}"]], array_column($this->sent(), 'channels'));
    }

    public function test_a_new_maintainer_sees_the_dashboard_at_once(): void
    {
        $keeper = $this->user('Keeper');
        $new = $this->user('Baru');
        $funding = $this->dashboard($keeper);

        app(DashboardMaintenance::class)->maintainersChanged($funding, [$new->id]);
        $this->assertEqualsCanonicalizing([
            ['parts' => ['dashboards', 'maintenance'], 'channels' => ["private-user.{$new->id}"]],
            ['parts' => ['maintenance'], 'channels' => ["private-user.{$keeper->id}"]],
        ], $this->sent());
    }

    public function test_admin_changes_to_dashboards_reach_everyone(): void
    {
        $funding = $this->dashboard();
        $service = app(DashboardService::class);

        $service->setActive($funding->id, false);
        $service->renameCategory('Funding', 'Dana');
        $this->assertSame([['parts' => ['dashboards'], 'channels' => ['private-app']]], $this->sent());
    }

    public function test_a_profile_change_that_moves_dashboard_filters_reloads_them(): void
    {
        $andi = $this->user('Andi');

        $andi->update(['division' => 'FPAD']);
        $this->assertSame([['parts' => ['dashboards', 'profile'], 'channels' => ["private-user.{$andi->id}"]]], $this->sent());
    }

    public function test_the_profile_tells_the_app_where_to_listen(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'mizan-key']);

        $this->actingAs($this->user('Andi'), 'api')->getJson('/api/me')->assertJsonPath('data.realtime.key', 'mizan-key');
    }

    public function test_channel_authorization(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k', 'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => '1']);
        app()->forgetInstance(BroadcastManager::class);
        Broadcast::clearResolvedInstances();
        require base_path('routes/channels.php');

        $andi = $this->user('Andi');
        $budi = $this->user('Budi');
        $auth = fn (string $channel) => $this->actingAs($andi, 'api')->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => $channel,
        ]);

        $auth("private-user.{$andi->id}")->assertOk();
        $auth("private-user.{$budi->id}")->assertForbidden();
        $auth('private-app')->assertOk();
    }
}
