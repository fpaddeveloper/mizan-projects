<?php

namespace Tests\Feature;

use App\Jobs\SendChatPush;
use App\Models\ChatAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\HelpFixtures;
use Tests\TestCase;

class ChatImageTest extends TestCase
{
    use HelpFixtures;
    use RefreshDatabase;

    private User $asker;

    private User $budi;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake([SendChatPush::class]);
        Storage::fake('chat');

        $this->asker = $this->user('Andi');
        $this->budi = $this->user('Budi');
        $this->outsider = $this->user('Luar');

        $this->makeHelpdesk($this->budi);
    }

    private function user(string $name): User
    {
        return User::create(['name' => $name, 'email' => Str::lower($name).'@test.id']);
    }

    private function as(User $user): static
    {
        return $this->actingAs($user->fresh(), 'api');
    }

    private function conversation(): string
    {
        return $this->as($this->asker)->postJson($this->escalateUrl(), [
            'body' => 'Halo',
        ])->assertCreated()->json('conversation.id');
    }

    private function sendPhoto(string $id, UploadedFile $file, User $as, array $extra = []): TestResponse
    {
        return $this->as($as)->post("/api/chat/conversations/$id/images", ['image' => $file, ...$extra], ['Accept' => 'application/json']);
    }

    private function jpeg(int $w = 400, int $h = 300): UploadedFile
    {
        return UploadedFile::fake()->image('photo.jpg', $w, $h);
    }

    /** A JPEG with an EXIF orientation tag (6 = turn right) and a fake GPS note in another metadata block. */
    private function phoneJpeg(int $w, int $h): UploadedFile
    {
        $plain = $this->jpeg($w, $h)->get();
        $tiff = "MM\x00\x2A\x00\x00\x00\x08"."\x00\x01"."\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00"."\x00\x00\x00\x00";
        $exif = "Exif\x00\x00".$tiff;
        $secret = 'GPS-SECRET-LOCATION -6.2088,106.8456';
        $bytes = "\xFF\xD8"
            ."\xFF\xE1".pack('n', strlen($exif) + 2).$exif
            ."\xFF\xED".pack('n', strlen($secret) + 2).$secret
            .substr($plain, 2);

        return UploadedFile::fake()->createWithContent('IMG_0001.jpg', $bytes);
    }

    public function test_requester_sends_a_photo_with_a_caption(): void
    {
        $id = $this->conversation();

        $res = $this->sendPhoto($id, $this->jpeg(), $this->asker, ['body' => '  Bukti transfer ', 'client_id' => (string) Str::uuid()])
            ->assertCreated()
            ->assertJsonPath('kind', 'image')
            ->assertJsonPath('body', 'Bukti transfer')
            ->assertJsonPath('image.width', 400)
            ->assertJsonPath('image.height', 300);

        // Only the id leaves the server, never a file path or a URL
        $this->assertSame(['id', 'width', 'height'], array_keys($res->json('image')));
        $this->assertStringNotContainsString('thumb', $res->getContent());

        $attachment = ChatAttachment::findOrFail($res->json('image.id'));
        $raw = Storage::disk('chat')->get($attachment->path);
        $this->assertStringStartsNotWith("\xFF\xD8", $raw, 'the file on disk must be encrypted');
        $this->assertStringStartsWith("\xFF\xD8", Crypt::decryptString($raw));
        Storage::disk('chat')->assertExists($attachment->thumb_path);

        Queue::assertPushed(SendChatPush::class, fn ($job) => $job->body === '📷 Bukti transfer');
    }

    public function test_photo_without_caption_shows_as_photo_in_the_notification(): void
    {
        $id = $this->conversation();
        $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated()->assertJsonPath('body', '');

        Queue::assertPushed(SendChatPush::class, fn ($job) => $job->body === '📷 Photo');
    }

    public function test_photo_is_redrawn_upright_without_metadata(): void
    {
        $id = $this->conversation();
        $imageId = $this->sendPhoto($id, $this->phoneJpeg(200, 100), $this->asker)->assertCreated()->json('image.id');

        $bytes = $this->as($this->asker)->get("/api/chat/images/$imageId")->assertOk()->getContent();

        $this->assertStringNotContainsString('GPS-SECRET', $bytes);
        $this->assertStringNotContainsString('Exif', $bytes);
        [$w, $h] = getimagesizefromstring($bytes);
        $this->assertSame([100, 200], [$w, $h], 'the camera angle is applied before the tag is dropped');
    }

    public function test_large_photo_is_scaled_down_and_has_a_small_version(): void
    {
        $id = $this->conversation();
        $imageId = $this->sendPhoto($id, $this->jpeg(3000, 1500), $this->asker)
            ->assertCreated()
            ->assertJsonPath('image.width', 2048)
            ->assertJsonPath('image.height', 1024)
            ->json('image.id');

        $thumb = $this->as($this->asker)->get("/api/chat/images/$imageId/thumb")->assertOk()->getContent();
        $this->assertSame(480, getimagesizefromstring($thumb)[0]);
    }

    public function test_only_people_in_the_chat_can_open_the_photo(): void
    {
        $id = $this->conversation();
        $imageId = $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated()->json('image.id');

        $this->app['auth']->forgetGuards();
        $this->get("/api/chat/images/$imageId", ['Accept' => 'application/json'])->assertUnauthorized();
        $this->as($this->outsider)->get("/api/chat/images/$imageId")->assertNotFound();
        $this->as($this->outsider)->get("/api/chat/images/$imageId/thumb")->assertNotFound();
        $this->as($this->asker)->get('/api/chat/images/'.Str::uuid())->assertNotFound();

        $this->as($this->budi)->get("/api/chat/images/$imageId")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Disposition', 'inline; filename="photo.jpg"');

        $cache = $this->as($this->asker)->get("/api/chat/images/$imageId")->assertOk()->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringContainsString('private', $cache);
    }

    public function test_nobody_sends_a_photo_to_a_chat_the_helpdesk_closed(): void
    {
        $id = $this->conversation();
        $this->as($this->budi)->postJson("/api/chat/conversations/$id/close")->assertOk();

        $this->sendPhoto($id, $this->jpeg(), $this->budi)->assertForbidden();
        $this->sendPhoto($id, $this->jpeg(), $this->outsider)->assertNotFound();

        $this->assertSame(0, ChatAttachment::count());
        $this->assertSame([], Storage::disk('chat')->allFiles(), 'no file is left behind');
    }

    public function test_handling_agent_can_send_a_photo(): void
    {
        $id = $this->conversation();

        $imageId = $this->sendPhoto($id, $this->jpeg(), $this->budi)->assertCreated()->json('image.id');

        $this->as($this->asker)->get("/api/chat/images/$imageId")->assertOk();
        Queue::assertPushed(SendChatPush::class, fn ($job) => $job->userIds === [$this->asker->id] && $job->body === '📷 Photo');
    }

    public function test_rejects_files_that_are_not_photos(): void
    {
        $id = $this->conversation();

        $fakes = [
            UploadedFile::fake()->createWithContent('photo.jpg', '<?php system($_GET["c"]); ?>'),
            UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->image('anim.gif', 50, 50),
            // JPEG header followed by garbage
            UploadedFile::fake()->createWithContent('broken.jpg', substr($this->jpeg()->get(), 0, 200)),
        ];
        foreach ($fakes as $file) {
            $this->sendPhoto($id, $file, $this->asker)->assertUnprocessable()->assertJsonValidationErrors('image');
        }

        $this->assertSame(0, ChatAttachment::count());
        $this->assertSame([], Storage::disk('chat')->allFiles());
    }

    public function test_rejects_photos_with_too_many_pixels_before_decoding(): void
    {
        config(['images.max_pixels' => 10_000]);
        $id = $this->conversation();

        $this->sendPhoto($id, $this->jpeg(200, 100), $this->asker)
            ->assertUnprocessable()
            ->assertJsonPath('errors.image.0', 'The photo dimensions are too large.');
    }

    public function test_sending_again_with_the_same_client_id_keeps_one_photo(): void
    {
        $id = $this->conversation();
        $clientId = (string) Str::uuid();

        $first = $this->sendPhoto($id, $this->jpeg(), $this->asker, ['client_id' => $clientId])->assertCreated()->json('id');
        $second = $this->sendPhoto($id, $this->jpeg(), $this->asker, ['client_id' => $clientId])->assertCreated()->json('id');

        $this->assertSame($first, $second);
        $this->assertSame(1, ChatAttachment::count());
        $this->assertCount(2, Storage::disk('chat')->allFiles());
    }

    public function test_photo_reopens_a_closed_chat(): void
    {
        $id = $this->conversation();
        $this->as($this->asker)->postJson("/api/chat/conversations/$id/close")->assertOk();

        $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated();

        $this->as($this->asker)->getJson("/api/chat/conversations/$id")->assertJsonPath('status', 'active');
    }

    public function test_lists_carry_the_photo(): void
    {
        $id = $this->conversation();
        $imageId = $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated()->json('image.id');

        $this->as($this->asker)->getJson("/api/chat/conversations/$id/messages")
            ->assertJsonPath('data.1.kind', 'image')
            ->assertJsonPath('data.1.image.id', $imageId)
            ->assertJsonPath('data.0.image', null);

        $this->as($this->asker)->getJson('/api/chat/conversations')
            ->assertJsonPath('data.0.last_message.kind', 'image');
    }

    public function test_opening_a_photo_is_recorded_once_per_few_minutes(): void
    {
        $id = $this->conversation();
        $imageId = $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated()->json('image.id');

        $this->as($this->budi)->get("/api/chat/images/$imageId")->assertOk();
        $this->as($this->budi)->get("/api/chat/images/$imageId")->assertOk();
        $this->as($this->budi)->get("/api/chat/images/$imageId/thumb")->assertOk();
        $this->as($this->outsider)->get("/api/chat/images/$imageId")->assertNotFound();

        $rows = DB::table('chat_attachment_views')->orderBy('id')->get();
        $this->assertSame([[$this->budi->id, 'full'], [$this->budi->id, 'thumb']], $rows->map(fn ($r) => [$r->user_id, $r->variant])->all());
    }

    public function test_photo_uploads_are_rate_limited(): void
    {
        config(['chat.images_per_minute' => 2]);
        $id = $this->conversation();

        $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated();
        $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertCreated();
        $this->sendPhoto($id, $this->jpeg(), $this->asker)->assertTooManyRequests();
    }
}
