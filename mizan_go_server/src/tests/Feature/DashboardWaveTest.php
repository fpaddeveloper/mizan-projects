<?php

namespace Tests\Feature;

use App\Chat\Helpdesk;
use App\Dashboard\DashboardMaintenance;
use App\Dashboard\MaintenanceAction;
use App\Enums\Role;
use App\Livewire\Dashboards\Maintenance;
use App\Models\Dashboard;
use App\Models\DashboardMaintenanceLog;
use App\Models\DashboardReport;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Every maintainer checks, then users hear once per wave about the dashboards they see. */
class DashboardWaveTest extends TestCase
{
    use RefreshDatabase;

    private DashboardMaintenance $maintenance;

    protected function setUp(): void
    {
        parent::setUp();
        $this->maintenance = app(DashboardMaintenance::class);
        // 06:00 WIB on 12 Nov
        Carbon::setTestNow('2026-11-11 23:00:00');
    }

    private function user(string $email, ?string $division = 'FPAD', Role $role = Role::User): User
    {
        return User::create(['name' => ucfirst(strtok($email, '@')), 'email' => $email, 'role' => $role, 'division' => $division]);
    }

    private function dashboard(string $title, ?string $category, User ...$maintainers): Dashboard
    {
        $dashboard = Dashboard::create([
            'title' => $title, 'category' => $category, 'active' => true, 'created_by' => 'admin@test.id',
            'embed_url' => 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz',
        ]);
        $dashboard->maintainers()->attach(array_map(fn (User $u) => $u->id, $maintainers));

        return $dashboard;
    }

    /** Shown only to users with a division. */
    private function onlyForDivisions(Dashboard $dashboard): void
    {
        $dashboard->filters()->create(['position' => 0, 'param_id' => 'df1', 'attribute' => 'DIVISION', 'unmatched' => 'HIDE']);
    }

    private function finish(Dashboard $dashboard, User $by): ?string
    {
        return $this->maintenance->finish($dashboard, $by, DashboardMaintenanceLog::SOURCE_APP);
    }

    /** @return Collection<int, PushNotification> */
    private function updates()
    {
        return PushNotification::where('kind', PushNotification::KIND_DASHBOARD_UPDATED)->orderBy('id')->get();
    }

    private function recipients(PushNotification $n): array
    {
        return DB::table('push_notification_recipients')->where('notification_id', $n->id)->orderBy('user_id')->pluck('user_id')->all();
    }

    public function test_one_dashboard_tells_users_as_soon_as_it_is_finished(): void
    {
        $keeper = $this->user('keeper@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $keeper);
        $this->maintenance->runDailyTakedown();

        $this->assertSame(DashboardMaintenance::OPENED, $this->finish($funding, $keeper));

        $sole = $this->updates()->sole();
        $this->assertSame('Dashboard sudah diupdate', $sole->title);
        $this->assertSame('“Funding Harian” di kategori Funding sudah bisa dibuka.', $sole->body);
        $this->assertSame('dashboard', $sole->target);
        $this->assertSame($funding->id, $sole->target_id);
        // The maintainer doesn't hear about their own dashboard
        $this->assertSame([$ani->id], $this->recipients($sole));
    }

    public function test_three_dashboards_tell_users_once_all_three_are_back(): void
    {
        $keeper = $this->user('keeper@test.id');
        $ani = $this->user('ani@test.id');
        $a = $this->dashboard('Funding Harian', 'Funding', $keeper);
        $b = $this->dashboard('Funding Cabang', 'Funding', $keeper);
        $c = $this->dashboard('Lending Mingguan', 'Lending', $keeper);
        $this->maintenance->runDailyTakedown();

        $this->finish($a, $keeper);
        $this->finish($b, $keeper);
        $this->assertCount(0, $this->updates());

        $this->finish($c, $keeper);
        $sole = $this->updates()->sole();
        $this->assertSame('3 Dashboard sudah diupdate', $sole->title);
        $this->assertSame('2 di Funding, 1 di Lending.', $sole->body);
        $this->assertNull($sole->target_id);
        $this->assertSame([$ani->id], $this->recipients($sole));
    }

    public function test_one_category_says_the_category(): void
    {
        $keeper = $this->user('keeper@test.id');
        $this->user('ani@test.id');
        $a = $this->dashboard('Funding Harian', 'Funding', $keeper);
        $b = $this->dashboard('Funding Cabang', 'Funding', $keeper);
        $this->maintenance->runDailyTakedown();
        $this->assertSame(2, $this->maintenance->finishAll($keeper));

        $this->assertSame('Kategori Funding sudah bisa dibuka.', $this->updates()->sole()->body);
        $this->assertFalse($a->fresh()->isDown());
        $this->assertFalse($b->fresh()->isDown());
    }

    public function test_every_maintainer_has_to_finish(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);
        $this->maintenance->runDailyTakedown();

        $this->assertSame(DashboardMaintenance::CHECKED, $this->finish($funding, $budi));
        $this->assertTrue($funding->fresh()->isDown());
        $this->assertSame(['Sari'], $this->maintenance->waitingFor($funding->fresh())->pluck('name')->all());
        $this->assertCount(0, $this->updates());
        $this->assertSame(MaintenanceAction::CHECK, DashboardMaintenanceLog::latest('id')->first()->action);

        // Users still can't open it
        $this->actingAs(User::where('email', 'ani@test.id')->first(), 'api')->getJson('/api/dashboards')
            ->assertJsonPath('0.available', false)->assertJsonPath('0.url', '');

        // Tapping again changes nothing
        $this->assertSame(DashboardMaintenance::CHECKED, $this->finish($funding, $budi));

        $this->assertSame(DashboardMaintenance::OPENED, $this->finish($funding, $sari));
        $this->assertFalse($funding->fresh()->isDown());
        $this->assertCount(1, $this->updates());
    }

    public function test_finish_all_only_checks_my_part(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $shared = $this->dashboard('Shared', 'Funding', $budi, $sari);
        $mine = $this->dashboard('Mine', 'Funding', $budi);
        $this->maintenance->runDailyTakedown();

        $this->assertSame(2, $this->maintenance->finishAll($budi));
        $this->assertTrue($shared->fresh()->isDown());
        $this->assertFalse($mine->fresh()->isDown());
        // Nothing left for Budi
        $this->assertSame(0, $this->maintenance->finishAll($budi));
    }

    public function test_users_only_wait_for_the_dashboards_they_see(): void
    {
        $keeper = $this->user('keeper@test.id');
        $ani = $this->user('ani@test.id');
        $dodi = $this->user('dodi@test.id', division: null);
        $funding = $this->dashboard('Funding Harian', 'Funding', $keeper);
        $this->onlyForDivisions($funding);
        $lending = $this->dashboard('Lending Mingguan', 'Lending', $keeper);
        $this->maintenance->runDailyTakedown();

        $this->finish($lending, $keeper);
        // Dodi doesn't see Funding, so he hears now; Ani still waits for it
        $first = $this->updates()->sole();
        $this->assertSame([$dodi->id], $this->recipients($first));
        $this->assertSame('“Lending Mingguan” di kategori Lending sudah bisa dibuka.', $first->body);

        $this->finish($funding, $keeper);
        $second = $this->updates()->last();
        $this->assertSame([$ani->id], $this->recipients($second));
        $this->assertSame('2 Dashboard sudah diupdate', $second->title);
        // Nobody hears twice
        $this->assertCount(2, $this->updates());
    }

    public function test_a_takedown_during_the_day_tells_again_after_its_finish(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);
        $this->maintenance->runDailyTakedown();
        $this->finish($funding, $budi);
        $this->finish($funding, $sari);
        $this->assertCount(1, $this->updates());

        Carbon::setTestNow('2026-11-12 05:00:00');
        $this->assertTrue($this->maintenance->takedown($funding, $budi, DashboardMaintenanceLog::SOURCE_APP, 'Wrong totals'));
        // Sari has to check it too, and hears so
        $asked = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_MAINTENANCE)->latest('id')->first();
        $this->assertSame('“Funding Harian” perlu dicek', $asked->title);
        $this->assertSame([$sari->id], $this->recipients($asked));

        $this->assertSame(DashboardMaintenance::CHECKED, $this->finish($funding, $budi));
        $this->assertSame(DashboardMaintenance::OPENED, $this->finish($funding, $sari));
        $this->assertCount(2, $this->updates());
        $this->assertSame([$ani->id], $this->recipients($this->updates()->last()));
    }

    public function test_admin_finish_brings_it_back_at_once(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $admin = $this->user('admin@test.id', role: Role::Admin);
        $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);
        $this->maintenance->runDailyTakedown();

        $this->assertSame(DashboardMaintenance::OPENED, $this->maintenance->finish($funding, $admin, DashboardMaintenanceLog::SOURCE_ADMIN));
        $this->assertFalse($funding->fresh()->isDown());
        $this->assertCount(1, $this->updates());
    }

    public function test_a_maintainer_who_leaves_is_no_longer_waited_for(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $admin = $this->user('admin@test.id', role: Role::Admin);
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);
        $mine = $this->dashboard('Mine', 'Funding', $budi);
        $this->maintenance->runDailyTakedown();
        $this->finish($funding, $budi);

        // Sari is deactivated: the next scheduled run brings it back
        $sari->update(['is_active' => false]);
        $this->assertSame(1, $this->maintenance->settle());
        $this->assertFalse($funding->fresh()->isDown());
        // Mine still waits for Budi
        $this->assertTrue($mine->fresh()->isDown());

        // Removing the only one left waited for brings it back right away
        Carbon::setTestNow('2026-11-12 23:00:00');
        $this->maintenance->runDailyTakedown();
        $mine->maintainers()->attach($sari->id);
        $sari->update(['is_active' => true]);
        Livewire::actingAs($admin)->test(Maintenance::class)->call('manage', $mine->id)->call('removeMaintainer', $budi->id);
        $this->assertFalse($mine->fresh()->isDown());
    }

    public function test_a_dashboard_taken_down_with_no_maintainer_stays_down(): void
    {
        $admin = $this->user('admin@test.id', role: Role::Admin);
        $alone = $this->dashboard('Alone', 'Funding');
        $this->maintenance->takedown($alone, $admin, DashboardMaintenanceLog::SOURCE_ADMIN);

        $this->assertSame(0, $this->maintenance->settle());
        $this->assertTrue($alone->fresh()->isDown());
    }

    public function test_maintainers_see_reports_and_take_the_dashboard_down(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);

        $this->actingAs($ani, 'api')->postJson("/api/dashboards/{$funding->id}/reports", ['reason' => 'data_wrong', 'note' => 'Bogor is zero'])
            ->assertCreated();
        $report = DashboardReport::sole();

        $told = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_REPORT)->sole();
        $this->assertSame('Laporan untuk “Funding Harian”', $told->title);
        $this->assertSame('Data terlihat salah: Bogor is zero', $told->body);
        $this->assertSame('maintenance', $told->target);
        $this->assertSame([$budi->id, $sari->id], $this->recipients($told));

        $this->actingAs($budi, 'api')->getJson('/api/maintenance/dashboards')
            ->assertJsonPath('reports.0.id', $report->id)
            ->assertJsonPath('reports.0.dashboardTitle', 'Funding Harian')
            ->assertJsonPath('reports.0.reason', 'data_wrong')
            ->assertJsonPath('reports.0.reporter', 'Ani')
            ->assertJsonPath('reports.0.waiting', false);

        $this->actingAs($budi, 'api')->postJson("/api/maintenance/reports/{$report->id}/takedown", ['note' => 'Fixing totals'])
            ->assertOk()->assertJsonPath('reports.0.waiting', true)
            ->assertJsonPath('dashboards.0.available', false)
            ->assertJsonPath('dashboards.0.checks', [
                ['name' => 'Budi', 'checked' => false, 'me' => true],
                ['name' => 'Sari', 'checked' => false, 'me' => false],
            ]);

        $this->actingAs($budi, 'api')->postJson("/api/maintenance/dashboards/{$funding->id}/finish")
            ->assertOk()->assertJsonPath('result', 'checked')
            ->assertJsonPath('dashboards.0.checks.0.checked', true);
        $this->assertNull($report->fresh()->resolved_at);

        $this->actingAs($sari, 'api')->postJson("/api/maintenance/dashboards/{$funding->id}/finish")
            ->assertOk()->assertJsonPath('result', 'opened')->assertJsonPath('reports', []);

        $fresh = $report->fresh();
        $this->assertNotNull($fresh->resolved_at);
        $this->assertSame('fixed', $fresh->outcome);
        $this->assertSame($sari->id, $fresh->resolved_by);
        $reply = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_REPORT)->latest('id')->first();
        $this->assertSame('Laporan kamu sudah ditindaklanjuti', $reply->title);
        $this->assertSame([$ani->id], $this->recipients($reply));
        // And the users who see it hear it is back, the reporter among them
        $this->assertSame([$ani->id], $this->recipients($this->updates()->sole()));
    }

    public function test_finish_closes_the_report_with_a_last_word_for_the_reporter(): void
    {
        $budi = $this->user('budi@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi);
        $report = DashboardReport::create(['dashboard_id' => $funding->id, 'user_id' => $ani->id, 'reason' => 'not_loading']);

        $this->actingAs($budi, 'api')->postJson("/api/maintenance/reports/{$report->id}/finish", ['note' => 'Sudah normal lagi, coba buka ulang.'])
            ->assertOk()->assertJsonPath('reports', []);

        $fresh = $report->fresh();
        $this->assertSame('done', $fresh->outcome);
        $this->assertSame($budi->id, $fresh->resolved_by);
        $this->assertTrue($fresh->replies()->sole()->closing);
        $this->assertFalse($funding->fresh()->isDown());
        $push = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_REPORT)->sole();
        $this->assertSame('Laporan kamu sudah selesai', $push->title);
        $this->assertSame('Sudah normal lagi, coba buka ulang.', $push->body);
        $this->assertSame([$ani->id], $this->recipients($push));

        // Twice does nothing
        $this->actingAs($budi, 'api')->postJson("/api/maintenance/reports/{$report->id}/finish")->assertNotFound();
    }

    public function test_follow_ups_reach_the_reporter_each_time_and_keep_the_report_open(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);
        $report = DashboardReport::create(['dashboard_id' => $funding->id, 'user_id' => $ani->id, 'reason' => 'data_wrong']);

        $this->actingAs($budi, 'api')->postJson("/api/maintenance/reports/{$report->id}/replies", ['body' => 'Sedang kami cek ke tim data.'])->assertOk();
        $this->actingAs($sari, 'api')->postJson("/api/maintenance/reports/{$report->id}/replies", ['body' => 'Sumbernya telat update, besok pagi beres.'])
            ->assertOk()
            ->assertJsonPath('reports.0.id', $report->id)
            ->assertJsonPath('reports.0.replies.0.name', 'Budi')
            ->assertJsonPath('reports.0.replies.0.me', false)
            ->assertJsonPath('reports.0.replies.1.body', 'Sumbernya telat update, besok pagi beres.')
            ->assertJsonPath('reports.0.replies.1.me', true);
        $this->actingAs($budi, 'api')->postJson("/api/maintenance/reports/{$report->id}/replies", ['body' => ''])->assertUnprocessable();

        $this->assertNull($report->fresh()->resolved_at);
        $pushes = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_REPORT)->orderBy('id')->get();
        $this->assertSame(['Sedang kami cek ke tim data.', 'Sumbernya telat update, besok pagi beres.'], $pushes->pluck('body')->all());
        $this->assertSame('Tindak lanjut laporan kamu', $pushes->first()->title);
        $this->assertSame([$ani->id], $this->recipients($pushes->last()));
    }

    public function test_the_helpdesk_handles_every_report_like_a_maintainer(): void
    {
        $budi = $this->user('budi@test.id');
        $desk = $this->user('desk@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi);
        app(Helpdesk::class)->setPerson($desk, $this->user('admin@test.id', role: Role::Admin));
        app()->forgetScopedInstances();

        $this->actingAs($ani, 'api')->postJson("/api/dashboards/{$funding->id}/reports", ['reason' => 'data_wrong'])->assertCreated();
        $report = DashboardReport::sole();
        $told = PushNotification::where('kind', PushNotification::KIND_DASHBOARD_REPORT)->sole();
        $this->assertSame([$budi->id, $desk->id], $this->recipients($told));

        $this->actingAs($desk, 'api')->getJson('/api/maintenance/dashboards')
            ->assertJsonPath('helpdesk', true)
            ->assertJsonPath('dashboards', [])
            ->assertJsonPath('reports.0.id', $report->id)
            ->assertJsonPath('reports.0.canTakedown', true);
        $this->actingAs($desk, 'api')->postJson("/api/maintenance/reports/{$report->id}/replies", ['body' => 'Kami cek ya'])->assertOk();

        // Taken down by the helpdesk, it still waits for its maintainer
        $this->actingAs($desk, 'api')->postJson("/api/maintenance/reports/{$report->id}/takedown")->assertOk()
            ->assertJsonPath('reports.0.waiting', true);
        $this->assertTrue($funding->fresh()->isDown());
        $this->assertSame([$budi->id], app(DashboardMaintenance::class)->waitingFor($funding->fresh())->pluck('id')->all());
        $this->actingAs($desk, 'api')->postJson("/api/maintenance/dashboards/{$funding->id}/finish")->assertNotFound();

        $this->actingAs($desk, 'api')->postJson("/api/maintenance/reports/{$report->id}/finish")->assertOk()->assertJsonPath('reports', []);
        $this->assertSame('done', $report->fresh()->outcome);
    }

    public function test_the_helpdesk_cannot_take_down_a_dashboard_nobody_maintains(): void
    {
        $desk = $this->user('desk@test.id');
        $ani = $this->user('ani@test.id');
        $orphan = $this->dashboard('Orphan', 'Funding');
        app(Helpdesk::class)->setPerson($desk, $this->user('admin@test.id', role: Role::Admin));
        app()->forgetScopedInstances();
        $report = DashboardReport::create(['dashboard_id' => $orphan->id, 'user_id' => $ani->id, 'reason' => 'other']);

        $this->actingAs($desk, 'api')->getJson('/api/maintenance/dashboards')->assertJsonPath('reports.0.canTakedown', false);
        $this->actingAs($desk, 'api')->postJson("/api/maintenance/reports/{$report->id}/takedown")->assertStatus(422);
        $this->assertFalse($orphan->fresh()->isDown());
    }

    public function test_a_report_while_the_dashboard_is_down_goes_along_with_it(): void
    {
        $budi = $this->user('budi@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi);
        $this->maintenance->runDailyTakedown();

        $this->actingAs($ani, 'api')->postJson("/api/dashboards/{$funding->id}/reports", ['reason' => 'data_wrong'])->assertCreated();
        $report = DashboardReport::sole();
        $this->assertSame($funding->fresh()->wave_id, $report->wave_id);

        // Taking it down again does nothing: it is already down
        $this->actingAs($budi, 'api')->postJson("/api/maintenance/reports/{$report->id}/takedown")->assertOk();
        $this->assertSame(1, DB::table('dashboard_waves')->count());

        $this->finish($funding, $budi);
        $this->assertSame('fixed', $report->fresh()->outcome);
    }

    public function test_only_maintainers_of_the_dashboard_handle_its_reports(): void
    {
        $budi = $this->user('budi@test.id');
        $other = $this->user('other@test.id');
        $ani = $this->user('ani@test.id');
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi);
        $this->dashboard('Other', 'Funding', $other);
        $report = DashboardReport::create(['dashboard_id' => $funding->id, 'user_id' => $ani->id, 'reason' => 'other']);

        $this->actingAs($other, 'api')->postJson("/api/maintenance/reports/{$report->id}/finish")->assertNotFound();
        $this->actingAs($other, 'api')->postJson("/api/maintenance/reports/{$report->id}/replies", ['body' => 'Hi'])->assertNotFound();
        $this->actingAs($other, 'api')->getJson("/api/maintenance/reports/{$report->id}/photo")->assertNotFound();
        $this->actingAs($other, 'api')->getJson('/api/maintenance/dashboards')->assertJsonPath('reports', []);
        $this->assertNull($report->fresh()->resolved_at);
    }

    public function test_admin_page_shows_who_checked(): void
    {
        $budi = $this->user('budi@test.id');
        $sari = $this->user('sari@test.id');
        $admin = $this->user('admin@test.id', role: Role::Admin);
        $funding = $this->dashboard('Funding Harian', 'Funding', $budi, $sari);
        $this->maintenance->runDailyTakedown();
        $this->finish($funding, $budi);

        Livewire::actingAs($admin)->test(Maintenance::class)
            ->assertSee('✓ checked')
            ->assertSee('to check');
    }

    public function test_admin_page_groups_dashboards_by_category_and_filters_them(): void
    {
        $budi = $this->user('budi@test.id');
        $admin = $this->user('admin@test.id', role: Role::Admin);
        $this->dashboard('Funding Harian', 'Funding', $budi);
        $this->dashboard('Financing Bulanan', 'Financing');
        $this->dashboard('Lain-lain', null);

        Livewire::actingAs($admin)->test(Maintenance::class)
            ->assertSeeInOrder(['Financing', 'Financing Bulanan', 'Funding', 'Funding Harian', 'Uncategorized', 'Lain-lain'])
            ->set('category', 'Funding')
            ->assertSee('Funding Harian')
            ->assertDontSee('Financing Bulanan')
            ->set('category', '')
            ->set('search', 'budi')
            ->assertSee('Funding Harian')
            ->assertDontSee('Lain-lain');
    }
}
