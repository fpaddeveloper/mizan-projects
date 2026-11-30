<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $this->user = User::create([
            'name' => 'Andi',
            'email' => 'andi@test.id',
            'keycloak_id' => 'kc-andi',
            'avatar_path' => 'avatars/old.jpg',
        ]);
        Storage::disk('public')->put('avatars/old.jpg', 'old');
    }

    private function fakeKeycloak(int $putStatus = 204): void
    {
        $kc = config('keycloak.internal_url');
        Http::fake([
            $kc.'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc-token']),
            $kc.'/admin/realms/mizan/users/kc-andi' => fn (Request $r) => $r->method() === 'GET'
                ? Http::response(['id' => 'kc-andi', 'username' => 'andi@test.id', 'email' => 'andi@test.id', 'enabled' => true, 'attributes' => ['nip' => ['991']]])
                : Http::response(null, $putStatus),
        ]);
    }

    private function upload(UploadedFile $file)
    {
        return $this->actingAs($this->user, 'api')->post('/api/me/photo', ['photo' => $file], ['Accept' => 'application/json']);
    }

    public function test_user_changes_their_photo(): void
    {
        $this->fakeKeycloak();

        $res = $this->upload(UploadedFile::fake()->image('me.png', 1200, 900))->assertOk();

        $path = $this->user->fresh()->avatar_path;
        $this->assertMatchesRegularExpression('#^avatars/[0-9a-f-]{36}\.jpg$#', $path);
        $this->assertSame($res->json('data.avatar_url'), url(Storage::disk('public')->url($path)));
        Storage::disk('public')->assertMissing('avatars/old.jpg');

        // Redrawn as a small JPEG
        [$w, $h, $type] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([512, 384, IMAGETYPE_JPEG], [$w, $h, $type]);

        // Keycloak gets the new URL and keeps the other attributes
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT'
            && json_decode($r->body(), true)['attributes']['picture'] === [url(Storage::disk('public')->url($path))]
            && json_decode($r->body(), true)['attributes']['nip'] === ['991']);
    }

    public function test_rejects_files_that_are_not_photos(): void
    {
        $this->fakeKeycloak();

        $this->upload(UploadedFile::fake()->createWithContent('me.jpg', '<?php echo 1;'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('photo');

        $this->assertSame('avatars/old.jpg', $this->user->fresh()->avatar_path);
        $this->assertSame(['avatars/old.jpg'], Storage::disk('public')->allFiles());
        Http::assertNothingSent();
    }

    public function test_keeps_the_old_photo_when_keycloak_fails(): void
    {
        $this->fakeKeycloak(putStatus: 500);

        $this->upload(UploadedFile::fake()->image('me.jpg', 300, 300))->assertStatus(503);

        $this->assertSame('avatars/old.jpg', $this->user->fresh()->avatar_path);
        $this->assertSame(['avatars/old.jpg'], Storage::disk('public')->allFiles());
    }
}
