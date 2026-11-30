<?php

namespace Tests\Feature;

use App\Employees\EmployeeFile;
use App\Employees\EmployeeSync;
use App\Employees\Names;
use App\Enums\Role;
use App\Imports\XlsxWriter;
use App\Livewire\Users\Import;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\EmployeeImport;
use App\Models\OfficeAlias;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\EmployeeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array> what was sent to Keycloak, by user id */
    private array $saved = [];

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
        $this->seed(BranchSeeder::class);
    }

    /** @param  list<list<string>>  $rows */
    private function file(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'hr').'.xlsx';
        XlsxWriter::write($path, ['Sheet1' => [['No', 'Emp ID', 'Full Name', 'Position', 'Divisi', 'Office'], ...$rows]]);

        return $path;
    }

    private function branch(string $code): Branch
    {
        return Branch::where('code', $code)->firstOrFail();
    }

    public function test_the_branch_list_follows_the_bank_and_merges_old_codes(): void
    {
        $this->assertSame(81, Branch::count());
        $this->assertSame('KC Medan', $this->branch('20009')->name, 'Names stay written the Mizan way');
        $this->assertSame('HEAD OFFICE-SPC', $this->branch('30207')->name);
        $this->assertSame('AREA 1', $this->branch('50051')->area->name);

        // Someone still on an old code, and a customer from an old export
        $old = Branch::create(['code' => '30020', 'name' => 'KC Medan', 'area_id' => Area::where('name', 'AREA 4')->value('id')]);
        $user = User::create(['name' => 'Budi', 'email' => 'budi@test.id', 'branch_id' => $old->id]);
        Customer::create(['cif' => '1', 'name' => 'PT A', 'branch_code' => '30020', 'branch_id' => $old->id, 'sales_codes' => [], 'first_seen_at' => now(), 'last_seen_at' => now()]);

        $this->seed(BranchSeeder::class);

        $this->assertNull(Branch::where('code', '30020')->first());
        $this->assertSame('20009', $user->fresh()->branch->code);
        $this->assertSame($this->branch('20009')->id, Customer::where('cif', '1')->value('branch_id'));
        $this->assertSame('30020', Customer::where('cif', '1')->value('branch_code'), 'The export keeps its own code');
    }

    public function test_office_names_are_read_the_way_hr_writes_them(): void
    {
        $this->assertSame(Names::office('KF KEMENAG KAB. DEMAK'), Names::office('KF Haji Online - Kemenag Kab. Demak'));
        $this->assertSame(Names::office('KF Kemenag Kab. Jombang'), Names::office('KF Haji Kemenag Jombang'));
        $this->assertSame(Names::office('KF RS ISLAM SURABAYA'), Names::office('KF Funding RS Islam Surabaya'));
        $this->assertSame(Names::office('KC Bandung Pasir Kaliki'), Names::office('KC Bandung Pasirkaliki'));
        $this->assertSame(Names::person('Sari Dewi'), Names::person('  sari   DEWI '));
        $this->assertSame('220072179', Names::nip(' 22.0072.1.79 '));
        $this->assertNull(Names::nip(' . '));
    }

    public function test_the_file_becomes_users_and_later_files_update_them(): void
    {
        $sync = app(EmployeeSync::class);
        $file = EmployeeFile::read($this->file([
            ['1', '22.0001.1.90', 'Sari Dewi', 'General Banking RM', 'Sales and Distribution Division', 'KC Solo'],
            ['2', '22.0002.1.91', 'Andi Wijaya', 'Haji Funding Officer', 'Sales and Distribution Division', 'KF Haji Online - Kemenag Kab. Demak'],
            ['3', '22.0003.1.92', 'Sigit', 'Digital Business Group Head', '-', 'Head Office'],
            ['4', '22.0001.1.90', 'Dobel', 'X', 'Y', 'KC Solo'],
            ['5', '', 'Tanpa NIP', 'X', 'Y', 'KC Solo'],
        ]));
        $this->assertCount(2, $file->problems);

        // Registered by hand earlier without a NIP, with a login: found by name and branch
        $budi = User::create(['name' => 'Budi Santoso', 'email' => 'budi@megasyariah.co.id', 'keycloak_id' => 'kc-budi', 'branch_id' => $this->branch('20014')->id]);
        $file2 = EmployeeFile::read($this->file([
            ['1', '22.0001.1.90', 'Sari Dewi', 'General Banking RM', 'Sales and Distribution Division', 'KC Solo'],
            ['2', '22.0002.1.91', 'Andi Wijaya', 'Haji Funding Officer', 'Sales and Distribution Division', 'KF Haji Online - Kemenag Kab. Demak'],
            ['3', '22.0003.1.92', 'Sigit', 'Digital Business Group Head', '-', 'Head Office'],
            ['4', '22.0004.1.93', 'BUDI SANTOSO', 'Branch Manager', 'Sales and Distribution Division', 'KC Solo'],
        ]));
        $plan = $sync->plan($file2);
        $this->assertSame(['added' => 3, 'changed' => 1, 'unchanged' => 0, 'unknown_offices' => 0], $plan->summary());
        $sync->apply($plan, null, 'oktober.xlsx');

        $sari = User::where('nip', '220001190')->firstOrFail();
        $this->assertNull($sari->email);
        $this->assertNull($sari->keycloak_id);
        $this->assertSame('Not signed up', $sari->status());
        $this->assertSame('AREA 3', $sari->area);
        $this->assertSame('50058', User::where('nip', '220002191')->first()->branch->code);
        $this->assertNull(User::where('nip', '220003192')->first()->division, '"-" means no division');
        $this->assertSame('220004193', $budi->fresh()->nip, 'Kept without the dots');
        $this->assertSame('Branch Manager', $budi->fresh()->job_title);
        $this->assertSame(['220004193'], ((array) $this->saved['kc-budi']['attributes'])['nip'], 'A linked account changes in Keycloak too');
        $this->assertSame('Budi Santoso', $budi->fresh()->name, 'Only the capitals differ, so the name stays');

        // November: Sari moves to Makassar, Sigit has left
        $plan = $sync->plan(EmployeeFile::read($this->file([
            ['1', '22.0001.1.90', 'Sari Dewi', 'General Banking RM', 'Sales and Distribution Division', 'KC Makassar'],
            ['2', '22.0002.1.91', 'Andi Wijaya', 'Haji Funding Officer', 'Sales and Distribution Division', 'KF Haji Online - Kemenag Kab. Demak'],
            ['4', '22.0004.1.93', 'Budi Santoso', 'Branch Manager', 'Sales and Distribution Division', 'KC Solo'],
        ])));
        $this->assertSame(['added' => 0, 'changed' => 1, 'unchanged' => 2, 'unknown_offices' => 0], $plan->summary());
        $sync->apply($plan, null, 'november.xlsx');
        $this->assertSame('30314', $sari->fresh()->branch->code);
        $this->assertSame('AREA 5', $sari->fresh()->area);
        $this->assertTrue(User::where('nip', '220003192')->first()->is_active, 'Nobody is deactivated by the file alone');
        $this->assertSame(2, EmployeeImport::count());
    }

    public function test_every_position_someone_held_is_kept(): void
    {
        $sync = app(EmployeeSync::class);
        $sync->apply($sync->plan(EmployeeFile::read($this->file([
            ['1', '22.0001.1.90', 'Sari Dewi', 'General Banking RM', 'Sales and Distribution Division', 'KC Solo'],
        ]))), null, 'Data Pegawai Oktober 2026.xlsx');
        $sari = User::where('nip', '220001190')->firstOrFail();
        $october = EmployeeImport::firstOrFail();

        $this->travel(1)->month();
        $sync->apply($sync->plan(EmployeeFile::read($this->file([
            ['1', '22.0001.1.90', 'Sari Dewi', 'Branch Manager', 'Sales and Distribution Division', 'KC Makassar'],
        ]))), null, 'Data Pegawai November 2026.xlsx');
        $november = EmployeeImport::latest('id')->firstOrFail();

        // An admin corrects the job title by hand
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::SuperAdmin]);
        $this->actingAs($admin);
        $this->travel(1)->day();
        $sari->fresh()->update(['job_title' => 'Branch Manager KC Makassar']);
        // Fields outside the position open nothing
        $sari->fresh()->update(['name' => 'Sari Dewi Lestari']);

        $positions = $sari->positions()->get();
        $this->assertSame(['Branch Manager KC Makassar', 'Branch Manager', 'General Banking RM'], $positions->pluck('job_title')->all());
        [$now, $nov, $oct] = $positions->all();

        $this->assertNull($now->ended_at, 'The current one is still open');
        $this->assertNull($now->employee_import_id);
        $this->assertSame($admin->id, $now->changed_by);

        $this->assertSame($november->id, $nov->employee_import_id);
        $this->assertSame('30314', $nov->branch->code);
        $this->assertEquals($now->started_at, $nov->ended_at);

        $this->assertSame($october->id, $oct->employee_import_id);
        $this->assertSame('KC Solo', $oct->branch->name);
        $this->assertEquals($nov->started_at, $oct->ended_at);
        $this->assertSame(['added' => 0, 'changed' => 1, 'unchanged' => 0, 'unknown_offices' => 0, 'failed' => 0], $november->summary);

        $this->get(route('users.edit', $sari))->assertOk()
            ->assertSee('Position history')
            ->assertSee('From Data Pegawai Oktober 2026.xlsx')
            ->assertSee('Changed by Admin');
    }

    public function test_the_template_can_be_downloaded_and_read_back(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);

        $response = Livewire::actingAs($admin)->test(Import::class)->call('template')
            ->assertFileDownloaded('template-import-employees.xlsx');
        $path = tempnam(sys_get_temp_dir(), 'tpl').'.xlsx';
        file_put_contents($path, base64_decode($response->effects['download']['content']));

        $file = EmployeeFile::read($path);
        $this->assertCount(2, $file->rows);
        $this->assertSame([], $file->problems);
        $this->assertSame([], app(EmployeeSync::class)->plan($file)->unknownOffices, 'The example offices are real branches');
    }

    public function test_the_import_page_maps_unknown_offices_once(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $path = $this->file([['1', '22.0009.1.99', 'Rudi', 'Teller', 'Ops', 'KF Haji Kemenag Kab. Antah']]);
        $upload = UploadedFile::fake()->createWithContent('pegawai.xlsx', file_get_contents($path));
        $kediri = $this->branch('20005');

        Livewire::actingAs($admin)->test(Import::class)
            ->set('file', $upload)
            ->assertSee('Offices that match no branch')
            ->assertSee('KF Haji Kemenag Kab. Antah')
            ->set('offices.'.md5('KF Haji Kemenag Kab. Antah'), (string) $kediri->id)
            ->call('apply')
            ->assertRedirect(route('users.index'));

        $this->assertSame($kediri->id, User::where('nip', '220009199')->value('branch_id'));
        $this->assertSame($kediri->id, OfficeAlias::where('name', 'KF Haji Kemenag Kab. Antah')->value('branch_id'));
        $this->actingAs($admin)->get(route('users.index', ['status' => 'unlinked']))->assertOk()->assertSee('Rudi')->assertSee('No login yet');
    }

    public function test_the_seeder_adds_employees_from_the_secrets_file_and_leaves_others_alone(): void
    {
        $old = User::create(['name' => 'Techno', 'email' => 'techno@test.id', 'nip' => '100001', 'role' => Role::SuperAdmin]);
        config(['employees.seed_file' => '/nowhere/pegawai.xlsx']);
        $this->seed(EmployeeSeeder::class);
        $this->assertSame(1, User::count(), 'No file, nothing seeded');

        config(['employees.seed_file' => $this->file([
            ['1', '22.0072.1.79', 'Sigit Suryawan', 'Digital Business Group Head', '-', 'Head Office'],
            ['2', '22.0087.1.89', 'Benadicto', 'Division Head', 'Digital Business and Product Development Division', 'KC Solo'],
        ])]);
        $this->seed(EmployeeSeeder::class);
        $this->seed(EmployeeSeeder::class);

        $this->assertSame(3, User::count(), 'Running it again adds nobody twice');
        $this->assertSame('10001', User::where('nip', '220072179')->first()->branch->code);
        $this->assertTrue($old->fresh()->is_active, 'Users not in the file stay as they are');
    }
}
