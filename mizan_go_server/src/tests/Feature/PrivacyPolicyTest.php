<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Legal\PrivacyPolicy;
use App\Livewire\PrivacyPolicy as PrivacyPolicyPage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    public function test_the_draft_shows_before_anyone_saves_one_without_signing_in(): void
    {
        $this->getJson('/api/privacy')
            ->assertOk()
            ->assertJsonPath('id', PrivacyPolicy::DRAFT_ID)
            ->assertJsonPath('en', PrivacyPolicy::DRAFT_EN)
            ->assertJsonPath('updated_at', null)
            ->assertJsonPath('url', route('privacy.show'));

        $this->get('/privacy')->assertOk()->assertSee('Kebijakan Privasi MIZAN', false);
        $this->get('/privacy?lang=en')->assertOk()->assertSee('MIZAN Privacy Policy', false);
    }

    public function test_admin_publishes_it_cleaned_and_an_empty_language_falls_back(): void
    {
        $this->actingAs($this->admin())->get('/privacy-policy')->assertOk()->assertSee('This is a draft');
        $other = User::create(['name' => 'Andi', 'email' => 'andi@test.id']);
        $this->actingAs($other)->get('/privacy-policy')->assertForbidden();

        Livewire::actingAs($this->admin())->test(PrivacyPolicyPage::class)
            ->set('bodyEn', '')->set('bodyId', '<div><br></div>')
            ->call('save')
            ->assertHasErrors('bodyEn');

        Livewire::actingAs($this->admin())->test(PrivacyPolicyPage::class)
            ->set('bodyEn', '')
            ->set('bodyId', '<h1>Privasi</h1><div onclick="x()">Data <script>a()</script>aman</div>')
            ->call('save')
            ->assertHasNoErrors();

        $json = $this->getJson('/api/privacy')->assertOk()->json();
        $this->assertSame('<h1>Privasi</h1><div>Data aman</div>', $json['id']);
        $this->assertSame($json['id'], $json['en']);
        $this->assertNotNull($json['updated_at']);

        $this->get('/privacy?lang=en')->assertSee('<h1>Privasi</h1>', false)->assertSee('Last updated');
    }
}
