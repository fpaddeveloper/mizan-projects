<?php

namespace Tests\Feature;

use App\Activity\ActivityEvent;
use App\Enums\Role;
use App\Livewire\Dashboard as Home;
use App\Models\ActivityLog;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_counts_dashboard_visits_by_wib_day(): void
    {
        $this->travelTo('2026-11-13 10:00:00'); // 17:00 WIB
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $ani = User::create(['name' => 'Ani', 'email' => 'ani@test.id', 'role' => Role::User]);
        $sales = Dashboard::create(['title' => 'Sales Daily', 'embed_url' => 'https://bi.test/a', 'active' => true, 'created_by' => 'admin']);

        $open = fn (string $at, User $u) => ActivityLog::create(['user_id' => $u->id, 'event' => ActivityEvent::DashboardOpened, 'dashboard_id' => $sales->id, 'subject' => 'Sales Daily'])
            ->forceFill(['created_at' => $at])->save();
        $open('2026-11-12 18:00:00', $ani); // 01:00 WIB on the 13th: counts as today
        $open('2026-11-13 09:00:00', $admin);
        $open('2026-11-12 10:00:00', $ani); // yesterday
        $open('2026-11-01 10:00:00', $ani); // 7 days before the week: the comparison

        $this->actingAs($admin);
        Livewire::test(Home::class)
            // Ani's 01:00 WIB open counts for today, yesterday's doesn't
            ->assertViewHas('visits', fn ($v) => $v['week'] === 3 && $v['viewers'] === 2 && $v['change'] === 200 && $v['activeToday'] === 2)
            ->assertSee('Dashboards live')
            ->assertDontSee('Who opened what')
            ->assertDontSee('Dashboard visits per day');
    }
}
