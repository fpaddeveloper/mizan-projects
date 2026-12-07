<?php

namespace Tests\Feature;

use App\Chat\Push\FcmClient;
use App\Enums\Role;
use App\Jobs\SendReminderPush;
use App\Livewire\Notifications\ReminderForm;
use App\Livewire\Notifications\Reminders as RemindersPage;
use App\Models\DeviceToken;
use App\Models\PushReminder;
use App\Models\SalesPerson;
use App\Models\User;
use App\Push\Reminders;
use App\Push\ReminderText;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PushReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // The migration adds a few to start with
        PushReminder::query()->delete();
    }

    private function user(string $name, array $attrs = []): User
    {
        return User::create(['name' => $name, 'email' => Str::lower(Str::slug($name)).'@test.id', ...$attrs]);
    }

    private function reminder(array $attrs = []): PushReminder
    {
        return PushReminder::create([
            'title' => 'Selamat pagi, {name}', 'body' => 'Cek dashboard.', 'target' => 'dashboard',
            'send_time' => '08:00', 'days' => [1, 2, 3, 4, 5], 'audience' => ['everyone' => true], ...$attrs,
        ]);
    }

    /** People in one role's race, best first, with today's acquisition. */
    private function race(array $people, string $role = 'RM'): void
    {
        foreach ($people as $code => [$name, $volume]) {
            SalesPerson::create(['marketing_name' => (string) $code, 'sales_name' => $name, 'kode_jabatan' => $role]);
            DB::table('sales_volumes')->insert(['metric' => 'acquisition', 'marketing_name' => (string) $code, 'date' => '2026-10-31', 'volume' => $volume]);
        }
    }

    // Monday 23 Nov 2026 at $time WIB
    private function monday(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("2026-11-23 {$time}", 'Asia/Jakarta');
    }

    public function test_due_only_on_its_days_from_its_time_and_once_a_day(): void
    {
        $r = $this->reminder();

        $this->assertFalse($r->dueAt($this->monday('07:59')));
        $this->assertTrue($r->dueAt($this->monday('08:00')));
        $this->assertTrue($r->dueAt($this->monday('08:29')));
        $this->assertFalse($r->dueAt($this->monday('08:30')), 'Too late after a server outage');
        $this->assertFalse($r->dueAt($this->monday('08:00')->subDays(2)), 'Saturday is not one of its days');
        $this->assertTrue($r->dueAt($this->monday('08:00')->addDays(4)), 'Friday is');
    }

    public function test_send_due_queues_each_reminder_once(): void
    {
        Queue::fake();
        $andi = $this->user('Andi');
        $this->user('Budi', ['is_active' => false]);
        $this->reminder();
        $this->reminder(['send_time' => '13:00']);
        $this->reminder(['active' => false]);

        $this->assertSame(1, app(Reminders::class)->sendDue($this->monday('08:05')));
        $this->assertSame(0, app(Reminders::class)->sendDue($this->monday('08:06')));

        Queue::assertPushed(SendReminderPush::class, 1);
        Queue::assertPushed(SendReminderPush::class, fn (SendReminderPush $job) => $job->userIds === [$andi->id]
            // Rings until half an hour after 08:00 WIB, like the window it is sent in
            && $job->expiresAt === $this->monday('08:30')->getTimestamp());
    }

    public function test_words_are_filled_from_the_race_of_the_persons_role(): void
    {
        $this->race(['1' => ['Siti Nurhaliza', 50_000_000], '2' => ['Andi Wijaya', 20_000_000], '3' => ['Budi', 20_000_000], '4' => ['Citra', 5_000_000]]);
        $text = app(ReminderText::class);
        $budi = $this->user('Budi Santoso', ['marketing_name' => '3']);

        $this->assertSame(
            ['Kamu peringkat 3, Budi', 'Siti Nurhaliza memimpin. Rp 30 jt lagi untuk naik.'],
            $text->render('Kamu peringkat {rank}, {name}', '{top_name} memimpin. {gap} lagi untuk naik.', $budi),
            'The gap is to the nearest person with more, not to Andi who has the same',
        );
        $this->assertNull($text->render('{gap} lagi', '', $this->user('Siti', ['marketing_name' => '1'])), '#1 has no one to pass');
        $this->assertNull($text->render('Peringkat {rank}', '', $this->user('Dewi')), 'Not in the race');
        $this->assertSame(['Halo Dewi', 'Cek dashboard.'], $text->render('Halo {name}', 'Cek dashboard.', $this->user('Dewi Lestari')));
    }

    public function test_rupiah_reads_short(): void
    {
        $this->assertSame('Rp 850 rb', ReminderText::rupiah(850_000));
        $this->assertSame('Rp 2 jt', ReminderText::rupiah(2_000_000));
        $this->assertSame('Rp 12,5 jt', ReminderText::rupiah(12_500_000));
        $this->assertSame('Rp 150 jt', ReminderText::rupiah(150_000_000));
        $this->assertSame('Rp 1,2 M', ReminderText::rupiah(1_234_000_000));
    }

    public function test_iphones_get_the_next_week_filled_for_them(): void
    {
        $andi = $this->user('Andi Wijaya');
        $this->reminder();
        $this->reminder(['title' => 'Peringkat {rank}', 'send_time' => '13:00']);
        $this->reminder(['audience' => ['users' => [999]], 'title' => 'Not for Andi']);

        $items = app(Reminders::class)->forUser($andi, $this->monday('09:00'));

        $this->assertCount(1, $items, 'Not in the race, not in the audience');
        $this->assertSame('Selamat pagi, Andi', $items[0]['title']);
        $this->assertSame('dashboard', $items[0]['target']);
        // Tue–Fri this week and next Monday, 08:00 WIB = 01:00 UTC; today's has passed
        $this->assertSame(
            ['2026-11-24T01:00:00Z', '2026-11-25T01:00:00Z', '2026-11-26T01:00:00Z', '2026-11-27T01:00:00Z', '2026-11-30T01:00:00Z'],
            $items[0]['at'],
        );
    }

    public function test_at_most_so_many_are_booked_soonest_first(): void
    {
        $andi = $this->user('Andi');
        foreach (range(6, 11) as $hour) {
            $this->reminder(['send_time' => sprintf('%02d:00', $hour), 'days' => [1, 2, 3, 4, 5, 6, 7]]);
        }

        $items = app(Reminders::class)->forUser($andi, $this->monday('00:30'));

        $times = collect($items)->flatMap(fn (array $i) => $i['at'])->sort()->values();
        $this->assertCount(Reminders::MAX_BOOKED, $times);
        // Monday 06:00 WIB
        $this->assertSame('2026-11-22T23:00:00Z', $times->first());
    }

    public function test_the_api_lists_them_for_the_signed_in_person(): void
    {
        $andi = $this->user('Andi');
        $this->reminder();

        $this->actingAs($andi, 'api')->getJson('/api/reminders')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Selamat pagi, Andi')
            ->assertJsonPath('data.0.target', 'dashboard');
    }

    public function test_the_push_goes_to_every_phone_with_a_token_with_each_persons_words_until_it_expires(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $path = tempnam(sys_get_temp_dir(), 'sa');
        file_put_contents($path, json_encode(['project_id' => 'mizan-test', 'client_email' => 'push@mizan-test.iam', 'private_key' => $pem]));
        $this->app->instance(FcmClient::class, new FcmClient($path));
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at']),
            'fcm.googleapis.com/*' => Http::response(['name' => 'ok']),
        ]);
        $andi = $this->user('Andi Wijaya');
        $budi = $this->user('Budi');
        DeviceToken::create(['user_id' => $andi->id, 'token' => 'andi-android', 'platform' => 'android']);
        DeviceToken::create(['user_id' => $budi->id, 'token' => 'budi-iphone', 'platform' => 'ios']);
        $r = $this->reminder();

        $until = time() + 1200;

        (new SendReminderPush($r->id, [$andi->id, $budi->id], $until))->handle(app(FcmClient::class), app(Reminders::class), app(ReminderText::class));

        Http::assertSent(fn (Request $req) => str_contains($req->url(), 'fcm.googleapis.com')
            && $req['message']['token'] === 'andi-android'
            && $req['message']['notification']['title'] === 'Selamat pagi, Andi'
            && $req['message']['data'] === ['type' => 'reminder', 'target' => 'dashboard']
            && (int) rtrim($req['message']['android']['ttl'], 's') > 1100);
        // An iPhone has a token only once Apple push is set up; then it gets the reminder like Android
        Http::assertSent(fn (Request $req) => str_contains($req->url(), 'fcm.googleapis.com')
            && $req['message']['token'] === 'budi-iphone'
            && $req['message']['notification']['title'] === 'Selamat pagi, Budi'
            && $req['message']['apns']['headers']['apns-expiration'] === (string) $until);

        // Too late: a phone that was off doesn't ring for it, and nothing is sent at all
        $sent = Http::recorded()->count();
        (new SendReminderPush($r->id, [$andi->id], time() - 1))->handle(app(FcmClient::class), app(Reminders::class), app(ReminderText::class));
        $this->assertSame($sent, Http::recorded()->count());
        @unlink($path);
    }

    public function test_admins_write_and_switch_reminders(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $this->actingAs($admin);

        Livewire::test(ReminderForm::class)
            ->set('title', 'Cek ranking')
            ->set('body', '{top_name} memimpin.')
            ->set('target', 'race')
            ->set('sendTime', '10:30')
            ->set('days', ['1', '3', '5'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('notifications.reminders'));

        $r = PushReminder::sole();
        $this->assertSame(['10:30', [1, 3, 5], 'race', true], [$r->send_time, $r->days, $r->target, $r->audienceOf()->everyone]);
        $this->assertSame('Mon, Wed, Fri', $r->daysLabel());

        Livewire::test(ReminderForm::class)->set('title', 'x')->set('body', 'y')->set('days', [])->call('save')->assertHasErrors('days');

        Livewire::test(RemindersPage::class)->call('toggle', $r->id);
        $this->assertFalse($r->fresh()->active);
        $this->get(route('notifications.reminders'))->assertOk()->assertSee('Cek ranking');
        $this->get(route('notifications.reminders.edit', $r->id))->assertOk();
    }
}
