<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Campaigns\Form as CampaignForm;
use App\Livewire\LoginScreen\Index;
use App\Livewire\LoginScreen\TemplateForm;
use App\Livewire\LoginScreen\ThemeForm;
use App\LoginScreen\HijriCalendar;
use App\LoginScreen\HijriDate;
use App\LoginScreen\LoginImages;
use App\LoginScreen\LoginScreen;
use App\Models\Campaign;
use App\Models\LoginTemplate;
use App\Models\LoginTheme;
use App\Models\User;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class LoginScreenTest extends TestCase
{
    use RefreshDatabase;

    private ?PromiseInterface $calendarReply = null;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        // The calendar service is down unless a test gives an answer: the local sum shows
        Http::fake(fn () => $this->calendarReply ?? Http::response(null, 503));
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function campaign(string $title, array $attrs = []): Campaign
    {
        return Campaign::create([
            'title' => $title, 'alt_text' => $title, 'banner_path' => "campaigns/$title.jpg", 'cta_label' => 'Open',
            'target' => 'race', 'audience' => ['divisions' => ['FPAD']],
            'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(20), ...$attrs,
        ]);
    }

    private function png(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        ob_start();
        imagepng($image);

        return UploadedFile::fake()->createWithContent('art.png', (string) ob_get_clean());
    }

    public function test_the_api_is_public_and_empty_without_admin_changes(): void
    {
        $this->getJson('/api/login/screen')
            ->assertOk()
            ->assertExactJson(['data' => ['themes' => [], 'banners' => [], 'hijri_offset' => 0]]);
    }

    public function test_the_api_sends_defaults_live_and_upcoming_events_and_banners(): void
    {
        Carbon::setTestNow('2027-02-01 03:00:00');
        LoginTheme::create(['preset' => 'morning', 'headline' => "Selamat\npagi.", 'background' => '#0B1F44']);
        LoginTheme::create(['preset' => 'ramadan', 'name' => 'Ramadan', 'starts_at' => '2027-02-08 17:00', 'ends_at' => '2027-03-09 17:00', 'hero_path' => 'login/hero.jpg']);
        LoginTheme::create(['preset' => 'nyepi', 'name' => 'Too far', 'starts_at' => '2027-06-01', 'ends_at' => '2027-06-02']);
        LoginTheme::create(['preset' => 'imlek', 'name' => 'Over', 'starts_at' => '2027-01-01', 'ends_at' => '2027-01-10']);
        LoginTheme::create(['preset' => 'imlek', 'name' => 'Paused', 'starts_at' => '2027-02-01', 'ends_at' => '2027-02-10', 'active' => false]);
        $this->campaign('a', ['show_on_login' => true, 'priority' => 1]);
        $this->campaign('b', ['show_on_login' => true, 'priority' => 5]);
        $this->campaign('not-ticked');
        $this->campaign('paused', ['show_on_login' => true, 'active' => false]);
        $this->campaign('over', ['show_on_login' => true, 'ends_at' => now()->subHour()]);
        app(LoginScreen::class)->saveHijriOffset(-1, null);

        $data = $this->getJson('/api/login/screen')->assertOk()->json('data');

        $this->assertSame(['morning', 'ramadan'], array_column($data['themes'], 'preset'));
        $this->assertNull($data['themes'][0]['starts_at']);
        $this->assertSame("Selamat\npagi.", $data['themes'][0]['headline']);
        $this->assertSame('/storage/login/hero.jpg', $data['themes'][1]['hero_image_url']);
        $this->assertSame('2027-02-08T17:00:00+00:00', $data['themes'][1]['starts_at']);
        // Ticked campaigns, for everyone: their audience doesn't apply before sign-in
        $this->assertSame(['/storage/campaigns/b.jpg', '/storage/campaigns/a.jpg'], array_column($data['banners'], 'image_url'));
        $this->assertSame(-1, $data['hijri_offset']);
    }

    public function test_admin_pages_are_for_admins_only(): void
    {
        $user = User::create(['name' => 'Budi', 'email' => 'budi@test.id']);
        $this->actingAs($user)->get(route('login-screen.index'))->assertForbidden();
        $this->actingAs($this->admin())->get(route('login-screen.index'))->assertOk()->assertSee('Every day')
            // Built-in templates show in the Templates box too
            ->assertSee(['Ramadan', 'Nyepi', 'Imlek', 'Built-in'])
            ->assertSee(route('login-screen.themes.create', ['preset' => 'ramadan']), false);
        $this->get(route('login-screen.themes.create'))->assertOk();
        $this->get(route('login-screen.themes.create', ['preset' => 'morning']))->assertOk()->assertSee('Morning on the login screen');
        $this->get(route('login-screen.templates.create'))->assertOk();
    }

    public function test_admin_plans_an_event_with_its_own_illustration(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ThemeForm::class)
            ->set('name', 'Ramadan 1448 H')
            ->set('art', 'ramadan')
            ->set('startsAt', '2027-02-09T00:00')
            ->set('endsAt', '2027-03-10T00:00')
            ->set('dateValue', '1 Ramadan 1448')
            ->set('background', '#0e3b43')
            ->set('hero', $this->png(1080, 1160))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('login-screen.index'));

        $theme = LoginTheme::sole();
        $this->assertTrue($theme->isEvent());
        $this->assertSame('#0E3B43', $theme->background);
        // Entered in WIB, kept in UTC
        $this->assertSame('2027-02-08 17:00:00', $theme->starts_at->format('Y-m-d H:i:s'));
        Storage::disk('public')->assertExists($theme->hero_path);
    }

    public function test_an_event_needs_dates_and_a_sensible_illustration(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ThemeForm::class)
            ->set('name', 'X')
            ->set('startsAt', '')
            ->set('endsAt', '')
            ->call('save')
            ->assertHasErrors(['startsAt', 'endsAt']);

        Livewire::test(ThemeForm::class)
            ->set('name', 'X')
            ->set('headline', "a\nb\nc\nd")
            ->call('save')
            ->assertHasErrors('headline');

        Livewire::test(ThemeForm::class)
            ->set('name', 'X')
            ->set('hero', $this->png(1600, 400))
            ->call('save')
            ->assertHasErrors('hero');

        $this->assertSame(0, LoginTheme::count());
    }

    public function test_a_time_of_day_is_changed_once_and_can_go_back_to_built_in(): void
    {
        $this->actingAs($this->admin());

        Livewire::withQueryParams(['preset' => 'night'])
            ->test(ThemeForm::class)
            ->assertSet('event', false)
            ->set('message', 'Lembur? Jangan lupa istirahat.')
            ->call('save')
            ->assertHasNoErrors();

        $theme = LoginTheme::sole();
        $this->assertFalse($theme->isEvent());

        // Opening the card again edits the same row
        Livewire::withQueryParams(['preset' => 'night'])
            ->test(ThemeForm::class)
            ->assertSet('themeId', $theme->id)
            ->assertSet('message', 'Lembur? Jangan lupa istirahat.')
            ->call('delete');

        $this->assertSame(0, LoginTheme::count());
    }

    public function test_campaigns_are_ticked_for_the_login_screen(): void
    {
        $this->actingAs($this->admin());
        $campaign = $this->campaign('race');

        Livewire::test(Index::class)->assertSee('race')->call('setOnLogin', $campaign->id, true);
        $this->assertTrue($campaign->fresh()->show_on_login);
        $this->getJson('/api/login/screen')->assertJsonCount(1, 'data.banners');

        Livewire::test(CampaignForm::class, ['id' => $campaign->id])
            ->assertSet('showOnLogin', true)
            ->set('showOnLogin', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertFalse($campaign->fresh()->show_on_login);
        $this->getJson('/api/login/screen')->assertJsonCount(0, 'data.banners');
    }

    public function test_a_template_makes_a_new_kind_of_event_without_an_app_update(): void
    {
        Carbon::setTestNow('2026-11-01 03:00:00');
        $this->actingAs($this->admin());

        Livewire::test(TemplateForm::class)
            ->set('name', 'Hari Pahlawan')
            ->set('headline', "Selamat Hari\nPahlawan.")
            ->set('message', 'Terima kasih para pahlawan.')
            ->set('background', '#7a1f1f')
            ->set('accent', '#e9b44c')
            ->set('hero', $this->png(1080, 1160))
            ->call('save')
            ->assertHasNoErrors();
        $template = LoginTemplate::sole();

        Livewire::withQueryParams(['template' => $template->id])
            ->test(ThemeForm::class)
            ->assertSet('art', 'template:'.$template->id)
            ->set('name', 'Hari Pahlawan 2026')
            ->set('startsAt', '2026-11-10T00:00')
            ->set('endsAt', '2026-11-11T00:00')
            ->set('dateLabel', 'Hari Pahlawan')
            ->set('dateValue', 'Ke-81')
            ->call('save')
            ->assertHasNoErrors();

        $theme = LoginTheme::sole();
        $this->assertSame($template->id, $theme->login_template_id);
        $this->assertSame('Hari Pahlawan', $theme->artLabel());

        $sent = $this->getJson('/api/login/screen')->json('data.themes.0');
        // "plain": the app draws only the color, with the template's image over it
        $this->assertSame('plain', $sent['preset']);
        $this->assertSame("Selamat Hari\nPahlawan.", $sent['headline']);
        $this->assertSame('#7A1F1F', $sent['background']);
        $this->assertSame('HARI PAHLAWAN', $sent['date_label']);
        $this->assertSame('Ke-81', $sent['date_value']);
        $this->assertSame(LoginImages::path($template->hero_path), $sent['hero_image_url']);

        // A template in use can't be deleted
        Livewire::test(TemplateForm::class, ['id' => $template->id])->call('delete')->assertHasErrors('delete');
        $this->assertSame(1, LoginTemplate::count());
    }

    public function test_hijri_offset_is_saved_and_shown(): void
    {
        Carbon::setTestNow('2026-11-16 03:00:00');
        $this->actingAs($this->admin());

        Livewire::test(Index::class)
            ->assertSee('5 Jumadil Akhir 1448')
            ->set('hijriOffset', 1)
            ->assertSee('6 Jumadil Akhir 1448')
            ->call('saveHijriOffset');

        $this->assertSame(1, app(LoginScreen::class)->hijriOffset());
        $this->assertSame('1 Ramadan 1448', HijriDate::format(Carbon::create(2027, 2, 9), -1));
    }

    public function test_the_hijri_date_comes_from_the_myquran_calendar(): void
    {
        $this->calendarReply = Http::response([
            'status' => true,
            'data' => ['method' => 'islamic-umalqura', 'hijr' => ['day' => 7, 'monthName' => 'Jumadilakhir', 'year' => 1448]],
        ]);
        $calendar = app(HijriCalendar::class);

        $this->assertSame('7 Jumadilakhir 1448', $calendar->format(Carbon::create(2026, 11, 17)));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'method=islamic-umalqura'));
        // Kept for the day: asked once
        $calendar->format(Carbon::create(2026, 11, 17));
        Http::assertSentCount(1);
    }

    public function test_text_color_follows_the_background(): void
    {
        $this->assertSame('#0B1F44', LoginScreen::inkOn('#F6C65B'));
        $this->assertSame('#0B1F44', LoginScreen::inkOn('#14B8BF'));
        $this->assertSame('#FFFFFF', LoginScreen::inkOn('#0E3B43'));
    }
}
