<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Religions;
use App\Models\Religion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class ReligionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['name' => 'Andi', 'email' => 'andi@test.id', 'keycloak_id' => 'kc-andi']);
    }

    /** Keycloak accounts by id; records each user's attributes as they are saved. */
    private function fakeKeycloak(array &$saved, int $putStatus = 204): void
    {
        $kc = config('keycloak.internal_url');
        Http::fake([
            $kc.'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc-token']),
            $kc.'/admin/realms/mizan/users/*' => function (Request $r) use (&$saved, $putStatus) {
                $id = basename(parse_url($r->url(), PHP_URL_PATH));
                if ($r->method() === 'GET') {
                    return Http::response(['id' => $id, 'username' => "$id@test.id", 'email' => "$id@test.id", 'enabled' => true, 'attributes' => ['nip' => ['991']]]);
                }
                $saved[$id] = (array) $r->data()['attributes'];

                return Http::response(null, $putStatus);
            },
        ]);
    }

    public function test_the_six_religions_of_indonesia_are_ready_with_adzan_for_islam(): void
    {
        $this->assertSame(
            ['Islam', 'Kristen Protestan', 'Katolik', 'Hindu', 'Buddha', 'Khonghucu'],
            Religion::ordered()->pluck('name')->all(),
        );
        $this->assertSame(['Islam'], Religion::where('plays_adzan', true)->pluck('name')->all());
    }

    public function test_profile_has_no_religion_until_picked(): void
    {
        $this->actingAs($this->user, 'api')->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.religion', null);
    }

    public function test_app_lists_only_active_religions_in_order(): void
    {
        Religion::where('name', 'Hindu')->update(['is_active' => false]);

        $res = $this->actingAs($this->user, 'api')->getJson('/api/religions')->assertOk();

        $this->assertSame(['Islam', 'Kristen Protestan', 'Katolik', 'Buddha', 'Khonghucu'], $res->json('data.*.name'));
        $this->assertSame(true, $res->json('data.0.plays_adzan'));
    }

    public function test_user_picks_their_religion_and_keycloak_gets_it(): void
    {
        $saved = [];
        $this->fakeKeycloak($saved);
        $islam = Religion::where('name', 'Islam')->first();

        $this->actingAs($this->user, 'api')->putJson('/api/me/religion', ['religion_id' => $islam->id])
            ->assertOk()
            ->assertJsonPath('data.religion', ['id' => $islam->id, 'name' => 'Islam', 'plays_adzan' => true]);

        $this->assertSame($islam->id, $this->user->fresh()->religion_id);
        // Other attributes in Keycloak stay
        $this->assertSame(['nip' => ['991'], 'religion' => ['Islam']], $saved['kc-andi']);
    }

    public function test_nothing_changes_when_keycloak_is_down(): void
    {
        $saved = [];
        $this->fakeKeycloak($saved, 500);
        $islam = Religion::where('name', 'Islam')->first();

        $this->actingAs($this->user, 'api')->putJson('/api/me/religion', ['religion_id' => $islam->id])
            ->assertStatus(503)
            ->assertJsonPath('code', 'keycloak_unavailable');
        $this->assertNull($this->user->fresh()->religion_id);
    }

    public function test_renaming_a_religion_renames_it_in_keycloak_for_its_followers(): void
    {
        $saved = [];
        $this->fakeKeycloak($saved);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'keycloak_id' => 'kc-admin', 'role' => Role::Admin]);
        $kristen = Religion::where('name', 'Kristen Protestan')->first();
        $this->user->update(['religion_id' => $kristen->id]);

        Livewire::actingAs($admin)->test(Religions::class)
            ->call('edit', $kristen->id)
            ->set('name', 'Kristen')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(['kc-andi'], array_keys($saved));
        $this->assertSame(['Kristen'], $saved['kc-andi']['religion']);
    }

    public function test_user_cannot_pick_an_inactive_or_unknown_religion(): void
    {
        $hindu = Religion::where('name', 'Hindu')->first();
        $hindu->update(['is_active' => false]);

        foreach ([$hindu->id, 999999, null] as $id) {
            $this->actingAs($this->user, 'api')->putJson('/api/me/religion', ['religion_id' => $id])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('religion_id');
        }
        $this->assertNull($this->user->fresh()->religion_id);
    }

    public function test_admin_adds_and_edits_religions(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'keycloak_id' => 'kc-admin', 'role' => Role::Admin]);

        Livewire::actingAs($admin)->test(Religions::class)
            ->call('create')
            ->assertSet('sort_order', 7)
            ->set('name', '  Kepercayaan  ')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertDatabaseHas('religions', ['name' => 'Kepercayaan', 'plays_adzan' => false, 'sort_order' => 7]);

        $katolik = Religion::where('name', 'Katolik')->first();
        Livewire::actingAs($admin)->test(Religions::class)
            ->call('edit', $katolik->id)
            ->set('plays_adzan', true)
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertTrue($katolik->fresh()->plays_adzan);
        $this->assertFalse($katolik->fresh()->is_active);

        Livewire::actingAs($admin)->test(Religions::class)
            ->call('create')->set('name', 'Islam')->call('save')
            ->assertHasErrors(['name' => 'unique']);
    }

    public function test_only_admins_open_the_religions_page(): void
    {
        $this->actingAs($this->user)->get('/religions')->assertForbidden();
    }
}
