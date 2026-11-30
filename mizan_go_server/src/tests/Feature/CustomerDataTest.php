<?php

namespace Tests\Feature;

use App\Customers\CustomerColumns;
use App\Customers\CustomerDataImporter;
use App\Customers\CustomerFormats;
use App\Customers\CustomerKind;
use App\Enums\Role;
use App\Imports\XlsxReader;
use App\Imports\XlsxWriter;
use App\Jobs\ImportCustomerData;
use App\Livewire\Customers\FormatEditor as CustomerFormatEditor;
use App\Livewire\Customers\Index as Customers;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\CustomerFormat;
use App\Models\CustomerGroup;
use App\Models\CustomerUpload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class CustomerDataTest extends TestCase
{
    use RefreshDatabase;

    private const FUND = ['acctno', 'cifno', 'cusname', 'cif_branch', 'class', 'prod_typ', 'lock_flag', 'digi_flag', 'curtyp', 'amount_ori', 'amount_conv', 'sales_code', 'segment', 'cif_opn_date', 'rate'];

    private const FIN = ['acctno', 'cifno', 'cusname', 'cif_branch', 'class', 'prod_typ', 'curtyp', 'amount_ori', 'amount_conv', 'sales_code', 'kol'];

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    private function xlsx(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        $this->files[] = $path;
        XlsxWriter::write($path, $sheets);

        return $path;
    }

    /** The format file: column names, then the values a column can take. */
    private function format(): void
    {
        app(CustomerFormats::class)->fromWorkbook($this->xlsx([
            'Fund' => [self::FUND, ['', '', '', '', 'Individu', 'ca', 'lock', 'digi', 'idr', '', '', '', 'PB'], ['', '', '', '', 'Non Individu', 'sa', 'nonlock', 'non digi', 'usd', '', '', '', 'GB'], ['', '', '', '', '', 'td']],
            'Fin' => [self::FIN, ['', '', '', '', 'Individu', 'PTA', 'idr', '', '', '', '1'], ['', '', '', '', '', 'KPR', '', '', '', '', '2']],
        ]), $this->admin());
    }

    private function data(): string
    {
        return $this->xlsx([
            'Fund' => [
                self::FUND,
                ['A1', '100 1', 'Budi Santoso', 'T100', 'Individu', 'sa', 'lock', 'digi', 'idr', '1.000.000', '1000000', 'RM01', 'PB', '2019-04-12', '0,5'],
                ['A2', '1001', 'Budi Santoso', 'T100', 'Individu', 'sa', 'lock', 'digi', 'idr', 2000000, 2000000, 'RM01', 'PB', 43000, 1],
                ['A3', '1001', 'Budi Santoso', 'T100', 'Individu', 'td', '', '', 'usd', 100, 1625000, 'RM02', 'PB', '2019-04-12', 4],
                ['A4', '2002', 'PT Sinar', 'T200', 'Non Individu', 'ca', '', '', 'idr', 5000000, 5000000, 'RM02', 'GB', '2010-01-01', 0],
            ],
            'Fin' => [
                self::FIN,
                ['B1', '1001', 'Budi Santoso', 'T100', 'Individu', 'KPR', 'idr', 300000000, 300000000, 'RM01', 1],
                ['B2', '1001', 'Budi Santoso', 'T100', 'Individu', 'KPR', 'idr', 200000000, 200000000, 'RM01', 3],
            ],
            'Notes' => [['ignored']],
        ]);
    }

    public function test_xlsx_files_are_written_and_read_back(): void
    {
        $path = $this->xlsx(['Data' => [['a', 'b', 'c'], ['x & y', 12.5, null, 'd'], [], ['', '', 'z']]]);
        $book = XlsxReader::open($path);

        $this->assertSame(['Data'], $book->sheetNames());
        $this->assertSame([1 => ['a', 'b', 'c'], 2 => ['x & y', '12.5', '', 'd'], 4 => ['', '', 'z']], iterator_to_array($book->rows('Data')));
        $this->assertThrows(fn () => XlsxReader::open(__FILE__), RuntimeException::class);
    }

    public function test_the_format_file_is_read_like_answer_choices(): void
    {
        $this->format();
        $fund = CustomerFormat::where('source', 'fund')->first();
        $this->assertSame('Funding', $fund->label);
        $this->assertSame('Financing', CustomerFormat::where('source', 'fin')->first()->label);

        $roles = array_column($fund->columns, 'role', 'header');
        $this->assertSame(['acctno' => 'account', 'cifno' => 'cif', 'cusname' => 'name', 'cif_branch' => 'branch', 'class' => 'kind', 'prod_typ' => 'product', 'lock_flag' => 'product', 'digi_flag' => 'product', 'curtyp' => 'currency', 'amount_ori' => 'amount', 'amount_conv' => 'amount_idr', 'sales_code' => 'sales_code', 'segment' => 'show', 'cif_opn_date' => 'opened_at', 'rate' => 'show'], $roles);
        $digi = collect($fund->columns)->firstWhere('header', 'digi_flag');
        $this->assertSame(['digi', 'non digi'], $digi['options']);
        $this->assertSame(['digi' => 'Digital', 'non digi' => ''], $digi['labels'], 'The negative flag is hidden from the product name');
        $this->assertSame([], CustomerColumns::problems($fund->columns));

        $this->assertThrows(fn () => app(CustomerFormats::class)->fromRows(['Bad' => [['nama', 'alamat'], []]], null), RuntimeException::class, 'CIF');
    }

    public function test_an_upload_builds_customers_and_the_pop_up(): void
    {
        Branch::create(['code' => 'T100', 'name' => 'KCU Test']);
        $this->format();
        $result = app(CustomerDataImporter::class)->import($this->data(), 'data.xlsx');
        $this->assertSame(['fund', 'fin'], $result['sources']);
        $this->assertSame(6, $result['rows']);
        $this->assertSame(2, $result['cifs']);

        $budi = Customer::where('cif', '1001')->first();
        $this->assertSame('Budi Santoso', $budi->name);
        $this->assertSame('KCU Test', $budi->branch->name);
        $this->assertSame(CustomerKind::Individual, $budi->kind);
        $this->assertSame(['RM01', 'RM02'], $budi->sales_codes);
        $this->assertSame('2017-09-22', $budi->opened_at->toDateString(), 'The oldest date, read from an Excel day number');
        $this->assertSame([['label' => 'Segment', 'value' => 'PB', 'values' => null, 'numeric' => false]], $budi->summary['facts']);

        [$fund, $fin] = $budi->summary['sections'];
        $this->assertSame('Funding', $fund['label']);
        $sa = collect($fund['rows'])->firstWhere('product', 'SA Lock Digital');
        $this->assertSame(['currency' => 'IDR', 'amount' => '3000000.00', 'accounts' => 2], array_intersect_key($sa, ['currency' => 1, 'amount' => 1, 'accounts' => 1]));
        $this->assertSame('0.75', $sa['numbers'][0]['value'], 'Rate is averaged');
        $this->assertSame('100.00', collect($fund['rows'])->firstWhere('product', 'TD')['amount']);
        $this->assertSame('4625000.00', $fund['total_idr']);
        $this->assertSame([['label' => 'Kol', 'value' => '3.00', 'values' => null, 'numeric' => true]], $fin['rows'][0]['numbers'], 'The worst kol');
    }

    public function test_new_columns_and_values_are_kept_and_reported(): void
    {
        $this->format();
        $result = app(CustomerDataImporter::class)->import($this->xlsx(['Fund' => [
            [...self::FUND, 'payroll'],
            ['A1', '1001', 'Budi', 'T100', 'Individu', 'giro', '', '', 'sgd', 10, 120000, 'RM01', 'PB', '2019-04-12', 0, 'yes'],
        ]]), 'data.xlsx');

        $this->assertSame(['fund'], $result['sources'], 'Fin was not in the file, so it stays');
        $this->assertSame(['payroll'], $result['sheets'][0]['new_columns']);
        $this->assertSame(['prod_typ' => ['giro'], 'curtyp' => ['sgd']], $result['sheets'][0]['new_values']);
        $fund = CustomerFormat::where('source', 'fund')->first();
        $this->assertTrue(collect($fund->columns)->firstWhere('header', 'payroll')['new']);
        $this->assertContains('giro', collect($fund->columns)->firstWhere('header', 'prod_typ')['options']);
        $this->assertSame('yes', json_decode(DB::table('customer_accounts')->value('data'), true)['payroll']);
    }

    public function test_one_bad_row_replaces_nothing(): void
    {
        $this->format();
        app(CustomerDataImporter::class)->import($this->data(), 'data.xlsx');

        foreach ([
            [['A9', '', 'Tanpa CIF', 'T100', 'Individu', 'ca', '', '', 'idr', 1, 1, 'RM01']],
            [['A9', '3003', 'Salah', 'T100', 'Individu', 'ca', '', '', 'idr', 'satu juta', 1, 'RM01']],
        ] as $rows) {
            $this->assertThrows(fn () => app(CustomerDataImporter::class)->import($this->xlsx(['Fund' => [self::FUND, ...$rows]]), 'bad.xlsx'), RuntimeException::class, 'row 2');
        }
        $this->assertThrows(fn () => app(CustomerDataImporter::class)->import($this->xlsx(['Other' => [['a']]]), 'x.xlsx'), RuntimeException::class, 'No sheet');
        $this->assertSame(4, DB::table('customer_accounts')->where('source', 'fund')->count());
    }

    public function test_relabelling_applies_without_a_new_upload_and_old_customers_stay(): void
    {
        $this->format();
        app(CustomerDataImporter::class)->import($this->data(), 'data.xlsx');

        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])
            ->set('label', 'Dana')
            ->set('columns.5.label_list.1', 'Tabungan')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Tabungan Lock Digital');
        $this->assertSame('Dana', Customer::where('cif', '1001')->first()->summary['sections'][0]['label']);

        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])
            ->set('columns.1.role', 'hidden')
            ->call('save')
            ->assertHasErrors('format');

        // A CIF missing from the next upload keeps its row, without a summary
        app(CustomerDataImporter::class)->import($this->xlsx([
            'Fund' => [self::FUND, ['A1', '2002', 'PT Sinar', 'T200', 'Non Individu', 'ca', '', '', 'idr', 1, 1, 'RM02']],
            'Fin' => [self::FIN, ['B9', '2002', 'PT Sinar', 'T200', 'Non Individu', 'PTA', 'idr', 1, 1, 'RM02', 1]],
        ]), 'next.xlsx');
        $this->assertNull(Customer::where('cif', '1001')->first()->summary);
        $this->assertNotNull(Customer::where('cif', '1001')->first()->first_seen_at);
    }

    public function test_new_and_renamed_columns_are_mapped_on_the_data_already_uploaded(): void
    {
        $this->format();
        // The bank renamed amount_ori and added payroll and a product flag
        $headers = array_map(fn ($h) => $h === 'amount_ori' ? 'amount_original' : $h, self::FUND);
        app(CustomerDataImporter::class)->import($this->xlsx(['Fund' => [
            [...$headers, 'payroll', 'zakat_flag'],
            ['A1', '1001', 'Budi', 'T100', 'Individu', 'sa', 'lock', 'digi', 'idr', 1000000, 1000000, 'RM01', 'PB', '2019-04-12', 1, 'yes', 'zakat'],
            ['A2', '1001', 'Budi', 'T100', 'Individu', 'sa', 'lock', 'digi', 'idr', 2000000, 2000000, 'RM01', 'PB', '2019-04-12', 1, 'no', ''],
        ]]), 'renamed.xlsx');
        $this->assertNull(DB::table('customer_accounts')->value('amount'), 'The old amount column is gone');

        $page = Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])
            ->assertSee('Not in the last upload')
            ->assertSee('Replaced by amount_original?');
        $columns = $page->get('columns');
        $old = array_search('amount_ori', array_column($columns, 'header'), true);
        $new = array_search('amount_original', array_column($columns, 'header'), true);
        $payroll = array_search('payroll', array_column($columns, 'header'), true);
        $zakat = array_search('zakat_flag', array_column($columns, 'header'), true);

        $page->call('moveRole', $old, $new)
            ->set("columns.$payroll.role", 'show')
            ->set("columns.$payroll.place", 'header')
            ->set("columns.$payroll.agg", 'first')
            ->set("columns.$payroll.label", 'Payroll')
            ->set("columns.$zakat.role", 'product')
            ->call('removeColumn', $old)
            ->call('save')
            ->assertHasNoErrors();

        $fund = CustomerFormat::where('source', 'fund')->first();
        $this->assertNotContains('amount_ori', array_column($fund->columns, 'header'));
        $this->assertSame('amount', collect($fund->columns)->firstWhere('header', 'amount_original')['role']);
        $this->assertSame(['zakat'], collect($fund->columns)->firstWhere('header', 'zakat_flag')['options'], 'Values collected from the data');

        $budi = Customer::where('cif', '1001')->first();
        $this->assertContains(['label' => 'Payroll', 'value' => 'yes', 'values' => null, 'numeric' => false], $budi->summary['facts']);
        $this->assertEqualsCanonicalizing(['SA Lock Digital', 'SA Lock Digital zakat'], array_column($budi->summary['sections'][0]['rows'], 'product'));
        $this->assertSame('3000000.00', $budi->summary['sections'][0]['total_idr']);
        $this->assertEqualsCanonicalizing(['1000000.00', '2000000.00'], array_column($budi->summary['sections'][0]['rows'], 'amount'), 'Amounts read again from the stored cells, rows split by the new product part');

        // A mapping that doesn't fit the data is refused and changes nothing
        $page = Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund']);
        $columns = $page->get('columns');
        $cif = array_search('cif', array_column($columns, 'role'), true);
        $page->set("columns.$cif.role", 'hidden')
            ->set('columns.'.array_search('zakat_flag', array_column($columns, 'header'), true).'.role', 'cif')
            ->call('save')
            ->assertHasErrors('format');
        $this->assertSame('1001', DB::table('customer_accounts')->value('cif'));
    }

    public function test_admins_make_categories_and_choose_how_each_column_is_combined(): void
    {
        $this->format();
        $data = $this->xlsx(['Fund' => [
            [...self::FUND, 'payroll', 'mat_date', 'note'],
            ['A1', '1001', 'Budi', 'T100', 'Individu', 'sa', 'lock', 'digi', 'idr', 1000000, 1000000, 'RM01', 'PB', '2019-04-12', 1, 'no', '46000', 'VIP'],
            ['A2', '1001', 'Budi', 'T100', 'Individu', 'td', '', '', 'idr', 3000000, 3000000, 'RM01', 'PB', '2019-04-12', 4, 'yes', '46100', ''],
        ]]);
        app(CustomerDataImporter::class)->import($data, 'data.xlsx');

        // New columns wait for an admin: shown to admins only, never to sales
        $budi = Customer::where('cif', '1001')->first();
        $this->assertSame(['Funding · payroll', 'Funding · mat_date', 'Funding · note'], array_column($budi->summary['unmapped'], 'label'));

        $page = Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])
            ->assertSee('3 columns are not decided yet')
            ->assertSee('in "Layanan"');
        $col = fn (string $h) => array_search($h, array_column($page->get('columns'), 'header'), true);

        $page->call('useSuggestion', $col('payroll'))
            ->set('newGroup', 'Detail rekening')->call('addGroup');
        $detail = CustomerGroup::where('name', 'Detail rekening')->first();
        $page->set('columns.'.$col('mat_date').'.role', 'show')
            ->set('columns.'.$col('mat_date').'.place', $detail->place())
            ->set('columns.'.$col('mat_date').'.agg', 'none')
            ->set('columns.'.$col('mat_date').'.label', 'Jatuh tempo')
            ->set('columns.'.$col('rate').'.place', $detail->place())
            ->set('columns.'.$col('rate').'.agg', 'max')
            ->set('columns.'.$col('note').'.role', 'hidden')
            ->call('save')
            ->assertHasNoErrors();

        $groups = Customer::where('cif', '1001')->first()->summary['groups'];
        $this->assertSame(['Layanan', 'Detail rekening'], array_column($groups, 'name'));
        $this->assertSame('Ya', $groups[0]['items'][0]['value'], 'One account says yes');
        $items = collect($groups[1]['items'])->keyBy('label');
        $this->assertSame([['account' => 'A1', 'value' => '2025-12-09'], ['account' => 'A2', 'value' => '2026-03-19']], $items['Jatuh tempo']['values'], 'Not combined: each account, Excel days read as dates');
        $this->assertSame('4.00', $items['Rate']['value']);
        $this->assertSame([], Customer::where('cif', '1001')->first()->summary['unmapped']);

        // Numbers are marked, so whoever shows the summary can keep them from people who don't manage the customer
        $items = Customer::where('cif', '1001')->first()->summary['groups'][1]['items'];
        $this->assertSame(['Rate', 'Jatuh tempo'], array_column($items, 'label'));
        $this->assertSame([true, false], array_column($items, 'numeric'));

        // From the category card: a column of another sheet goes in, and comes out again
        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])
            ->assertSee('2 columns')
            ->call('toggleGroup', $detail->id)
            ->assertSee('Jatuh tempo')
            ->assertDontSee('No values in the uploaded data')
            ->set("addColumn.{$detail->id}", 'fin|kol')
            ->assertSet("addAgg.{$detail->id}", 'max')
            ->call('addToGroup', $detail->id)
            ->assertHasNoErrors()
            ->set("addColumn.{$detail->id}", 'fund|cifno')
            ->set("addAgg.{$detail->id}", 'first')
            ->call('addToGroup', $detail->id)
            ->assertHasErrors("group.{$detail->id}");
        $this->assertSame('group:'.$detail->id, collect(CustomerFormat::where('source', 'fin')->first()->columns)->firstWhere('header', 'kol')['place']);
        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])->call('takeOut', 'fin', 'kol');
        $this->assertSame('unmapped', collect(CustomerFormat::where('source', 'fin')->first()->columns)->firstWhere('header', 'kol')['role']);

        // Removing a category sends its columns back to "not decided yet"
        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class, ['source' => 'fund'])->call('removeGroup', $detail->id);
        $fund = CustomerFormat::where('source', 'fund')->first();
        $this->assertSame('unmapped', collect($fund->columns)->firstWhere('header', 'mat_date')['role']);
        $this->assertSame(['Layanan'], array_column(Customer::where('cif', '1001')->first()->summary['groups'], 'name'));
    }

    public function test_many_categories_stay_compact(): void
    {
        foreach (range(1, 8) as $n) {
            app(CustomerFormats::class)->addGroup("Kategori $n");
        }
        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class)
            ->assertSee('Find a category (8)')
            ->assertDontSee('Add a column…')
            ->set('groupSearch', '7')
            ->assertSee('Kategori 7')
            ->assertDontSee('Kategori 3')
            ->set('newGroup', 'Layanan')
            ->call('addGroup')
            ->assertSet('openGroup', CustomerGroup::where('name', 'Layanan')->value('id'))
            ->assertSee('Add a column…');
    }

    public function test_fee_based_sheets_are_left_out_of_a_format_file_unless_picked(): void
    {
        $file = $this->xlsx(['Fund' => [self::FUND], 'Fin' => [self::FIN], 'FBI' => [['cifno', 'cusname', 'payroll']]]);
        Livewire::actingAs($this->admin())->test(CustomerFormatEditor::class)
            ->set('formatFile', UploadedFile::fake()->createWithContent('format.xlsx', (string) file_get_contents($file)))
            ->assertSet('fileSheets', ['Fund', 'Fin', 'FBI'])
            ->assertSet('pickedSheets', ['Fund', 'Fin'])
            ->call('uploadFormat')
            ->assertHasNoErrors();
        $this->assertSame(['fund', 'fin'], CustomerFormat::orderBy('position')->pluck('source')->all());
    }

    public function test_the_admin_pages_and_the_queued_upload(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('customers.index'))->assertOk()->assertSee('Set up the data format first');

        Livewire::actingAs($admin)->test(CustomerFormatEditor::class)
            ->set('formatFile', UploadedFile::fake()->createWithContent('format.xlsx', (string) file_get_contents($this->xlsx(['Fund' => [self::FUND, ['', '', '', '', 'Individu']]]))))
            ->call('uploadFormat')
            ->assertHasNoErrors()
            ->assertSee('lock_flag');
        $this->actingAs($admin)->get(route('customers.format-file'))->assertOk()->assertDownload('format-data-nasabah.xlsx');

        Queue::fake();
        Livewire::actingAs($admin)->test(Customers::class)
            ->set('file', UploadedFile::fake()->createWithContent('data.xlsx', (string) file_get_contents($this->data())))
            ->call('upload')
            ->assertHasNoErrors();
        $upload = CustomerUpload::first();
        Queue::assertPushed(ImportCustomerData::class);
        (new ImportCustomerData($upload->id))->handle(app(CustomerDataImporter::class));
        $upload->refresh();
        $this->assertSame(CustomerUpload::DONE, $upload->status, json_encode($upload->report));
        $this->assertNull($upload->path);
        $this->assertSame(4, $upload->row_count, 'Only the Fund sheet has a format');

        $this->actingAs($admin)->get(route('customers.index'))->assertOk()->assertSee('Budi Santoso');
        $this->actingAs($admin)->get(route('customers.format'))->assertOk();
    }
}
