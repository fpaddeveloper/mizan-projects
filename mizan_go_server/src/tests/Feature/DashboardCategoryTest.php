<?php

namespace Tests\Feature;

use App\Dashboard\CategoryColor;
use App\Dashboard\CategoryIcon;
use App\Dashboard\DashboardService;
use App\Enums\Role;
use App\Livewire\Dashboards\Categories;
use App\Models\Dashboard;
use App\Models\DashboardCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardCategoryTest extends TestCase
{
    use RefreshDatabase;

    private function dashboard(string $title, ?string $category, bool $active = true): Dashboard
    {
        return Dashboard::create([
            'title' => $title, 'category' => $category, 'active' => $active, 'created_by' => 'admin@test.id',
            'embed_url' => 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz',
        ]);
    }

    public function test_api_returns_categories_of_visible_dashboards_with_looks_and_counts(): void
    {
        $this->dashboard('A', 'Funding');
        $this->dashboard('B', 'Funding');
        $this->dashboard('C', 'CASA Lock');
        $this->dashboard('D', null);
        $this->dashboard('E', 'Hidden', active: false);
        DashboardCategory::create(['name' => 'CASA Lock', 'icon' => 'lock', 'color' => 'red', 'sort_order' => 0]);
        DashboardCategory::create(['name' => 'Funding', 'icon' => 'moneybag', 'color' => 'green', 'sort_order' => 1]);
        $user = User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User]);

        $this->actingAs($user, 'api')->getJson('/api/dashboards/categories')
            ->assertOk()
            ->assertExactJson([
                ['name' => 'CASA Lock', 'icon' => 'lock', 'color' => 'red', 'count' => 1],
                ['name' => 'Funding', 'icon' => 'moneybag', 'color' => 'green', 'count' => 2],
            ]);
    }

    public function test_category_without_settings_gets_a_guessed_icon_and_goes_last(): void
    {
        $this->dashboard('A', 'Saving Individu');
        $this->dashboard('B', 'Funding');
        DashboardCategory::create(['name' => 'Funding', 'icon' => 'wallet', 'color' => 'green', 'sort_order' => 5]);
        $user = User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User]);

        $res = $this->actingAs($user, 'api')->getJson('/api/dashboards/categories')->assertOk()->json();

        $this->assertSame(['Funding', 'Saving Individu'], array_column($res, 'name'));
        $this->assertSame('jar', $res[1]['icon']);
        $this->assertSame(CategoryColor::guess('Saving Individu')->value, $res[1]['color']);
    }

    public function test_admin_sets_icon_color_and_order(): void
    {
        $this->dashboard('A', 'Funding');
        $this->dashboard('B', 'Money Flow');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $this->actingAs($admin)->get('/dashboards/categories')->assertOk()->assertSee('Money Flow');

        Livewire::actingAs($admin)->test(Categories::class)
            ->assertSet('rows.0.name', 'Funding')
            ->call('moveDown', 0)
            ->set('rows.0.icon', 'flow')
            ->set('rows.0.color', 'purple')
            ->call('save')
            ->assertHasNoErrors();

        $flow = DashboardCategory::where('name', 'Money Flow')->first();
        $this->assertSame([CategoryIcon::FLOW, CategoryColor::PURPLE, 0], [$flow->icon, $flow->color, $flow->sort_order]);
        $this->assertSame(1, DashboardCategory::where('name', 'Funding')->value('sort_order'));
    }

    public function test_admin_cannot_save_an_unknown_icon(): void
    {
        $this->dashboard('A', 'Funding');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        Livewire::actingAs($admin)->test(Categories::class)
            ->set('rows.0.icon', 'rocket')
            ->call('save')
            ->assertHasErrors('rows.0.icon');
        $this->assertSame(0, DashboardCategory::count());
    }

    public function test_admin_adds_a_category_before_any_dashboard_uses_it(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $user = User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User]);

        Livewire::actingAs($admin)->test(Categories::class)
            ->set('newName', 'Financing')
            ->call('add')
            ->assertHasNoErrors()
            ->assertSet('rows.0.name', 'Financing')
            ->assertSet('rows.0.count', 0)
            ->set('newName', 'financing')
            ->call('add')
            ->assertHasErrors('newName');

        $this->assertContains('Financing', app(DashboardService::class)->categories());
        // Hidden in the app until a dashboard uses it
        $this->actingAs($user, 'api')->getJson('/api/dashboards/categories')->assertOk()->assertJsonMissing(['name' => 'Financing']);
    }

    public function test_renaming_moves_dashboards_and_removing_leaves_them_uncategorized(): void
    {
        $a = $this->dashboard('A', 'Funding');
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        $page = Livewire::actingAs($admin)->test(Categories::class)
            ->set('rows.0.name', 'Funding & Deposits')
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame('Funding & Deposits', $a->fresh()->category);
        $this->assertTrue(DashboardCategory::where('name', 'Funding & Deposits')->exists());

        $page->call('remove', 0);
        $this->assertNull($a->fresh()->category);
        $this->assertSame(0, DashboardCategory::count());
    }
}
