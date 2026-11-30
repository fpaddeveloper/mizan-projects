<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Imports\XlsxWriter;
use App\Livewire\RmWorkstation;
use App\Models\User;
use App\Workstation\Pivot;
use App\Workstation\WorkstationImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class WorkstationTest extends TestCase
{
    use RefreshDatabase;

    private const HEAD = ['Sales Code', 'NIP', 'Business Category', 'Currency Type', 'Product Type', 'Product Name', 'NoA', 'Vol (IDR)'];

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function xlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'w').'.xlsx';
        $this->files[] = $path;
        XlsxWriter::write($path, $sheets);

        return $path;
    }

    private function book(): string
    {
        return $this->xlsx([
            'Financing' => [
                self::HEAD,
                ['RM01', '', 'Financing', 'IDR', 'CorpBank', '', 3, 1500000000],
                ['RM01', '', 'Financing', 'IDR', 'PTA', '', 10, 250000000],
                ['RM01', '', 'Financing', 'FCY', 'CorpBank', '', 1, 900000000],
                ['', '22.0072.1.79', 'Financing', 'IDR', 'PTA', '', 4, 80000000],
                ['', '', 'Financing', 'IDR', 'PTA', '', 9, 9],
            ],
            'CIF' => [
                ['Sales Code', 'NIP', 'CIFNO', 'NOA Funding', 'NOA Financing'],
                ['RM01', '123', 40, 52, 14],
            ],
            'Empty' => [['Sales Code', 'NIP']],
        ]);
    }

    public function test_each_sheet_is_a_tab_and_lines_find_their_person_by_sales_code_or_nip(): void
    {
        $upload = app(WorkstationImporter::class)->import($this->book(), 'ws.xlsx', null);
        $this->assertSame([2, 5, 1], [$upload->sheet_count, $upload->line_count, $upload->skipped_count]);
        $this->assertSame(['Empty: no columns after A and B, left out.'], $upload->notes);
        $this->assertSame(['Financing', 'CIF'], DB::table('rm_workstation_sheets')->orderBy('position')->pluck('name')->all());
        $this->assertSame(
            [['label' => 'Business Category', 'kind' => 'text'], ['label' => 'Currency Type', 'kind' => 'text'], ['label' => 'Product Type', 'kind' => 'text'], ['label' => 'Product Name', 'kind' => 'text'], ['label' => 'NoA', 'kind' => 'number'], ['label' => 'Vol (IDR)', 'kind' => 'rupiah']],
            json_decode(DB::table('rm_workstation_sheets')->value('columns'), true),
        );

        $rina = User::create(['name' => 'Rina', 'email' => 'rina@test.id', 'marketing_name' => 'RM01', 'nip' => '999']);
        $ws = $this->actingAs($rina, 'api')->getJson('/api/race/portfolio')->assertOk()->assertJsonMissingPath('workstation')->json('rm_workstation');
        $this->assertSame(['Financing', 'CIF'], array_column($ws['sheets'], 'name'));

        [$fin, $cif] = $ws['sheets'];
        $this->assertSame([['label' => 'Business Category', 'value' => 'Financing']], $fin['facts'], 'One value for all lines moves above the table');
        $this->assertSame(['Currency Type', 'Product Type', 'NoA', 'Vol (IDR)'], array_column($fin['columns'], 'label'), 'The empty Product Name is left out');
        $this->assertSame([
            ['kind' => 'line', 'cells' => ['IDR', 'CorpBank', 3, 1500000000]],
            ['kind' => 'line', 'cells' => ['IDR', 'PTA', 10, 250000000]],
            ['kind' => 'subtotal', 'cells' => ['IDR', null, 13, 1750000000]],
            ['kind' => 'line', 'cells' => ['FCY', 'CorpBank', 1, 900000000]],
            ['kind' => 'total', 'cells' => [null, null, 14, 2650000000]],
        ], $fin['rows']);
        $this->assertSame([], $cif['facts']);
        $this->assertSame([['kind' => 'line', 'cells' => [40, 52, 14]]], $cif['rows'], 'No text columns: one row of numbers');

        // No sales code: the NIP, written with dots in the file, finds the person
        $sigit = User::create(['name' => 'Sigit', 'email' => 'sigit@test.id', 'nip' => '220072179']);
        $ws = $this->actingAs($sigit, 'api')->getJson('/api/race/portfolio')->json('rm_workstation');
        $this->assertSame(['Financing'], array_column($ws['sheets'], 'name'));
        $this->assertSame([['kind' => 'line', 'cells' => [4, 80000000]]], $ws['sheets'][0]['rows']);
        $this->assertCount(3, $ws['sheets'][0]['facts']);

        // A line with a sales code is not found by its NIP
        $other = User::create(['name' => 'Other', 'email' => 'o@test.id', 'nip' => '123']);
        $this->assertNull($this->actingAs($other, 'api')->getJson('/api/race/portfolio')->json('rm_workstation'));
    }

    public function test_columns_after_a_and_b_may_change_with_every_upload(): void
    {
        $rina = User::create(['name' => 'Rina', 'email' => 'rina@test.id', 'marketing_name' => 'RM01']);
        app(WorkstationImporter::class)->import($this->book(), 'ws.xlsx', null);

        // The next month: Financing loses Business Category and Product Name and gains Segment and OS (IDR)
        app(WorkstationImporter::class)->import($this->xlsx(['Financing' => [
            ['Sales Code', 'NIP', 'Segment', 'Product Type', 'NoA', 'OS (IDR)', 'Vol (IDR)'],
            ['RM01', '', 'PB', 'PTA', 2, 70000000, 80000000],
            ['RM01', '', 'GB', 'PTA', 1, 30000000, 35000000],
        ]]), 'ws2.xlsx', null);

        $ws = $this->actingAs($rina, 'api')->getJson('/api/race/portfolio')->json('rm_workstation');
        $this->assertSame(['Financing'], array_column($ws['sheets'], 'name'), 'The CIF sheet was not in this upload');
        $fin = $ws['sheets'][0];
        $this->assertSame([['label' => 'Product Type', 'value' => 'PTA']], $fin['facts']);
        $this->assertSame([['label' => 'Segment', 'kind' => 'text'], ['label' => 'NoA', 'kind' => 'number'], ['label' => 'OS (IDR)', 'kind' => 'rupiah'], ['label' => 'Vol (IDR)', 'kind' => 'rupiah']], $fin['columns']);
        $this->assertSame([null, 3, 100000000, 115000000], end($fin['rows'])['cells']);
    }

    public function test_a_bad_workbook_replaces_nothing(): void
    {
        app(WorkstationImporter::class)->import($this->book(), 'ws.xlsx', null);
        $this->assertThrows(fn () => app(WorkstationImporter::class)->import($this->xlsx(['X' => [['Sales Code', 'NIP', 'NoA'], ['', '', 3]]]), 'x.xlsx', null), RuntimeException::class, 'No sheet has lines');
        $this->assertThrows(fn () => app(WorkstationImporter::class)->import($this->xlsx(['X' => [['Sales Code', 'NIP', 'NoA'], [str_repeat('A', 61), '', 3]]]), 'x.xlsx', null), RuntimeException::class, 'X row 2');
        $this->assertSame(5, DB::table('rm_workstation_lines')->count());
    }

    public function test_a_column_with_any_text_is_text(): void
    {
        app(WorkstationImporter::class)->import($this->xlsx(['S' => [['Sales Code', 'NIP', 'Segment', 'NoA'], ['RM01', '', '12', '-'], ['RM02', '', 'PB', 3]]]), 'x.xlsx', null);
        $this->assertSame([['label' => 'Segment', 'kind' => 'text'], ['label' => 'NoA', 'kind' => 'number']], json_decode(DB::table('rm_workstation_sheets')->value('columns'), true));
        $this->assertSame(['12', null], json_decode(DB::table('rm_workstation_lines')->value('cells'), true), 'A dash is empty');
    }

    public function test_pivot_adds_up_lines_with_the_same_rows(): void
    {
        $pivot = Pivot::of([['label' => 'Product', 'kind' => 'text'], ['label' => 'NoA', 'kind' => 'number']], [['SA', 1], ['TD', 2], ['SA', 3], ['TD', null]]);
        $this->assertSame([
            ['kind' => 'line', 'cells' => ['SA', 4]],
            ['kind' => 'line', 'cells' => ['TD', 2]],
            ['kind' => 'total', 'cells' => [null, 6]],
        ], $pivot['rows']);
    }

    public function test_the_admin_uploads_and_sees_each_sheet(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        User::create(['name' => 'Rina', 'email' => 'rina@test.id', 'marketing_name' => 'RM01']);
        Livewire::actingAs($admin)->test(RmWorkstation::class)
            ->set('file', UploadedFile::fake()->createWithContent('ws.xlsx', (string) file_get_contents($this->book())))
            ->call('import')
            ->assertHasNoErrors()
            ->assertSee('Financing')
            ->assertSee('Rina')
            ->assertSee('220072179')
            ->assertSee('1 person matches no user');

        $cif = DB::table('rm_workstation_sheets')->where('name', 'CIF')->value('id');
        Livewire::actingAs($admin)->test(RmWorkstation::class)->call('show', $cif)->assertSee('NOA Funding')->assertDontSee('CorpBank');
    }
}
