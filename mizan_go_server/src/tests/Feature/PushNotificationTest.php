<?php

namespace Tests\Feature;

use App\Chat\Push\FcmClient;
use App\Enums\Role;
use App\Jobs\SendPushNotification;
use App\Livewire\Notifications\Form;
use App\Livewire\Notifications\Index;
use App\Models\Branch;
use App\Models\Dashboard;
use App\Models\DeviceToken;
use App\Models\PushNotification;
use App\Models\User;
use App\Push\Audience;
use App\Push\PushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://lookerstudio.google.com/embed/reporting/abc/page/p1';

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake([SendPushNotification::class]);
    }

    private function user(string $name, array $attrs = []): User
    {
        return User::create(['name' => $name, 'email' => Str::lower(Str::slug($name)).'@test.id', ...$attrs]);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function send(Audience $audience, string $title = 'Hello {name}', string $body = 'Body'): PushNotification
    {
        return app(PushNotifier::class)->create(['title' => $title, 'body' => $body], $audience, $this->admin());
    }

    public function test_audience_matches_anyone_in_any_pick_and_skips_inactive_users(): void
    {
        $branch = Branch::create(['code' => 'JKT', 'name' => 'Jakarta']);
        $fpad = $this->user('Andi', ['division' => 'FPAD']);
        $east = $this->user('Budi', ['area' => 'East']);
        $jkt = $this->user('Citra', ['branch_id' => $branch->id]);
        $named = $this->user('Dewi');
        $this->user('Eko', ['division' => 'IT']);
        $this->user('Fajar', ['division' => 'FPAD', 'is_active' => false]);

        $ids = Audience::fromArray([
            'divisions' => ['FPAD'], 'areas' => ['East'], 'branches' => [$branch->id], 'users' => [$named->id],
        ])->query()->pluck('id')->sort()->values()->all();

        $this->assertSame([$fpad->id, $east->id, $jkt->id, $named->id], $ids);
        $this->assertSame(0, Audience::fromArray([])->query()->count());
        $this->assertSame(User::where('is_active', true)->count(), Audience::fromArray(['everyone' => true])->query()->count());
    }

    public function test_sending_fills_inboxes_and_queues_pushes(): void
    {
        $andi = $this->user('Andi Wijaya', ['division' => 'FPAD']);
        $budi = $this->user('Budi', ['division' => 'FPAD']);
        $this->user('Eko', ['division' => 'IT']);

        $n = $this->send(Audience::fromArray(['divisions' => ['FPAD']]));

        $this->assertSame(PushNotification::STATUS_SENT, $n->status);
        $this->assertSame(2, $n->recipients_count);
        Queue::assertPushed(SendPushNotification::class, fn ($job) => $job->notificationId === $n->id
            && collect($job->userIds)->sort()->values()->all() === [$andi->id, $budi->id]);

        $this->actingAs($andi, 'api')->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('data.0.title', 'Hello Andi')
            ->assertJsonPath('data.0.read', false)
            ->assertJsonPath('data.0.target', 'home');
    }

    public function test_inbox_read_and_read_all(): void
    {
        $andi = $this->user('Andi');
        $this->send(Audience::people([$andi->id]), 'One');
        $this->send(Audience::people([$andi->id]), 'Two');

        $inbox = $this->actingAs($andi, 'api')->getJson('/api/notifications')->assertJsonPath('unread', 2);
        $this->assertSame('Two', $inbox->json('data.0.title'));

        $this->actingAs($andi, 'api')->postJson('/api/notifications/'.$inbox->json('data.0.id').'/read')
            ->assertOk()->assertJsonPath('unread', 1);
        $this->actingAs($andi, 'api')->postJson('/api/notifications/read-all')->assertJsonPath('unread', 0);
        $this->actingAs($andi, 'api')->getJson('/api/notifications/unread')->assertJsonPath('unread', 0);
    }

    public function test_a_phone_without_pushes_gets_what_it_missed(): void
    {
        $andi = $this->user('Andi Wijaya', ['division' => 'FPAD']);
        $this->send(Audience::fromArray(['divisions' => ['FPAD']]), 'Old news');

        // First ask: only a cursor, so a new install doesn't ring for old news
        $first = $this->actingAs($andi, 'api')->getJson('/api/notifications/missed')
            ->assertOk()->assertJsonPath('inbox', [])->assertJsonPath('chat', []);
        $cursor = $first->json('cursor');

        $this->send(Audience::fromArray(['divisions' => ['FPAD']]), 'Report done {name}');
        $read = $this->send(Audience::fromArray(['divisions' => ['FPAD']]), 'Already read');
        DB::table('push_notification_recipients')->where('notification_id', $read->id)->update(['read_at' => now()]);

        $next = $this->actingAs($andi, 'api')->getJson('/api/notifications/missed?'.http_build_query(['inbox_after' => $cursor['inbox'], 'chat_after' => $cursor['chat']]))
            ->assertOk();
        $this->assertSame(['Report done Andi'], $next->json('inbox.*.title'), 'Unread and new only, filled for them');

        $this->actingAs($andi, 'api')->getJson('/api/notifications/missed?inbox_after='.$next->json('cursor.inbox'))
            ->assertJsonPath('inbox', []);
    }

    public function test_someone_else_cannot_read_your_entries(): void
    {
        $andi = $this->user('Andi');
        $budi = $this->user('Budi');
        $this->send(Audience::people([$andi->id]));
        $entry = $this->actingAs($andi, 'api')->getJson('/api/notifications')->json('data.0.id');

        $this->actingAs($budi, 'api')->postJson("/api/notifications/$entry/read")->assertJsonPath('unread', 0);
        $this->actingAs($andi, 'api')->getJson('/api/notifications')->assertJsonPath('unread', 1);
        $this->actingAs($budi, 'api')->getJson('/api/notifications')->assertJsonCount(0, 'data');
    }

    public function test_scheduled_notification_waits_then_goes_out_or_can_be_cancelled(): void
    {
        $andi = $this->user('Andi');
        $notifier = app(PushNotifier::class);

        $later = $notifier->create(['title' => 'Later', 'body' => 'B'], Audience::people([$andi->id]), null, now()->addHour());
        $cancelled = $notifier->create(['title' => 'Never', 'body' => 'B'], Audience::people([$andi->id]), null, now()->addHour());

        $this->assertSame(PushNotification::STATUS_SCHEDULED, $later->status);
        $this->actingAs($andi, 'api')->getJson('/api/notifications')->assertJsonCount(0, 'data');
        Queue::assertNothingPushed();

        $this->assertTrue($notifier->cancel($cancelled));
        $this->travel(61)->minutes();
        $this->artisan('push:send-due')->assertSuccessful();

        $this->assertSame(PushNotification::STATUS_SENT, $later->fresh()->status);
        $this->assertSame(PushNotification::STATUS_CANCELLED, $cancelled->fresh()->status);
        $this->actingAs($andi, 'api')->getJson('/api/notifications')
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Later');
        Queue::assertPushed(SendPushNotification::class, 1);
    }

    public function test_devices_endpoint_registers_and_removes_tokens(): void
    {
        $andi = $this->user('Andi');
        $this->actingAs($andi, 'api')->postJson('/api/devices', ['token' => 'tok-1', 'platform' => 'ios'])->assertOk();
        $this->assertDatabaseHas('device_tokens', ['user_id' => $andi->id, 'token' => 'tok-1', 'platform' => 'ios']);

        $this->actingAs($andi, 'api')->deleteJson('/api/devices', ['token' => 'tok-1'])->assertNoContent();
        $this->assertSame(0, DeviceToken::count());
    }

    public function test_opening_a_dashboard_is_recorded(): void
    {
        $andi = $this->user('Andi');
        $dashboard = Dashboard::create(['title' => 'Sales', 'embed_url' => self::BASE, 'created_by' => 'admin']);
        $hidden = Dashboard::create(['title' => 'Old', 'embed_url' => self::BASE, 'created_by' => 'admin', 'active' => false]);

        $this->actingAs($andi, 'api')->postJson("/api/dashboards/{$dashboard->id}/views")->assertNoContent();
        $this->actingAs($andi, 'api')->postJson("/api/dashboards/{$hidden->id}/views")->assertNotFound();
        $this->assertDatabaseHas('activity_logs', ['event' => 'dashboard_opened', 'user_id' => $andi->id, 'dashboard_id' => $dashboard->id]);
        $this->assertDatabaseMissing('activity_logs', ['dashboard_id' => $hidden->id]);

        $this->assertDatabaseHas('dashboard_views', ['user_id' => $andi->id, 'dashboard_id' => $dashboard->id]);
        $this->assertDatabaseCount('dashboard_views', 1);
    }

    public function test_admin_pages_are_for_admins_only(): void
    {
        $this->actingAs($this->admin())->get('/notifications')->assertOk()->assertSee('Notifications');
        $this->actingAs($this->admin())->get('/notifications/new')->assertOk()->assertSee('Recipients');
        $this->actingAs($this->user('Andi'))->get('/notifications')->assertForbidden();
    }

    public function test_admin_sends_to_a_division_and_a_named_person(): void
    {
        $andi = $this->user('Andi', ['division' => 'FPAD']);
        $dewi = $this->user('Dewi', ['division' => 'IT']);
        $this->user('Eko', ['division' => 'IT']);

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Rapat')
            ->set('body', 'Jam 2 siang')
            ->set('divisions', ['FPAD'])
            ->call('addUser', $dewi->id)
            ->assertSet('userIds', [$dewi->id])
            ->call('send')
            ->assertHasNoErrors()
            ->assertRedirect(route('notifications.index'));

        $n = PushNotification::sole();
        $this->assertSame(2, $n->recipients_count);
        $this->assertEqualsCanonicalizing([$andi->id, $dewi->id], $n->recipients()->pluck('users.id')->all());
    }

    public function test_admin_must_pick_recipients_and_a_future_time(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'T')->set('body', 'B')
            ->call('send')
            ->assertHasErrors('audience');

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'T')->set('body', 'B')->set('everyone', true)
            ->set('when', 'later')->set('sendAt', now(config('push.timezone'))->subHour()->format('Y-m-d\TH:i'))
            ->call('send')
            ->assertHasErrors('sendAt');

        $this->assertSame(0, PushNotification::count());
    }

    public function test_admin_schedules_in_wib_and_cancels_from_the_history(): void
    {
        $this->user('Andi');
        $at = now(config('push.timezone'))->addDay()->setTime(9, 0);

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Besok')->set('body', 'B')->set('everyone', true)
            ->set('when', 'later')->set('sendAt', $at->format('Y-m-d\TH:i'))
            ->call('send')
            ->assertHasNoErrors();

        $n = PushNotification::sole();
        $this->assertSame(PushNotification::STATUS_SCHEDULED, $n->status);
        $this->assertTrue($n->scheduled_at->equalTo($at->copy()->utc()));

        Livewire::actingAs($this->admin())->test(Index::class)
            ->assertSee('Besok')
            ->call('cancel', $n->id);
        $this->assertSame(PushNotification::STATUS_CANCELLED, $n->fresh()->status);
    }

    public function test_tabs_group_by_sender_and_show_only_when_they_have_some(): void
    {
        $people = Audience::people([$this->user('Ani')->id]);
        $notifier = app(PushNotifier::class);
        $notifier->create(['title' => 'From admin', 'body' => 'x'], $people);
        $notifier->create(['kind' => PushNotification::KIND_DASHBOARD_UPDATED, 'title' => 'Dashboard sudah diupdate', 'body' => 'x'], $people);
        $notifier->create(['kind' => PushNotification::KIND_DASHBOARD_REPORT, 'title' => 'Laporan kamu sudah dicek', 'body' => 'x'], $people);

        $page = Livewire::actingAs($this->admin())->test(Index::class)
            ->assertSeeInOrder(['All', '3', 'Sent by admin', '1', 'Dashboard', '2'])
            ->assertDontSee('Race')
            // New ones show up without a reload
            ->assertSeeHtml('wire:poll.10s.visible');

        $page->call('setKind', 'dashboard')
            ->assertSee('Dashboard sudah diupdate')
            ->assertSee('Laporan kamu sudah dicek')
            ->assertDontSee('From admin');

        // An empty tab from a saved link shows, with nothing in it
        $page->call('setKind', 'signup')->assertSee('Sign-up')->assertDontSee('From admin');
    }

    public function test_test_send_goes_only_to_the_admin(): void
    {
        $this->user('Andi');
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Form::class)
            ->set('title', 'Coba')->set('body', 'B')->set('everyone', true)
            ->call('sendTest')
            ->assertHasNoErrors();

        $this->assertSame([$admin->id], PushNotification::sole()->recipients()->pluck('users.id')->all());
    }

    public function test_push_job_sends_each_person_their_own_text_and_drops_dead_tokens(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $path = tempnam(sys_get_temp_dir(), 'sa');
        file_put_contents($path, json_encode([
            'project_id' => 'mizan-test', 'client_email' => 'push@mizan-test.iam', 'private_key' => $pem,
        ]));
        $this->app->instance(FcmClient::class, new FcmClient($path));

        $andi = $this->user('Andi Wijaya');
        $budi = $this->user('Budi');
        DeviceToken::create(['user_id' => $andi->id, 'token' => 'andi-phone', 'platform' => 'ios']);
        DeviceToken::create(['user_id' => $budi->id, 'token' => 'budi-old', 'platform' => 'android']);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at']),
            'fcm.googleapis.com/*' => fn (Request $r) => $r['message']['token'] === 'budi-old'
                ? Http::response(['error' => ['status' => 'NOT_FOUND']], 404)
                : Http::response(['name' => 'ok']),
        ]);

        $n = PushNotification::create([
            'kind' => 'manual', 'title' => 'Hi {name}', 'body' => 'Open the race', 'target' => 'race',
            'status' => PushNotification::STATUS_SENT,
        ]);
        (new SendPushNotification($n->id, [$andi->id, $budi->id]))->handle(app(FcmClient::class));

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'fcm.googleapis.com')
            && $r['message']['token'] === 'andi-phone'
            && $r['message']['notification']['title'] === 'Hi Andi'
            && $r['message']['data'] === ['type' => 'notification', 'notification_id' => (string) $n->id, 'target' => 'race']);
        $this->assertSame(['andi-phone'], DeviceToken::pluck('token')->all());
        @unlink($path);
    }

    public function test_chat_push_carries_its_title_body_and_data(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $path = tempnam(sys_get_temp_dir(), 'sa');
        file_put_contents($path, json_encode([
            'project_id' => 'mizan-test', 'client_email' => 'push@mizan-test.iam', 'private_key' => $pem,
        ]));
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'at']),
            'fcm.googleapis.com/*' => Http::response(['name' => 'ok']),
        ]);

        (new FcmClient($path))->send(['phone'], 'Call center', 'We replied', ['conversation_id' => '7']);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'fcm.googleapis.com')
            && $r['message']['token'] === 'phone'
            && $r['message']['notification'] === ['title' => 'Call center', 'body' => 'We replied']
            && $r['message']['data'] === ['conversation_id' => '7']
            && $r['message']['android']['notification']['channel_id'] === 'chat'
            && $r['message']['android']['notification']['tag'] === '7');
        @unlink($path);
    }
}
