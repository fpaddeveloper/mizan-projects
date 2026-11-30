<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Dashboards\Form;
use App\Livewire\Dashboards\Index;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardAdminTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz';

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
    }

    public function test_pages_open(): void
    {
        $admin = $this->admin();
        foreach (['/dashboards', '/dashboards/new', '/areas'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_create_dashboard_with_filter_button_and_thumbnail(): void
    {
        Storage::fake('public');

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Sales')
            ->set('embedUrl', self::BASE)
            ->call('addRow')
            ->set('rows.0.paramId', 'df25')
            ->set('rows.0.attribute', 'BRANCH')
            ->set('rows.0.userSelectable', true)
            ->set('rows.0.visiblePositions', ['Kepala Area'])
            ->set('rows.0.unmatched', 'HIDE')
            ->set('thumbnail', UploadedFile::fake()->image('thumb.png', 1600, 900))
            ->call('save')
            ->assertSet('errorMessage', null)
            ->assertRedirect(route('dashboards.index'));

        $dashboard = Dashboard::with('filters')->first();
        $filter = $dashboard->filters->first();
        $this->assertSame('Sales', $dashboard->title);
        $this->assertSame('Branch', $filter->button_label);
        $this->assertSame(['Kepala Area'], $filter->visiblePositions());
        $this->assertSame('HIDE', $filter->unmatched->value);
        $this->assertNotNull($dashboard->thumbnail_path);
        Storage::disk('public')->assertExists($dashboard->thumbnail_path);
    }

    public function test_form_shows_system_values_and_previews_as_a_user(): void
    {
        $area = Area::create(['name' => 'AREA 1']);
        $branch = Branch::create(['code' => 'BGR', 'name' => 'Bogor', 'area_id' => $area->id]);
        Branch::create(['code' => 'JKT', 'name' => 'Jakarta Pusat', 'area_id' => $area->id]);
        $head = User::create(['name' => 'Budi', 'email' => 'budi@test.id', 'job_title' => 'Kepala Area', 'area' => 'AREA 1', 'branch_id' => $branch->id]);

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('embedUrl', self::BASE)
            ->call('addRow')
            ->set('rows.0.paramId', 'df25')
            ->set('rows.0.attribute', 'BRANCH')
            ->assertSee('Values from the system · 2 values')
            ->set('previewUserId', $head->id)
            ->assertSee('df25: “Bogor” from the profile')
            ->set('rows.0.userSelectable', true)
            ->set('rows.0.visiblePositions', ['Kepala Area'])
            ->assertSee('df25: button “Branch” with 2 choices — All = Bogor, Jakarta Pusat');
    }

    public function test_filter_button_defaults_its_label_to_the_attribute(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->call('addRow')
            ->set('rows.0.attribute', 'DIVISION')
            ->set('rows.0.userSelectable', true)
            ->assertSet('rows.0.buttonLabel', 'Division');
    }

    public function test_server_validation_message_is_shown(): void
    {
        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('title', 'Sales')
            ->set('embedUrl', self::BASE.'?params=x')
            ->call('save')
            ->assertSet('errorMessage', 'Remove the "params" parameter from the embed URL; filters are set in the filter list.');
    }

    public function test_toggle_and_delete(): void
    {
        $dashboard = Dashboard::create(['title' => 'Sales', 'embed_url' => self::BASE, 'created_by' => 'admin']);
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Index::class)->call('toggleActive', $dashboard->id, false);
        $this->assertFalse($dashboard->fresh()->active);

        Livewire::actingAs($admin)->test(Form::class, ['id' => $dashboard->id])->call('delete')->assertRedirect(route('dashboards.index'));
        $this->assertNull($dashboard->fresh());
    }

    public function test_a_dashboard_can_be_for_some_people_only(): void
    {
        $admin = $this->admin();
        $fpad = User::create(['name' => 'Fani', 'email' => 'fani@test.id', 'division' => 'FPAD', 'nip' => '12345']);
        $other = User::create(['name' => 'Oki', 'email' => 'oki@test.id', 'division' => 'IT']);

        Livewire::actingAs($admin)->test(Form::class)
            ->set('title', 'FPAD only')
            ->set('embedUrl', self::BASE)
            ->set('everyone', false)
            ->call('save')
            ->assertSet('errorMessage', 'Choose who sees this dashboard.')
            ->set('divisions', ['FPAD'])
            ->set('previewUserId', $other->id)
            ->assertSee('This user does not see the dashboard.')
            ->call('save')
            ->assertRedirect(route('dashboards.index'));

        $dashboard = Dashboard::sole();
        $this->assertSame(['FPAD'], $dashboard->audience['divisions']);
        $this->actingAs($fpad, 'api')->getJson('/api/dashboards')->assertJsonPath('0.title', 'FPAD only');
        $this->actingAs($other, 'api')->getJson('/api/dashboards')->assertExactJson([]);

        // Back to everyone
        Livewire::actingAs($admin)->test(Form::class, ['id' => $dashboard->id])
            ->assertSet('divisions', ['FPAD'])
            ->set('everyone', true)
            ->call('save');
        $this->assertNull($dashboard->fresh()->audience);
        $this->actingAs($other, 'api')->getJson('/api/dashboards')->assertJsonPath('0.title', 'FPAD only');
    }

    public function test_pickers_show_the_nip_next_to_the_name(): void
    {
        User::create(['name' => 'Fani', 'email' => 'fani@test.id', 'nip' => '12345']);
        User::create(['name' => 'Fajar', 'email' => 'fajar@test.id']);

        Livewire::actingAs($this->admin())->test(Form::class)
            ->set('everyone', false)
            ->set('userSearch', 'fa')
            ->assertSee('Fani - 12345')
            ->assertSee('Fajar')
            ->assertDontSee('Fajar -');
    }
}
