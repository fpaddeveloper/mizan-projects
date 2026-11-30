<?php

namespace Tests\Feature;

use App\Dashboard\DashboardService;
use App\Dashboard\LookerSheet;
use App\Enums\Role;
use App\Imports\XlsxWriter;
use App\Models\Dashboard;
use App\Models\DashboardCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LookerSheetTest extends TestCase
{
    use RefreshDatabase;

    private function workbook(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'looker').'.xlsx';
        XlsxWriter::write($path, ['Link Dashboard' => [['No', 'Nama Looker', 'Link Looker', '', 'parameter area', 'parameter branch', ''], ...$rows]]);

        return $path;
    }

    private function link(string $report): string
    {
        return "https://datastudio.google.com/reporting/$report/page/p1";
    }

    public function test_reads_categories_and_updates_by_report_id_keeping_button_settings(): void
    {
        DashboardCategory::create(['name' => 'CASA Lock', 'icon' => 'lock', 'color' => 'red', 'sort_order' => 0]);
        foreach (['Area Manager - Area 2', 'Area Manager - Area 1', 'Area Operation Manager - Area 1'] as $title) {
            User::create(['name' => $title, 'email' => uniqid().'@test.id', 'role' => Role::User, 'job_title' => $title]);
        }
        $old = app(DashboardService::class)->create('old@test.id', [
            'title' => '6. Beban Bagi Hasil', 'description' => 'Kept', 'category' => 'Feebased Income',
            'embedUrl' => 'https://datastudio.google.com/embed/reporting/bbb/page/p1', 'active' => false,
            'filters' => [
                ['paramId' => 'df1', 'attribute' => 'AREA', 'unmatched' => 'NO_FILTER'],
                ['paramId' => 'df2', 'attribute' => 'BRANCH', 'userSelectable' => true, 'buttonLabel' => 'Cabang', 'visiblePositions' => ['GBRM']],
            ],
        ]);

        $path = $this->workbook([
            ['', 'CASA LOCK', '', '', '', '', ''],
            ['1', '1. CASA Lock Overview', $this->link('aaa'), 'v', 'df9', 'df8', ''],
            ['', 'PnL Daily', '', '', '', '', ''],
            ['2', '4. Beban Bagi Hasil', $this->link('bbb'), '', 'df326', 'df327', 'Updated'],
            ['3', '', '', '', '', '', ''],
            ['4', 'Leads SAPM', '', '', '', '', ''],
            ['', '1. Leads Tracker', $this->link('ccc').'/edit', '', 'df106', 'df107', ''],
            ['', '', $this->link('ddd'), '', 'df47', 'df48', ''],
            ['', 'No category', $this->link('eee'), '', '', '', ''],
            ['', 'Insurance', '', '', '', '', ''],
            ['5', 'Bancas', '', '', '', '', ''],
        ]);

        $sheet = app(LookerSheet::class);
        $plan = $sheet->plan($path);
        $this->assertSame(['new', 'changed', 'new', 'new'], array_column($plan['rows'], 'change'));
        $this->assertSame(['CASA Lock', 'PnL Daily', 'Leads SAPM', 'Leads SAPM'], array_column($plan['rows'], 'category'));
        $this->assertSame('https://datastudio.google.com/embed/reporting/ccc/page/p1', $plan['rows'][2]['embedUrl']);
        $this->assertCount(3, $plan['skipped']);

        $this->assertSame(['created' => 3, 'updated' => 1, 'same' => 0], $sheet->apply($plan, 'looker-import'));

        $casa = Dashboard::with('filters')->where('title', '1. CASA Lock Overview')->sole();
        $this->assertSame('https://datastudio.google.com/embed/reporting/aaa/page/p1', $casa->embed_url);
        $this->assertSame(1, $casa->sort_order);
        $this->assertTrue($casa->active);
        $this->assertSame(['df9', 'df8'], $casa->filters->pluck('param_id')->all());
        $this->assertSame('HIDE', $casa->filters[0]->unmatched->value);
        $this->assertTrue($casa->filters[1]->user_selectable);
        $this->assertSame(['Area Manager - Area 1', 'Area Manager - Area 2'], $casa->filters[1]->visiblePositions());

        $old->refresh()->load('filters');
        $this->assertSame('4. Beban Bagi Hasil', $old->title);
        $this->assertSame('PnL Daily', $old->category);
        $this->assertSame('Kept', $old->description);
        $this->assertFalse($old->active);
        $this->assertSame(['df326', 'df327'], $old->filters->pluck('param_id')->all());
        $this->assertSame('NO_FILTER', $old->filters[0]->unmatched->value);
        $this->assertSame('Cabang', $old->filters[1]->button_label);
        $this->assertSame(['GBRM'], $old->filters[1]->visiblePositions());

        $this->assertSame(4, Dashboard::count());
        $this->assertSame(['same', 'same', 'same', 'same'], array_column($sheet->plan($path)['rows'], 'change'));
    }

    public function test_command_only_saves_with_apply(): void
    {
        $path = $this->workbook([
            ['', 'Funding', '', '', '', '', ''],
            ['1', '1. Funding Overview', $this->link('fff'), 'v', 'df26', 'df25', ''],
        ]);

        $this->artisan('mizan:import-looker', ['file' => $path])->expectsOutputToContain('1 new')->assertSuccessful();
        $this->assertSame(0, Dashboard::count());

        $this->artisan('mizan:import-looker', ['file' => $path, '--apply' => true])->expectsOutputToContain('1 added')->assertSuccessful();
        $this->assertSame('Funding', Dashboard::sole()->category);
    }
}
