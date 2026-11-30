<?php

namespace Tests\Feature;

use App\Dashboard\ReportReason;
use App\Enums\Role;
use App\Livewire\Dashboards\Reports;
use App\Models\Dashboard;
use App\Models\DashboardReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    private function dashboard(bool $active = true): Dashboard
    {
        return Dashboard::create([
            'title' => 'Funding Overview', 'category' => 'Funding', 'active' => $active, 'created_by' => 'admin@test.id',
            'embed_url' => 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz',
        ]);
    }

    private function user(Role $role = Role::User, string $email = 'sales@test.id'): User
    {
        return User::create(['name' => 'Sales', 'email' => $email, 'role' => $role]);
    }

    public function test_user_reports_a_dashboard(): void
    {
        $dashboard = $this->dashboard();
        $user = $this->user();

        $this->actingAs($user, 'api')->postJson("/api/dashboards/{$dashboard->id}/reports", [
            'reason' => 'data_wrong',
            'note' => '  Funding for Bogor is zero  ',
            'selections' => ['branch' => 'Bogor'],
        ])->assertCreated()->assertJsonStructure(['id']);

        $report = DashboardReport::sole();
        $this->assertSame(ReportReason::DATA_WRONG, $report->reason);
        $this->assertSame('Funding for Bogor is zero', $report->note);
        $this->assertSame(['branch' => 'Bogor'], $report->selections);
        $this->assertSame($user->id, $report->user_id);
        $this->assertNull($report->resolved_at);
    }

    public function test_note_is_optional_and_reason_must_be_known(): void
    {
        $dashboard = $this->dashboard();
        $user = $this->user();

        $this->actingAs($user, 'api')->postJson("/api/dashboards/{$dashboard->id}/reports", ['reason' => 'not_loading'])
            ->assertCreated();
        $this->actingAs($user, 'api')->postJson("/api/dashboards/{$dashboard->id}/reports", ['reason' => 'boring'])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->actingAs($user, 'api')->postJson("/api/dashboards/{$dashboard->id}/reports", ['reason' => 'other', 'note' => str_repeat('x', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors('note');

        $this->assertNull(DashboardReport::sole()->note);
    }

    public function test_hidden_or_missing_dashboard_cannot_be_reported(): void
    {
        $hidden = $this->dashboard(active: false);
        $user = $this->user();

        $this->actingAs($user, 'api')->postJson("/api/dashboards/{$hidden->id}/reports", ['reason' => 'other'])->assertNotFound();
        $this->actingAs($user, 'api')->postJson('/api/dashboards/999/reports', ['reason' => 'other'])->assertNotFound();
        $this->assertSame(0, DashboardReport::count());
    }

    public function test_signed_out_request_is_refused(): void
    {
        $dashboard = $this->dashboard();

        $this->postJson("/api/dashboards/{$dashboard->id}/reports", ['reason' => 'other'])->assertUnauthorized();
    }

    public function test_admin_sees_open_reports_and_resolves_them(): void
    {
        $dashboard = $this->dashboard();
        $reporter = $this->user();
        $report = DashboardReport::create([
            'dashboard_id' => $dashboard->id, 'user_id' => $reporter->id, 'reason' => 'not_loading', 'note' => 'Blank page',
        ]);
        $admin = $this->user(Role::Admin, 'admin@test.id');

        $this->actingAs($admin)->get('/dashboards/reports')->assertOk()
            ->assertSee('Funding Overview')->assertSee("Doesn't load")->assertSee('Blank page');
        $this->actingAs($admin)->get('/dashboards')->assertOk()->assertSee('Reports');

        Livewire::actingAs($admin)->test(Reports::class)
            ->call('resolve', $report->id)
            ->assertSee('No open reports');

        $report->refresh();
        $this->assertNotNull($report->resolved_at);
        $this->assertSame($admin->id, $report->resolved_by);

        Livewire::actingAs($admin)->test(Reports::class)
            ->call('setTab', 'resolved')->assertSee('Blank page')
            ->call('reopen', $report->id);
        $this->assertNull($report->fresh()->resolved_at);
    }

    public function test_regular_user_cannot_open_the_admin_page(): void
    {
        $this->actingAs($this->user())->get('/dashboards/reports')->assertForbidden();
    }
}
