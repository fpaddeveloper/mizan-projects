<?php

namespace Tests\Feature;

use App\AppGate\AppGate;
use App\Enums\Role;
use App\Livewire\AppLock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AppGateTest extends TestCase
{
    use RefreshDatabase;

    private function configure(array $maintenance = [], array $android = []): void
    {
        app(AppGate::class)->save([
            'maintenance' => $maintenance + ['active' => false, 'message' => null, 'ends_at' => null, 'allow_admins' => true],
            'update_message' => 'New things inside.',
            'platforms' => ['android' => $android + ['min_version' => null, 'latest_version' => null, 'store_url' => null], 'ios' => ['min_version' => null, 'latest_version' => null, 'store_url' => null]],
        ], null);
    }

    public function test_status_says_open_when_nothing_is_set(): void
    {
        $this->getJson('/api/app/status?platform=android&version=1.0.0')
            ->assertOk()->assertJson(['locked' => false, 'reason' => null, 'update' => ['required' => false, 'recommended' => false]]);
    }

    public function test_old_versions_must_update_and_newer_ones_are_only_offered(): void
    {
        $this->configure(android: ['min_version' => '1.2', 'latest_version' => '1.4.0', 'store_url' => 'https://play.google.com/store/apps/details?id=com.mizan.go']);

        $this->getJson('/api/app/status?platform=android&version=1.1.9+20')
            ->assertJson(['locked' => true, 'reason' => 'update_required', 'update' => ['required' => true, 'current_version' => '1.1.9', 'store_url' => 'https://play.google.com/store/apps/details?id=com.mizan.go']]);
        $this->getJson('/api/app/status?platform=android&version=1.3.0')
            ->assertJson(['locked' => false, 'update' => ['required' => false, 'recommended' => true, 'message' => 'New things inside.']]);
        $this->getJson('/api/app/status?platform=ios&version=1.0.0')->assertJson(['locked' => false]);
    }

    public function test_api_refuses_locked_apps_but_lets_admins_in_during_maintenance(): void
    {
        $user = User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User]);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $this->configure(['active' => true, 'message' => 'Back at noon'], ['min_version' => '2.0', 'store_url' => 'https://play.google.com/x']);

        $this->actingAs($user, 'api')->getJson('/api/me')
            ->assertStatus(503)->assertJson(['code' => 'maintenance', 'detail' => 'Back at noon']);
        $this->actingAs($admin, 'api')->getJson('/api/me')->assertOk();

        $this->configure(android: ['min_version' => '2.0', 'store_url' => 'https://play.google.com/x']);
        $this->actingAs($user, 'api')->getJson('/api/me', ['X-App-Platform' => 'android', 'X-App-Version' => '1.9.0'])
            ->assertStatus(426)->assertJson(['code' => 'update_required']);
        $this->actingAs($user, 'api')->getJson('/api/me', ['X-App-Platform' => 'android', 'X-App-Version' => '2.0.1'])->assertOk();
    }

    public function test_admins_turn_maintenance_on_with_a_wib_end_time(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        Livewire::actingAs($admin)->test(AppLock::class)
            ->set('maintenance', true)
            ->set('maintenanceMessage', 'Upgrading servers')
            ->set('endsAt', '2026-11-14T12:00')
            ->set('platforms.android.min_version', '1.3')
            ->set('platforms.android.latest_version', '1.2')
            ->set('platforms.android.store_url', 'https://play.google.com/x')
            ->call('save')
            ->assertHasErrors('platforms.android.latest_version')
            ->set('platforms.android.latest_version', '1.5')
            ->call('save')
            ->assertHasNoErrors();

        $status = app(AppGate::class)->status('android', '1.0', null);
        $this->assertTrue($status['locked']);
        $this->assertSame('2026-11-14T05:00:00+00:00', $status['maintenance']['ends_at']);
        $this->assertSame('1.3', app(AppGate::class)->settings()['platforms']['android']['min_version']);
    }

    public function test_a_version_needs_a_store_link(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        Livewire::actingAs($admin)->test(AppLock::class)
            ->set('platforms.ios.min_version', '1.0')
            ->call('save')
            ->assertHasErrors('platforms.ios.store_url');
    }

    public function test_the_update_link_may_be_any_https_link(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $page = Livewire::actingAs($admin)->test(AppLock::class)->set('platforms.ios.min_version', '1.0');

        $page->set('platforms.ios.store_url', 'http://intranet.megasyariah.test/mizan')->call('save')->assertHasErrors('platforms.ios.store_url');
        $page->set('platforms.ios.store_url', 'https://intranet.megasyariah.test/mizan/download')->call('save')->assertHasNoErrors();
        $this->assertSame('https://intranet.megasyariah.test/mizan/download', app(AppGate::class)->settings()['platforms']['ios']['store_url']);
    }
}
