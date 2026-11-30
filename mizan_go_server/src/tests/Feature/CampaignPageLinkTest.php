<?php

namespace Tests\Feature;

use App\Campaigns\RichText;
use App\Enums\Role;
use App\Livewire\Campaigns\Form;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CampaignPageLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function form(string $target)
    {
        return Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Promo')
            ->set('altText', 'Promo Desember')
            ->set('ctaLabel', 'Lihat')
            ->set('target', $target)
            ->set('everyone', true)
            ->set('banner', UploadedFile::fake()->image('banner.png', 1080, 450));
    }

    public function test_rich_text_keeps_formatting_and_drops_anything_that_could_run(): void
    {
        $this->assertSame(
            '<h1>Promo</h1><div><strong>Bold</strong> <em>it</em> <a href="https://mizan.id/x?a=1">link</a></div><ul><li>One</li></ul>',
            RichText::clean('<h1 class="x">Promo</h1><div onclick="evil()"><strong>Bold</strong> <em>it</em> <a href="https://mizan.id/x?a=1" target="_blank" style="color:red">link</a></div><ul><li>One</li></ul>'),
        );
        $this->assertSame('<div>Hi there</div>', RichText::clean('<div>Hi <script>alert(1)</script><span>there</span><img src=x onerror=alert(1)></div>'));
        $this->assertSame('<a>bad</a>', RichText::clean('<a href="javascript:alert(1)">bad</a>'));
        $this->assertSame('<p>Ümlaut &amp; emoji 🎉</p>', RichText::clean('<p>Ümlaut &amp; emoji 🎉</p><!-- note -->'));
        $this->assertSame('', RichText::clean('<div><br></div>'));
        $this->assertSame('<dl>Aset: 18 M<br>PBY: 10 M</dl>', RichText::clean('<dl class="x">Aset: 18 M<br>PBY: <span>10 M</span></dl>'));
    }

    public function test_admin_makes_a_page_campaign_and_the_app_gets_its_text(): void
    {
        $this->form('page')
            ->set('body', '<div><br></div>')
            ->call('save')
            ->assertHasErrors(['body' => 'required']);

        $this->form('page')
            ->set('body', '<h1>Hadiah</h1><div>Juara dapat <strong>umroh</strong></div><script>x</script>')
            ->call('save')
            ->assertHasNoErrors();

        $c = Campaign::sole();
        $this->assertSame('<h1>Hadiah</h1><div>Juara dapat <strong>umroh</strong></div>', $c->body);
        $this->assertNull($c->link_url);

        $user = User::create(['name' => 'Andi', 'email' => 'andi@test.id']);
        $c->update(['starts_at' => now()->subHour()]);
        $this->actingAs($user, 'api')->getJson('/api/campaigns')
            ->assertOk()
            ->assertJsonPath('data.0.target', 'page')
            ->assertJsonPath('data.0.body', $c->body)
            ->assertJsonPath('data.0.link_url', null);
    }

    public function test_admin_makes_a_link_campaign_with_a_web_address_only(): void
    {
        foreach (['', 'mizan.id', 'javascript:alert(1)', 'ftp://mizan.id/file'] as $bad) {
            $this->form('link')->set('linkUrl', $bad)->call('save')->assertHasErrors('linkUrl');
        }

        $this->form('link')
            ->set('linkUrl', ' https://www.mizan.id/promo ')
            ->set('body', '<div>left over from page</div>')
            ->call('save')
            ->assertHasNoErrors();

        $c = Campaign::sole();
        $this->assertSame('https://www.mizan.id/promo', $c->link_url);
        $this->assertNull($c->body);

        $user = User::create(['name' => 'Andi', 'email' => 'andi@test.id']);
        $c->update(['starts_at' => now()->subHour()]);
        $this->actingAs($user, 'api')->getJson('/api/campaigns')
            ->assertJsonPath('data.0.target', 'link')
            ->assertJsonPath('data.0.link_url', 'https://www.mizan.id/promo')
            ->assertJsonPath('data.0.body', null);
    }

    public function test_page_values_fill_the_names_in_the_text_for_the_app(): void
    {
        $body = '<dl>Aset: {aset}<br>PBY: {PBY}</dl><div>Target {aset}</div>';

        // Every name in the text needs a value
        $this->form('page')->set('body', $body)
            ->set('values', [['name' => 'aset', 'value' => '18 M']])
            ->call('save')
            ->assertHasErrors('values');

        $this->form('page')->set('body', $body)
            ->set('values', [['name' => 'aset', 'value' => '1'], ['name' => 'ASET', 'value' => '2'], ['name' => 'p b', 'value' => '']])
            ->call('save')
            ->assertHasErrors(['values.1.name', 'values.2.name', 'values.2.value']);

        // "Find names" adds a row for each name not set yet
        $this->form('page')->set('body', $body)
            ->set('values', [['name' => 'aset', 'value' => '18 M']])
            ->call('pickUpValues')
            ->assertSet('values', [['name' => 'aset', 'value' => '18 M'], ['name' => 'pby', 'value' => '']]);

        $this->form('page')->set('body', $body)
            ->set('values', [['name' => '{aset}', 'value' => '18 M'], ['name' => 'pby', 'value' => '<b>10 M</b>'], ['name' => '', 'value' => '']])
            ->call('save')
            ->assertHasNoErrors();

        $c = Campaign::sole();
        $this->assertSame($body, $c->body);
        $this->assertSame(['aset' => '18 M', 'pby' => '<b>10 M</b>'], $c->body_values);

        $user = User::create(['name' => 'Andi', 'email' => 'andi@test.id']);
        $c->update(['starts_at' => now()->subHour()]);
        $this->actingAs($user, 'api')->getJson('/api/campaigns')
            ->assertJsonPath('data.0.body', '<dl>Aset: 18 M<br>PBY: &lt;b&gt;10 M&lt;/b&gt;</dl><div>Target 18 M</div>');

        Livewire::actingAs($this->admin())->test(Form::class, ['id' => $c->id])
            ->assertSet('values', [['name' => 'aset', 'value' => '18 M'], ['name' => 'pby', 'value' => '<b>10 M</b>']]);
    }
}
