<?php

namespace Tests\Feature;

use App\Dashboard\DashboardCsv;
use App\Dashboard\DashboardImportException;
use App\Dashboard\DashboardService;
use App\Enums\Role;
use App\Livewire\Dashboards\Index;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardCsvTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'title,description,kategori,sort_order,is_active,link_looker,embed,filter_id,filter_parameter,hide_if_no_match,show_button,button_label,button_positions';

    private const EMBED = 'https://datastudio.google.com/embed/reporting/abc/page/p1';

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
    }

    private function import(array $lines, string $header = self::HEADER): array
    {
        $path = tempnam(sys_get_temp_dir(), 'dash');
        file_put_contents($path, implode("\n", [$header, ...$lines]));

        return app(DashboardCsv::class)->import($path, $this->admin());
    }

    private function create(string $title, array $filters = []): Dashboard
    {
        return app(DashboardService::class)->create('old@test.id', [
            'title' => $title, 'embedUrl' => self::EMBED, 'filters' => $filters,
        ]);
    }

    public function test_adds_dashboards_with_filters_category_and_active(): void
    {
        $result = $this->import([
            '1. CASA Lock Overview,Saldo CASA,CASA Lock,1,yes,,'.self::EMBED.',df9,AREA,yes,no,,',
            '1. CASA Lock Overview,Saldo CASA,CASA Lock,1,yes,,'.self::EMBED.',df8,BRANCH,yes,yes,Branch,Head area|GBRM',
            'Beban Bagi Hasil,,Feebased Income,7,no,https://datastudio.google.com/u/0/reporting/xyz/page/p2,,,,,,,',
        ]);

        $this->assertSame(['created' => 2, 'updated' => 0], $result);

        $casa = Dashboard::with('filters')->where('title', '1. CASA Lock Overview')->sole();
        $this->assertSame('Saldo CASA', $casa->description);
        $this->assertSame('CASA Lock', $casa->category);
        $this->assertSame('admin@test.id', $casa->created_by);
        $this->assertTrue($casa->active);
        $this->assertSame(['df9', 'df8'], $casa->filters->pluck('param_id')->all());
        $this->assertSame('HIDE', $casa->filters[0]->unmatched->value);
        $this->assertFalse($casa->filters[0]->user_selectable);
        $this->assertSame('Branch', $casa->filters[1]->button_label);
        $this->assertSame(['Head area', 'GBRM'], $casa->filters[1]->visiblePositions());

        $fee = Dashboard::where('title', 'Beban Bagi Hasil')->sole();
        $this->assertFalse($fee->active);
        $this->assertSame(7, $fee->sort_order);
        $this->assertSame('https://datastudio.google.com/embed/u/0/reporting/xyz/page/p2', $fee->embed_url);
    }

    public function test_updates_by_title_replaces_filters_and_leaves_other_dashboards(): void
    {
        $known = $this->create('Funding Overview', [['paramId' => 'df1', 'attribute' => 'AREA']]);
        $other = $this->create('Other');

        $result = $this->import([
            'funding  overview,New text,Funding,3,yes,,'.self::EMBED.',df25,BRANCH,no,no,,',
        ]);

        $this->assertSame(['created' => 0, 'updated' => 1], $result);
        $known->refresh()->load('filters');
        $this->assertSame('New text', $known->description);
        $this->assertSame('old@test.id', $known->created_by);
        $this->assertSame(['df25'], $known->filters->pluck('param_id')->all());
        $this->assertTrue(Dashboard::whereKey($other->id)->exists());
        $this->assertSame(2, Dashboard::count());
    }

    public function test_sheet9_layout_with_two_kategori_columns_works(): void
    {
        $this->import(
            ['A,,1,https://datastudio.google.com/reporting/abc/page/p1,'.self::EMBED.',df9,AREA,yes,no ,,,CASA Lock'],
            'title,kategori,sort_order,link_looker,embed,filter_id,filter_parameter,hide_if_no_match,show_button,button_label,button_positions,kategori',
        );

        $this->assertSame('CASA Lock', Dashboard::sole()->category);
    }

    public function test_rejects_the_whole_file_and_lists_problems(): void
    {
        $this->create('Keep');

        try {
            $this->import([
                'Good,,,1,yes,,'.self::EMBED.',,,,,,',
                'Bad,,,x,maybe,,'.self::EMBED.',df1,REGION,yes,no,,',
                'Bad,,,2,yes,,https://datastudio.google.com/embed/other,df2,,,,,',
                'No link,,,1,yes,,,,,,,,',
            ]);
            $this->fail('Expected an import error');
        } catch (DashboardImportException $e) {
            $all = implode("\n", $e->problems);
            $this->assertStringContainsString('sort_order "x"', $all);
            $this->assertStringContainsString('REGION', $all);
            $this->assertStringContainsString('fill both filter_id and filter_parameter', $all);
            $this->assertStringContainsString('embed differs', $all);
            $this->assertStringContainsString('“No link” has no embed', $all);
            $this->assertStringContainsString('is_active must be yes or no', $all);
        }

        $this->assertSame(['Keep'], Dashboard::pluck('title')->all());
    }

    public function test_service_rules_roll_back_everything(): void
    {
        try {
            $this->import([
                'First,,,1,yes,,'.self::EMBED.',,,,,,',
                'Second,,,1,yes,,http://not-https.example,,,,,,',
            ]);
            $this->fail('Expected an import error');
        } catch (DashboardImportException $e) {
            $this->assertStringContainsString('Line 3 “Second”: The embed URL must start with https://', $e->problems[0]);
        }

        $this->assertSame(0, Dashboard::count());
    }

    public function test_download_all_can_be_imported_again_unchanged(): void
    {
        $this->import([
            'A,Desc,Funding,1,yes,,'.self::EMBED.',df9,AREA,yes,no,,',
            'A,Desc,Funding,1,yes,,'.self::EMBED.',df8,BRANCH,no,yes,Branch,Head area|GBRM',
            'B,,,2,no,,'.self::EMBED.',,,,,,',
        ]);
        $before = Dashboard::with('filters')->orderBy('id')->get()->toArray();

        $csv = app(DashboardCsv::class)->export();
        $this->assertStringContainsString('https://datastudio.google.com/reporting/abc/page/p1', $csv);
        $path = tempnam(sys_get_temp_dir(), 'dash');
        file_put_contents($path, $csv);
        $result = app(DashboardCsv::class)->import($path, User::first());

        $this->assertSame(['created' => 0, 'updated' => 2], $result);
        $after = Dashboard::with('filters')->orderBy('id')->get()->toArray();
        $strip = fn ($rows) => array_map(fn ($d) => array_diff_key($d, ['updated_at' => 1, 'filters' => 1]) + [
            'filters' => array_map(fn ($f) => array_diff_key($f, ['id' => 1]), $d['filters']),
        ], $rows);
        $this->assertEquals($strip($before), $strip($after));
    }

    public function test_example_file_imports(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'dash');
        file_put_contents($path, app(DashboardCsv::class)->example());

        $this->assertSame(['created' => 2, 'updated' => 0], app(DashboardCsv::class)->import($path, $this->admin()));
    }

    public function test_admin_imports_and_downloads_from_the_page(): void
    {
        $csv = implode("\n", [self::HEADER, 'A,,Funding,1,yes,,'.self::EMBED.',df9,AREA,no,no,,']);

        Livewire::actingAs($this->admin())->test(Index::class)
            ->assertSeeHtml('wire:key="import-empty"')
            ->set('csvFile', UploadedFile::fake()->createWithContent('dash.csv', $csv))
            ->assertSeeHtml('wire:key="import-ready"')
            ->call('importCsv')
            ->assertHasNoErrors()
            ->assertSet('importProblems', [])
            ->assertSee('Funding')
            ->call('downloadExample')
            ->assertFileDownloaded('dashboard-import-example.csv')
            ->call('downloadAll')
            ->assertFileDownloaded('dashboards-'.now()->format('Y-m-d').'.csv');

        $this->assertSame('Funding', Dashboard::sole()->category);
    }

    public function test_api_returns_the_category(): void
    {
        $this->import(['A,,Funding,1,yes,,'.self::EMBED.',,,,,,']);

        $this->assertSame('Funding', app(DashboardService::class)->forUser(User::first())[0]['category']);
    }
}
