<?php

namespace Tests\Feature;

use App\Branches\BranchFile;
use App\Branches\BranchImport as Importer;
use App\Enums\Role;
use App\Imports\XlsxWriter;
use App\Livewire\BranchImport;
use App\Models\Area;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class BranchImportTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array> what was sent to Keycloak, by Keycloak id */
    private array $saved = [];

    private Area $west;

    private Area $east;

    protected function setUp(): void
    {
        parent::setUp();
        $kc = config('keycloak.internal_url');
        Http::fake([
            $kc.'/realms/mizan/protocol/openid-connect/token' => Http::response(['access_token' => 'svc']),
            $kc.'/admin/realms/mizan/users/*' => function (Request $r) {
                $id = basename(parse_url($r->url(), PHP_URL_PATH));
                if ($r->method() === 'GET') {
                    return Http::response(['id' => $id, 'username' => 'x', 'email' => 'x@test.id', 'enabled' => true, 'attributes' => []]);
                }
                $this->saved[$id] = $r->data();

                return Http::response(null, 204);
            },
        ]);
        $this->west = Area::create(['name' => 'AREA 2']);
        $this->east = Area::create(['name' => 'AREA 3']);
        Branch::create(['code' => '20004', 'name' => 'KC Semarang', 'area_id' => $this->west->id, 'is_active' => true]);
        Branch::create(['code' => '20005', 'name' => 'KC Kediri', 'area_id' => $this->east->id, 'is_active' => true]);
        Branch::create(['code' => '20012', 'name' => 'KC Yogyakarta', 'area_id' => $this->east->id, 'is_active' => false]);
        Branch::create(['code' => '20099', 'name' => 'KC Lama', 'area_id' => $this->east->id, 'is_active' => true]);
    }

    private function csv(string $body): string
    {
        $path = tempnam(sys_get_temp_dir(), 'br').'.csv';
        file_put_contents($path, $body);

        return $path;
    }

    private function plan(string $body)
    {
        return app(Importer::class)->plan(BranchFile::read($this->csv($body), 'csv'));
    }

    private function branch(string $code): Branch
    {
        return Branch::where('code', $code)->firstOrFail();
    }

    public function test_names_written_differently_only_in_capitals_stay_as_they_are(): void
    {
        $plan = $this->plan("new_br,new_brname,new_area\n20004,KC SEMARANG,AREA 2\n20005,KC  Kediri ,area 3\n");

        $this->assertSame(2, $plan->unchanged);
        $this->assertSame([], $plan->changed);
    }

    public function test_a_branch_that_moves_area_takes_its_users_along(): void
    {
        $user = User::create(['name' => 'Sales', 'email' => 's@test.id', 'role' => Role::User, 'keycloak_id' => 'kc-1',
            'branch_id' => $this->branch('20004')->id, 'area' => 'AREA 2']);

        $plan = $this->plan("new_br,new_brname,new_area\n20004,KC Semarang,AREA 3\n");
        $this->assertSame(['AREA 2', 'AREA 3'], $plan->changed[0]['changes']['area']);
        $this->assertSame(1, $plan->movedUsers());

        $result = app(Importer::class)->apply($plan, false);

        $this->assertNull($result['warning']);
        $this->assertSame($this->east->id, $this->branch('20004')->area_id);
        $user->refresh();
        $this->assertSame($this->branch('20004')->id, $user->branch_id, 'The user keeps the branch');
        $this->assertSame('AREA 3', $user->area);
        $this->assertSame(['branch' => ['20004'], 'area' => ['AREA 3']], (array) $this->saved['kc-1']['attributes']);
    }

    public function test_new_branches_and_areas_are_added_and_inactive_ones_come_back(): void
    {
        $plan = $this->plan("new_br,new_brname,new_area\n30500,KCP Ambon,AREA 6\n20012,KC Yogyakarta,AREA 3\n");

        $this->assertSame(['AREA 6'], $plan->newAreas);
        $this->assertSame(['active' => [false, true]], $plan->changed[0]['changes']);

        app(Importer::class)->apply($plan, false);

        $this->assertSame('AREA 6', $this->branch('30500')->area->name);
        $this->assertTrue($this->branch('20012')->is_active);
    }

    public function test_branches_not_in_the_file_are_never_removed(): void
    {
        $user = User::create(['name' => 'Sales', 'email' => 's@test.id', 'role' => Role::User, 'branch_id' => $this->branch('20099')->id]);
        $plan = $this->plan("new_br,new_brname,new_area\n20004,KC Semarang,AREA 2\n");

        $this->assertSame(['20005', '20099'], $plan->missing->pluck('code')->all());

        app(Importer::class)->apply($plan, false);
        $this->assertTrue($this->branch('20099')->is_active);

        app(Importer::class)->apply($this->plan("new_br,new_brname,new_area\n20004,KC Semarang,AREA 2\n"), true);
        $this->assertFalse($this->branch('20099')->is_active);
        $this->assertSame($this->branch('20099')->id, $user->refresh()->branch_id);
    }

    public function test_old_codes_duplicates_and_empty_cells_are_reported(): void
    {
        $plan = $this->plan("new_br,new_brname,new_area\n20153,KC Old,AREA 2\n30153,KC Semarang,AREA 2\n20005,,AREA 3\n2 0 0,X,AREA 3\n");

        $this->assertSame([
            'Row 3: old code 30153 is read as 20004.',
            'Row 4: no name, left out.',
            'Row 5: code "2 0 0" may only have letters, numbers, - and _, left out.',
        ], $plan->problems);
        $this->assertSame(['20153'], array_column($plan->added, 'code'));
        $this->assertSame(1, $plan->unchanged);
    }

    public function test_the_admin_page_reads_a_workbook_and_applies_it(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'a@test.id', 'role' => Role::SuperAdmin]);
        $path = tempnam(sys_get_temp_dir(), 'br').'.xlsx';
        XlsxWriter::write($path, ['Sheet1' => [['Branch BMS'], ['new_br', 'new_brname', 'new_area'], ['20004', 'KC SEMARANG BARU', 'AREA 2']]]);

        $this->actingAs($admin)->get(route('branches.import'))->assertOk();
        Livewire::actingAs($admin)->test(BranchImport::class)
            ->set('file', UploadedFile::fake()->createWithContent('branches.xlsx', file_get_contents($path)))
            ->assertHasNoErrors()
            ->assertViewHas('plan', fn ($plan) => $plan->summary()['changed'] === 1)
            ->call('apply')
            ->assertRedirect(route('branches.index'));

        $this->assertSame('KC SEMARANG BARU', $this->branch('20004')->name);
    }
}
