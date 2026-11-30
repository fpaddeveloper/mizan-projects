<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Dashboards\Index;
use App\Models\Dashboard;
use App\Models\DashboardCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardListGroupingTest extends TestCase
{
    use RefreshDatabase;

    private function make(string $title, ?string $category): Dashboard
    {
        return Dashboard::create(['title' => $title, 'category' => $category, 'embed_url' => 'https://bi.test/'.md5($title), 'active' => true, 'created_by' => 'admin']);
    }

    public function test_dashboards_are_grouped_in_the_app_category_order_and_searchable(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        DashboardCategory::create(['name' => 'Sales', 'icon' => 'moneybag', 'color' => 'blue', 'sort_order' => 2]);
        DashboardCategory::create(['name' => 'Funding', 'icon' => 'moneybag', 'color' => 'green', 'sort_order' => 1]);
        $this->make('Sales Daily', 'Sales');
        $this->make('Deposit Growth', 'Funding');
        $this->make('Misc Report', null);

        Livewire::actingAs($admin)->test(Index::class)
            ->assertViewHas('groups', fn ($g) => $g->pluck('name')->values()->all() === ['Funding', 'Sales', ''])
            ->set('search', 'deposit')
            ->assertViewHas('groups', fn ($g) => $g->count() === 1 && $g->first()['items']->first()->title === 'Deposit Growth')
            ->set('search', '')
            ->set('category', Index::NO_CATEGORY)
            ->assertViewHas('shownCount', 1)
            ->assertSee('Misc Report')
            ->assertDontSee('Sales Daily');
    }
}
