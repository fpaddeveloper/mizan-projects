<?php

namespace Tests\Feature;

use App\Chat\Helpdesk;
use App\Events\Chat\ChatMessageCreated;
use App\Jobs\SendChatPush;
use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\HelpFixtures;
use Tests\TestCase;

class ChatApiTest extends TestCase
{
    use HelpFixtures;
    use RefreshDatabase;

    private User $asker;

    private User $budi;

    private User $sari;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake([SendChatPush::class]);

        app(Helpdesk::class)->rename('Human Agent');
        $this->asker = $this->user('Andi');
        $this->budi = $this->user('Budi');
        $this->sari = $this->user('Sari');
        $this->makeHelpdesk($this->budi);
    }

    private function user(string $name): User
    {
        return User::create(['name' => $name, 'email' => Str::lower($name).'@test.id']);
    }

    private function as(User $user): static
    {
        app()->forgetScopedInstances();

        return $this->actingAs($user->fresh(), 'api');
    }

    private function start(string $body = 'Halo', ?string $clientId = null, ?User $by = null): TestResponse
    {
        return $this->as($by ?? $this->asker)->postJson($this->escalateUrl(), [
            'body' => $body,
            'client_id' => $clientId,
        ]);
    }

    private function startedId(): string
    {
        return $this->start()->assertCreated()->json('conversation.id');
    }

    public function test_requires_login(): void
    {
        $this->getJson('/api/help')->assertUnauthorized();
        $this->getJson('/api/chat/conversations')->assertUnauthorized();
    }

    public function test_a_new_chat_goes_straight_to_the_helpdesk_under_its_name(): void
    {
        $res = $this->start()->assertCreated()
            ->assertJsonPath('conversation.status', 'active')
            ->assertJsonPath('conversation.desk.name', 'Human Agent')
            ->assertJsonPath('conversation.assignee.name', 'Human Agent')
            ->assertJsonPath('conversation.assignee.avatar_url', null)
            ->assertJsonPath('conversation.viewer_role', 'requester')
            ->assertJsonPath('message.body', 'Halo');

        Queue::assertPushed(SendChatPush::class, fn ($job) => $job->userIds === [$this->budi->id]);

        $this->as($this->asker)->getJson('/api/chat/conversations')
            ->assertJsonPath('data.0.id', $res->json('conversation.id'))
            ->assertJsonPath('data.0.help.question.en', 'Something about my account?');
    }

    public function test_the_helpdesk_replies_without_showing_their_name(): void
    {
        $id = $this->startedId();

        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Siap dibantu'])
            ->assertCreated()
            ->assertJsonPath('sender.id', $this->budi->id)
            ->assertJsonPath('sender.name', 'Human Agent')
            ->assertJsonPath('sender.avatar_url', null);

        $names = $this->as($this->asker)->getJson("/api/chat/conversations/$id/messages")->json('data.*.sender.name');
        $this->assertSame(['Andi', 'Human Agent'], $names);
        $this->assertStringNotContainsString('Budi', $this->as($this->asker)->getJson("/api/chat/conversations/$id")->getContent());
        Queue::assertPushed(SendChatPush::class, fn ($job) => $job->userIds === [$this->asker->id] && $job->title === 'Human Agent');
    }

    public function test_phones_without_pushes_get_the_chat_messages_they_missed(): void
    {
        $cursor = fn (User $u) => $this->as($u)->getJson('/api/notifications/missed')->json('cursor.chat');
        $askerFrom = $cursor($this->asker);
        $helpdeskFrom = $cursor($this->budi);

        $id = $this->startedId();

        // The helpdesk: the asker's message, under their name
        $this->as($this->budi)->getJson("/api/notifications/missed?chat_after=$helpdeskFrom")
            ->assertJsonCount(1, 'chat')
            ->assertJsonPath('chat.0.title', 'Andi')
            ->assertJsonPath('chat.0.body', 'Halo');

        // Replying reads what came before
        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Siap dibantu'])->assertCreated();
        $this->as($this->budi)->getJson("/api/notifications/missed?chat_after=$helpdeskFrom")->assertJsonPath('chat', []);
        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Catatan', 'kind' => 'note']);

        // The asker: the helpdesk's reply, under the desk's name
        $this->as($this->asker)->getJson("/api/notifications/missed?chat_after=$askerFrom")
            ->assertOk()
            ->assertJsonCount(1, 'chat')
            ->assertJsonPath('chat.0.title', 'Human Agent')
            ->assertJsonPath('chat.0.body', 'Siap dibantu')
            ->assertJsonPath('chat.0.conversation_id', $id);

        // Someone else's chat never shows, and a read one is done
        $this->as($this->sari)->getJson("/api/notifications/missed?chat_after=$askerFrom")->assertJsonPath('chat', []);
        $last = ChatConversation::find($id)->last_message_id;
        $this->as($this->asker)->postJson("/api/chat/conversations/$id/read", ['read_id' => $last, 'delivered_id' => $last]);
        $this->as($this->asker)->getJson("/api/notifications/missed?chat_after=$askerFrom")->assertJsonPath('chat', []);
    }

    public function test_second_start_joins_the_open_conversation(): void
    {
        $first = $this->startedId();
        $second = $this->start('Masih ada?')->assertCreated()->json('conversation.id');

        $this->assertSame($first, $second);
        $this->assertSame(1, ChatConversation::count());
    }

    public function test_same_client_id_does_not_create_a_second_message(): void
    {
        $clientId = (string) Str::uuid();
        $a = $this->start('Halo', $clientId)->json('message.id');
        $b = $this->start('Halo', $clientId)->json('message.id');

        $this->assertSame($a, $b);
        $this->assertDatabaseCount('chat_messages', 1);
    }

    public function test_only_the_two_of_them_see_the_chat(): void
    {
        $id = $this->startedId();

        $this->as($this->budi)->getJson("/api/chat/conversations/$id")->assertOk()
            ->assertJsonPath('viewer_role', 'agent')
            ->assertJsonPath('can.reply', true)
            ->assertJsonPath('requester.name', 'Andi');
        $this->as($this->sari)->getJson("/api/chat/conversations/$id")->assertNotFound();
        $this->as($this->sari)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Saya bantu'])->assertNotFound();
    }

    public function test_without_a_helpdesk_chats_wait_and_move_to_whoever_is_picked(): void
    {
        $this->makeHelpdesk(null);
        $id = $this->start()->assertCreated()->assertJsonPath('conversation.status', 'waiting')->json('conversation.id');
        $this->as($this->budi)->getJson('/api/chat/agent/desks')->assertJsonPath('data', []);

        $this->makeHelpdesk($this->sari);

        $c = ChatConversation::find($id);
        $this->assertSame('active', $c->status->value);
        $this->assertSame($this->sari->id, $c->assignee_id);
        $this->assertDatabaseHas('chat_events', ['conversation_id' => $id, 'action' => 'reassigned', 'to_agent_id' => $this->sari->id]);
        $this->as($this->sari)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Halo'])->assertCreated();
    }

    public function test_changing_the_helpdesk_moves_their_open_chats(): void
    {
        $open = $this->startedId();
        $closed = $this->start('Lain', by: $this->user('Citra'))->json('conversation.id');
        $this->as($this->budi)->postJson("/api/chat/conversations/$closed/close")->assertOk();

        $this->makeHelpdesk($this->sari);

        $this->assertSame($this->sari->id, ChatConversation::find($open)->assignee_id);
        $this->assertSame($this->budi->id, ChatConversation::find($closed)->assignee_id);
        $this->as($this->budi)->getJson("/api/chat/conversations/$open")->assertNotFound();
        $this->as($this->sari)->getJson("/api/chat/conversations/$closed")->assertOk();
    }

    public function test_the_helpdesk_asking_for_help_waits_for_someone_else(): void
    {
        $id = $this->start(by: $this->budi)->assertCreated()->assertJsonPath('conversation.status', 'waiting')->json('conversation.id');

        $this->as($this->budi)->getJson("/api/chat/conversations/$id")->assertJsonPath('viewer_role', 'requester');
    }

    public function test_internal_notes_are_hidden_from_the_requester(): void
    {
        $id = $this->startedId();
        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Cek VPN dulu', 'kind' => 'note'])->assertCreated();
        $this->as($this->asker)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Saya mau catatan', 'kind' => 'note'])->assertForbidden();

        $mine = $this->as($this->asker)->getJson("/api/chat/conversations/$id/messages")->json('data.*.kind');
        $theirs = $this->as($this->budi)->getJson("/api/chat/conversations/$id/messages")->json('data.*.kind');

        $this->assertNotContains('note', $mine);
        $this->assertContains('note', $theirs);
        $this->as($this->asker)->getJson("/api/chat/conversations/$id/events")->assertForbidden();
        $this->as($this->budi)->getJson("/api/chat/conversations/$id/events")->assertOk()->assertJsonPath('data.0.action', 'opened');
    }

    public function test_requester_closes_and_a_new_message_reopens_with_the_helpdesk(): void
    {
        $id = $this->startedId();

        $this->as($this->asker)->postJson("/api/chat/conversations/$id/close")->assertOk()->assertJsonPath('status', 'closed');
        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Halo?'])->assertForbidden();

        $this->as($this->asker)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Ternyata belum beres'])->assertCreated();
        $this->as($this->asker)->getJson("/api/chat/conversations/$id")
            ->assertJsonPath('status', 'active')
            ->assertJsonPath('assignee.name', 'Human Agent');
    }

    public function test_the_helpdesk_closes_a_chat(): void
    {
        $id = $this->startedId();

        $this->as($this->budi)->postJson("/api/chat/conversations/$id/close")->assertOk()->assertJsonPath('status', 'closed');
        $this->as($this->budi)->getJson('/api/chat/agent/conversations?box=closed')->assertJsonPath('data.0.id', $id);
        $this->as($this->budi)->getJson('/api/chat/agent/conversations?box=open')->assertJsonPath('data', []);
    }

    public function test_unread_counts_and_receipts(): void
    {
        $id = $this->startedId();
        $reply = $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Dibantu ya'])->json('id');

        $this->as($this->asker)->getJson('/api/chat/conversations')->assertJsonPath('data.0.unread', 1);

        $this->as($this->asker)->postJson("/api/chat/conversations/$id/read", ['read_id' => $reply])
            ->assertOk()
            ->assertJsonPath('read_id', $reply)
            ->assertJsonPath('delivered_id', $reply);

        $this->as($this->asker)->getJson('/api/chat/conversations')->assertJsonPath('data.0.unread', 0);
        $this->as($this->budi)->getJson("/api/chat/conversations/$id")->assertJsonPath('receipts.requester.read_id', $reply);

        // Marks never move back
        $this->as($this->asker)->postJson("/api/chat/conversations/$id/read", ['read_id' => 1])->assertJsonPath('read_id', $reply);
    }

    public function test_agent_desks_show_counts_to_the_helpdesk_only(): void
    {
        $this->startedId();
        $this->start('Halo', by: $this->user('Citra'))->assertCreated();

        $this->as($this->budi)->getJson('/api/chat/agent/desks')
            ->assertJsonPath('data.0.name', 'Human Agent')
            ->assertJsonPath('data.0.open', 2)
            ->assertJsonPath('data.0.unread', 2);

        $this->as($this->asker)->getJson('/api/chat/agent/desks')->assertJsonPath('data', []);
        $this->as($this->asker)->getJson('/api/chat/agent/conversations?box=open')->assertForbidden();
    }

    public function test_device_tokens_move_with_the_account(): void
    {
        $this->as($this->asker)->postJson('/api/chat/devices', ['token' => 'tok-1', 'platform' => 'android'])->assertOk();
        $this->as($this->budi)->postJson('/api/chat/devices', ['token' => 'tok-1', 'platform' => 'android'])->assertOk();

        $this->assertDatabaseHas('device_tokens', ['token' => 'tok-1', 'user_id' => $this->budi->id]);
        $this->as($this->budi)->deleteJson('/api/chat/devices', ['token' => 'tok-1'])->assertNoContent();
        $this->assertDatabaseCount('device_tokens', 0);
    }

    public function test_notes_are_never_broadcast_to_the_requester_channel(): void
    {
        $id = $this->startedId();
        $desk = app(Helpdesk::class)->desk()->id;
        Event::fake([ChatMessageCreated::class]);

        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Rahasia', 'kind' => 'note'])->assertCreated();
        $this->as($this->budi)->postJson("/api/chat/conversations/$id/messages", ['body' => 'Halo'])->assertCreated();

        $event = fn (string $body) => collect(Event::dispatched(ChatMessageCreated::class))
            ->map(fn ($e) => $e[0])
            ->first(fn ($e) => $e->payload['body'] === $body);
        $names = fn (array $cs) => array_map(fn ($c) => $c->name, $cs);

        $this->assertSame(["presence-chat.desk.{$desk}"], $names($event('Rahasia')->broadcastOn()));
        $this->assertContains("private-chat.user.{$this->asker->id}", $names($event('Halo')->broadcastOn()));
        $this->assertSame('Human Agent', $event('Halo')->payload['sender']['name']);
    }

    public function test_channel_authorization(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'k', 'broadcasting.connections.reverb.secret' => 's', 'broadcasting.connections.reverb.app_id' => '1']);
        app()->forgetInstance(BroadcastManager::class);
        Broadcast::clearResolvedInstances();
        require base_path('routes/channels.php');
        $desk = app(Helpdesk::class)->desk()->id;

        $auth = fn (User $u, string $channel) => $this->as($u)->postJson('/api/broadcasting/auth', [
            'socket_id' => '1234.5678',
            'channel_name' => $channel,
        ]);

        $auth($this->asker, "private-chat.user.{$this->asker->id}")->assertOk();
        $auth($this->asker, "private-chat.user.{$this->budi->id}")->assertForbidden();
        $auth($this->budi, "presence-chat.desk.{$desk}")->assertOk();
        $auth($this->sari, "presence-chat.desk.{$desk}")->assertForbidden();
    }
}
