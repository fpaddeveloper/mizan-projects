<?php

namespace Tests\Feature;

use App\Activity\ActivityEvent;
use App\Enums\Role;
use App\Livewire\Activity;
use App\Models\ActivityLog;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    private function claims(User $user, string $sid): array
    {
        return ['sub' => $user->keycloak_id, 'sid' => $sid, 'azp' => 'mizan-mobile'];
    }

    public function test_app_sign_in_is_logged_once_per_keycloak_session(): void
    {
        $user = User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User, 'keycloak_id' => 'kc-1']);
        $request = Request::create('/api/me', 'GET', server: ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_USER_AGENT' => 'MizanGo/1.0']);

        ActivityLog::recordTokenSession($user, $this->claims($user, 'sid-a'), $request);
        ActivityLog::recordTokenSession($user, $this->claims($user, 'sid-a'), $request);
        ActivityLog::recordTokenSession($user->fresh(), $this->claims($user, 'sid-a'), $request);
        ActivityLog::recordTokenSession($user->fresh(), $this->claims($user, 'sid-b'), $request);

        $logins = ActivityLog::where('event', ActivityEvent::Login)->get();
        $this->assertCount(2, $logins);
        $this->assertSame('App', $logins->first()->channelLabel());
        $this->assertSame('10.0.0.5', $logins->first()->ip);
    }

    public function test_admins_filter_activity_by_dashboard_and_person(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $ani = User::create(['name' => 'Ani', 'email' => 'ani@test.id', 'role' => Role::User]);
        $budi = User::create(['name' => 'Budi', 'email' => 'budi@test.id', 'role' => Role::User]);
        $sales = Dashboard::create(['title' => 'Sales Daily', 'embed_url' => 'https://bi.test/a', 'active' => true, 'created_by' => 'admin']);
        $stock = Dashboard::create(['title' => 'Stock Level', 'embed_url' => 'https://bi.test/b', 'active' => true, 'created_by' => 'admin']);

        ActivityLog::record(ActivityEvent::DashboardOpened, $ani, attributes: ['dashboard_id' => $sales->id, 'subject' => 'Sales Daily']);
        ActivityLog::record(ActivityEvent::DashboardOpened, $budi, attributes: ['dashboard_id' => $stock->id, 'subject' => 'Stock Level']);
        ActivityLog::record(ActivityEvent::Login, $budi, attributes: ['channel' => 'mizan-mobile']);

        $this->actingAs($admin)->get('/activity')->assertOk()->assertSee('Sales Daily')->assertSee('Stock Level');

        Livewire::test(Activity::class)
            ->set('dashboard', (string) $sales->id)
            ->assertViewHas('logs', fn ($logs) => $logs->count() === 1 && $logs->first()->user_id === $ani->id)
            ->call('clearFilters')
            ->set('user', (string) $budi->id)
            ->assertViewHas('logs', fn ($logs) => $logs->count() === 2)
            ->call('setEvent', 'login')
            ->assertViewHas('logs', fn ($logs) => $logs->count() === 1);
    }

    public function test_users_cannot_open_activity(): void
    {
        $user = User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User]);

        $this->actingAs($user)->get('/activity')->assertForbidden();
    }
}
