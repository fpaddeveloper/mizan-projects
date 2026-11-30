<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Areas;
use App\Livewire\Branches;
use App\Models\Area;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AreaBranchListTest extends TestCase
{
    use RefreshDatabase;

    public function test_areas_show_counts_instead_of_every_branch(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $east = Area::create(['name' => 'East', 'is_active' => true]);
        $branch = Branch::create(['code' => 'SBY01', 'name' => 'Surabaya', 'area_id' => $east->id, 'is_active' => true]);
        Branch::create(['code' => 'MLG01', 'name' => 'Malang', 'area_id' => $east->id, 'is_active' => true]);
        User::create(['name' => 'Sales', 'email' => 'sales@test.id', 'role' => Role::User, 'branch_id' => $branch->id]);

        $this->actingAs($admin);
        Livewire::test(Areas::class)
            ->assertViewHas('areas', fn ($areas) => $areas->first()->branches_count === 2 && $areas->first()->users_count === 1)
            ->assertDontSee('Surabaya');
    }

    public function test_branches_filter_by_area(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $east = Area::create(['name' => 'East', 'is_active' => true]);
        $west = Area::create(['name' => 'West', 'is_active' => true]);
        Branch::create(['code' => 'SBY01', 'name' => 'Surabaya', 'area_id' => $east->id, 'is_active' => true]);
        Branch::create(['code' => 'BDG01', 'name' => 'Bandung', 'area_id' => $west->id, 'is_active' => true]);

        $this->actingAs($admin);
        Livewire::withQueryParams(['area' => (string) $east->id])->test(Branches::class)
            ->assertSee('Surabaya')
            ->assertDontSee('Bandung')
            ->call('create')
            ->assertSet('area_id', (string) $east->id);
    }
}
