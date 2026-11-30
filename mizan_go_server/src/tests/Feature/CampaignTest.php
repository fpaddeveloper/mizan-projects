<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Campaigns\Form;
use App\Livewire\Campaigns\Index;
use App\Models\Branch;
use App\Models\Campaign;
use App\Models\User;
use App\Push\Audience;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    private function user(string $name, array $attrs = []): User
    {
        return User::create(['name' => $name, 'email' => Str::lower(Str::slug($name)).'@test.id', ...$attrs]);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function campaign(array $attrs = []): Campaign
    {
        return Campaign::create([
            'title' => 'Race',
            'alt_text' => 'Race season 2026',
            'banner_path' => 'campaigns/banner.jpg',
            'popup_path' => 'campaigns/popup.jpg',
            'cta_label' => 'Buka Race',
            'target' => 'race',
            'audience' => ['everyone' => true],
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(7),
            ...$attrs,
        ]);
    }

    public function test_audience_includes_follows_the_same_rule_as_the_query(): void
    {
        $branch = Branch::create(['code' => 'JKT', 'name' => 'Jakarta']);
        $people = [
            $this->user('Andi', ['division' => 'FPAD']),
            $this->user('Budi', ['area' => 'East']),
            $this->user('Citra', ['branch_id' => $branch->id]),
            $this->user('Dewi', ['job_title' => 'GBRM']),
            $this->user('Eko', ['role' => Role::Admin]),
            $this->user('Fajar'),
            $this->user('Gita', ['division' => 'IT']),
            $this->user('Hadi', ['division' => 'FPAD', 'is_active' => false]),
        ];
        $audience = Audience::fromArray([
            'divisions' => ['FPAD'], 'areas' => ['East'], 'branches' => [$branch->id],
            'job_titles' => ['GBRM'], 'roles' => ['admin'], 'users' => [$people[5]->id],
        ]);

        $byQuery = $audience->query()->pluck('id')->sort()->values()->all();
        $byIncludes = collect($people)->filter(fn (User $u) => $audience->includes($u))->pluck('id')->sort()->values()->all();

        $this->assertSame($byQuery, $byIncludes);
        $this->assertCount(6, $byIncludes);
        $this->assertFalse(Audience::fromArray([])->includes($people[0]));
        $this->assertTrue(Audience::fromArray(['everyone' => true])->includes($people[6]));
        $this->assertFalse(Audience::fromArray(['everyone' => true])->includes($people[7]));
    }

    public function test_app_gets_only_running_campaigns_meant_for_the_user(): void
    {
        $andi = $this->user('Andi', ['division' => 'FPAD']);
        $low = $this->campaign(['title' => 'Everyone', 'priority' => 1]);
        $fpad = $this->campaign(['title' => 'FPAD', 'priority' => 9, 'audience' => ['divisions' => ['FPAD']],
            'target' => 'dashboard', 'target_id' => 12, 'popup_path' => null, 'bg_color' => '#DDF6F2']);
        $this->campaign(['title' => 'IT only', 'audience' => ['divisions' => ['IT']]]);
        $this->campaign(['title' => 'Paused', 'active' => false]);
        $this->campaign(['title' => 'Later', 'starts_at' => now()->addDay()]);
        $this->campaign(['title' => 'Over', 'ends_at' => now()->subMinute()]);

        $this->getJson('/api/campaigns')->assertUnauthorized();

        $json = $this->actingAs($andi, 'api')->getJson('/api/campaigns')->assertOk()->json('data');

        $this->assertSame([$fpad->id, $low->id], array_column($json, 'id'));
        $this->assertSame([
            'id' => $fpad->id,
            'version' => 1,
            'priority' => 9,
            'start_at' => $fpad->starts_at->toIso8601String(),
            'end_at' => $fpad->ends_at->toIso8601String(),
            'bg_color' => '#DDF6F2',
            'alt_text' => 'Race season 2026',
            'popup_url' => null,
            'banner_url' => '/storage/campaigns/banner.jpg',
            'cta_label' => 'Buka Race',
            'target' => 'dashboard',
            'target_id' => 12,
            'body' => null,
            'link_url' => null,
        ], $json[0]);
        $this->assertSame('/storage/campaigns/popup.jpg', $json[1]['popup_url']);

        $gita = $this->user('Gita', ['division' => 'IT']);
        $titles = Campaign::whereIn('id', array_column($this->actingAs($gita, 'api')->getJson('/api/campaigns')->json('data'), 'id'))->pluck('title')->sort()->values()->all();
        $this->assertSame(['Everyone', 'IT only'], $titles);
    }

    public function test_admin_pages_are_for_admins_only(): void
    {
        $campaign = $this->campaign();
        foreach (['/campaigns', '/campaigns/new', "/campaigns/{$campaign->id}"] as $url) {
            $this->actingAs($this->admin())->get($url)->assertOk();
            $this->actingAs($this->user('U'.Str::random(4)))->get($url)->assertForbidden();
        }
    }

    public function test_admin_creates_a_campaign_for_a_division_in_wib(): void
    {
        $this->user('Andi', ['division' => 'FPAD']);

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Race Top Champions')
            ->set('altText', 'Race season 2026')
            ->set('ctaLabel', 'Buka Race')
            ->set('target', 'race')
            ->set('bgColor', '#f3f6fb')
            ->set('priority', 5)
            ->set('startsAt', '2026-12-01T08:00')
            ->set('endsAt', '2026-12-31T23:59')
            ->set('divisions', ['FPAD'])
            ->set('banner', UploadedFile::fake()->image('banner.png', 1080, 450))
            ->set('popup', UploadedFile::fake()->image('popup.png', 1080, 1350))
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('campaigns.index'));

        $c = Campaign::sole();
        $this->assertSame(['FPAD'], $c->audienceOf()->divisions);
        $this->assertSame('#F3F6FB', $c->bg_color);
        $this->assertSame('2026-12-01 01:00:00', $c->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(1, $c->version);
        $this->assertSame($this->admin()->id, $c->created_by);
        Storage::disk('public')->assertExists([$c->banner_path, $c->popup_path]);
        $this->assertStringEndsWith('.jpg', $c->banner_path);
    }

    public function test_artwork_must_have_the_right_shape_and_someone_must_see_it(): void
    {
        $form = Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Wrong')
            ->set('altText', 'Wrong')
            ->set('ctaLabel', 'Open')
            ->set('everyone', true)
            ->set('banner', UploadedFile::fake()->image('banner.png', 1080, 1080))
            ->call('save')
            ->assertHasErrors('banner');
        $this->assertStringContainsString('12:5', $form->errors()->first('banner'));

        $form->set('banner', UploadedFile::fake()->image('banner.png', 1080, 450))
            ->set('popup', UploadedFile::fake()->image('popup.png', 1080, 450))
            ->call('save')
            ->assertHasErrors('popup');

        $form->set('popup', null)->set('everyone', false)->call('save')->assertHasErrors('audience');

        $form->set('everyone', true)->set('endsAt', $form->get('startsAt'))->call('save')->assertHasErrors('endsAt');

        $this->assertSame(0, Campaign::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_replacing_the_popup_shows_it_again_and_removes_old_files(): void
    {
        $c = $this->campaign();
        Storage::disk('public')->put($c->banner_path, 'old');
        Storage::disk('public')->put($c->popup_path, 'old');

        // Text-only edits keep the popup version
        Livewire::actingAs($this->admin())->test(Form::class, ['id' => $c->id])
            ->set('ctaLabel', 'Lihat Race')->call('save')->assertHasNoErrors();
        $this->assertSame(1, $c->fresh()->version);

        Livewire::actingAs($this->admin())->test(Form::class, ['id' => $c->id])
            ->assertSet('everyone', true)
            ->set('popup', UploadedFile::fake()->image('popup.png', 1080, 1350))
            ->call('save')
            ->assertHasNoErrors();

        $c->refresh();
        $this->assertSame(2, $c->version);
        $this->assertSame('Lihat Race', $c->cta_label);
        Storage::disk('public')->assertMissing('campaigns/popup.jpg');
        Storage::disk('public')->assertExists([$c->popup_path, 'campaigns/banner.jpg']);

        Livewire::actingAs($this->admin())->test(Form::class, ['id' => $c->id])
            ->set('removePopup', true)->call('save')->assertHasNoErrors();
        $this->assertNull($c->fresh()->popup_path);
        Storage::disk('public')->assertMissing($c->popup_path);
    }

    public function test_pause_and_delete(): void
    {
        $c = $this->campaign();
        Storage::disk('public')->put($c->banner_path, 'x');
        $andi = $this->user('Andi');

        Livewire::actingAs($this->admin())->test(Index::class)->call('setActive', $c->id, false);
        $this->assertSame(Campaign::STATUS_PAUSED, $c->fresh()->status());
        $this->actingAs($andi, 'api')->getJson('/api/campaigns')->assertJsonCount(0, 'data');

        Livewire::actingAs($this->admin())->test(Form::class, ['id' => $c->id])
            ->call('delete')->assertRedirect(route('campaigns.index'));
        $this->assertSame(0, Campaign::count());
        Storage::disk('public')->assertMissing($c->banner_path);
    }
}
