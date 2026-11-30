<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\LoginScreen\AdminLoginLook;
use App\Models\LoginTheme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminLoginLookTest extends TestCase
{
    use RefreshDatabase;

    private function at(string $jakarta): array
    {
        return app(AdminLoginLook::class)->at(Carbon::parse($jakarta, AdminLoginLook::TIMEZONE)->utc());
    }

    public function test_the_time_of_day_in_jakarta_picks_the_look(): void
    {
        $this->assertSame('morning', $this->at('2026-11-27 07:00')['preset']);
        $this->assertSame('noon', $this->at('2026-11-27 12:00')['preset']);
        $this->assertSame('dusk', $this->at('2026-11-27 16:00')['preset']);

        $night = $this->at('2026-11-27 23:30');
        $this->assertSame('night', $night['preset']);
        $this->assertSame('#FFFFFF', $night['ink']);
        $this->assertSame('FRI 27 NOV', $night['date']);
    }

    public function test_an_event_on_now_wins_and_the_admins_default_changes_apply(): void
    {
        LoginTheme::create(['preset' => 'morning', 'headline' => "Selamat\npagi.", 'active' => true]);
        $this->assertSame("Selamat\npagi.", $this->at('2027-02-10 07:00')['headline']);

        LoginTheme::create(['preset' => 'ramadan', 'name' => 'Ramadan', 'active' => true, 'starts_at' => '2027-02-08 10:00', 'ends_at' => '2027-03-09 10:00']);
        $look = $this->at('2027-02-10 07:00');
        $this->assertSame('ramadan', $look['preset']);
        $this->assertSame("Ramadan\nMubarak.", $look['headline']);
        $this->assertSame('morning', $this->at('2027-03-10 07:00')['preset']);
    }

    public function test_the_sign_in_page_shows_the_look_and_signing_out_asks_first(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 07:00', AdminLoginLook::TIMEZONE));
        $this->get('/login')->assertOk()->assertSee('FRI 27 NOV')->assertSee('Fresh start. Make every sale count.');

        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $this->actingAs($admin)->get('/groups')->assertSee('data-confirm="Sign out of the admin console?', false);
    }
}
