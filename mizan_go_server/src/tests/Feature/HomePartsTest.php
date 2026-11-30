<?php

namespace Tests\Feature;

use App\Home\HomeParts;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePartsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::create(['name' => 'Andi', 'email' => 'andi@test.id', 'keycloak_id' => 'kc-andi']);
    }

    public function test_home_shows_every_part_in_the_default_order_until_arranged(): void
    {
        $this->actingAs($this->user, 'api')->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.home', ['order' => HomeParts::PARTS, 'hidden' => []])
            ->assertJsonMissingPath('data.layout');
    }

    public function test_someone_arranges_their_own_home(): void
    {
        $this->actingAs($this->user, 'api')->putJson('/api/me/home', [
            'order' => ['help', 'prayer', 'race', 'nope', 'help'],
            'hidden' => ['campaigns', 'nope'],
        ])
            ->assertOk()
            ->assertJsonPath('data.home.order', ['help', 'dashboards', 'prayer', 'campaigns', 'maintenance', 'race'])
            ->assertJsonPath('data.home.hidden', ['campaigns']);

        $this->assertSame(['campaigns'], HomeParts::of($this->user->fresh())['hidden']);
    }

    public function test_a_part_added_later_goes_in_after_the_part_before_it(): void
    {
        $this->assertSame(
            ['help', 'race', 'prayer', 'campaigns', 'maintenance', 'dashboards'],
            HomeParts::normalize(['order' => ['help', 'race', 'prayer', 'maintenance', 'dashboards']])['order'],
        );
    }

    public function test_both_lists_are_needed(): void
    {
        $this->actingAs($this->user, 'api')->putJson('/api/me/home', ['order' => ['help']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hidden');
    }
}
