<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\RaceData;
use App\Models\RaceUpload;
use App\Models\SalesPerson;
use App\Models\SalesVolume;
use App\Models\User;
use App\Race\RaceBoardService;
use App\Race\RaceCsvImporter;
use App\Race\RaceImportException;
use App\Race\RaceImportMode;
use App\Race\RaceMetric;
use App\Race\RacePeriod;
use App\Race\RaceScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class RaceImportTest extends TestCase
{
    use RefreshDatabase;

    private const POSITION_CSV = <<<'CSV'
        id,Date,marketing_name,Volume Posisi,Sales Name,Jabatan,Kode Jabatan
        NULL_2025-12-31,12/31/2025,NULL,"112,322,004",-,-,-
        10001_2025-12-31,12/31/2025,10001,"20,046,757",-,-,-
        7401_2025-12-31,12/31/2025,7401,"3,633,922",Muhammad Fajar Elsyaf,Bank At Work Specialist,Others
        1001_2025-12-31,12/31/2025,1001,"208,591,809",Alfansyah Arlandia Sangadjie,Area Manager - Area 1,AM
        CSV;

    private function csv(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'race');
        file_put_contents($path, $content);

        return $path;
    }

    private function import(RaceMetric $metric, string $content, RaceImportMode $mode = RaceImportMode::Replace): RaceUpload
    {
        return app(RaceCsvImporter::class)->import($metric, $this->csv($content), 'test.csv', null, $mode);
    }

    public function test_imports_position_rows_as_rupiah(): void
    {
        $upload = $this->import(RaceMetric::Position, self::POSITION_CSV);

        $this->assertSame(2, $upload->rows_imported);
        $this->assertSame(2, $upload->rows_skipped);
        $this->assertSame('2025-12-31', $upload->last_date->toDateString());

        $fajar = SalesVolume::where('marketing_name', '7401')->sole();
        $this->assertSame(RaceMetric::Position, $fajar->metric);
        $this->assertSame('3633922.00', $fajar->volume);

        $person = SalesPerson::where('marketing_name', '7401')->sole();
        $this->assertSame('Muhammad Fajar Elsyaf', $person->sales_name);
        $this->assertSame('Others', $person->kode_jabatan);
        $this->assertFalse(SalesPerson::where('marketing_name', '10001')->exists());
        $this->assertFalse(SalesVolume::where('marketing_name', '10001')->exists());
    }

    public function test_a_new_upload_replaces_the_cached_ranking(): void
    {
        $this->import(RaceMetric::Position, self::POSITION_CSV);
        $board = fn () => app(RaceBoardService::class)->board(null, RaceScope::TopPerson, RacePeriod::Today, RaceMetric::Position);
        $this->assertSame(['1001', '7401'], array_column($board()['standings'], 'marketing_name'));

        $this->import(RaceMetric::Position, implode("\n", [
            'id,Date,marketing_name,Volume Posisi,Sales Name,Jabatan,Kode Jabatan',
            '1,12/31/2025,7401,999999999,Muhammad Fajar Elsyaf,Bank At Work Specialist,Others',
        ]), RaceImportMode::Update);

        $this->assertSame(['7401', '1001'], array_column($board()['standings'], 'marketing_name'));
    }

    public function test_ranking_photo_follows_the_profile(): void
    {
        $this->import(RaceMetric::Position, self::POSITION_CSV);
        User::create(['name' => 'Fajar', 'email' => 'fajar@test.id', 'role' => Role::User, 'marketing_name' => '7401', 'avatar_path' => 'avatars/fajar.jpg']);

        $fajar = collect(app(RaceBoardService::class)->board('7401', RaceScope::TopPerson, RacePeriod::Today, RaceMetric::Position)['standings'])
            ->firstWhere('marketing_name', '7401');

        $this->assertStringEndsWith('/storage/avatars/fajar.jpg', $fajar['photo_url']);
    }

    public function test_codes_without_a_name_in_any_month_are_skipped(): void
    {
        $upload = $this->import(RaceMetric::Position, implode("\n", [
            'id,Date,marketing_name,Volume Posisi,Sales Name,Jabatan,Kode Jabatan',
            '1,11/30/2025,7401,1,-,-,-',
            '2,12/31/2025,7401,2,Muhammad Fajar Elsyaf,Bank At Work Specialist,Others',
            '3,11/30/2025,10001,3,-,-,-',
            '4,12/31/2025,10001,4,-,-,-',
        ]));

        $this->assertSame(2, $upload->rows_imported);
        $this->assertSame(['7401'], SalesVolume::distinct()->pluck('marketing_name')->all());
    }

    public function test_acquisition_is_saved_as_written_and_tab_separated_files_work(): void
    {
        $this->import(RaceMetric::Acquisition, implode("\n", [
            "id\tDate\tmarketing_name\tVolume Akuisisi\tSales Name\tJabatan\tKode Jabatan",
            "1617_2026-01-31\t1/31/2026\t1617\t1,500,000\tWini Inggrianti\tPriority Banking RM\tPBRM",
        ]));

        $this->assertSame('1500000.00', SalesVolume::where('metric', 'acquisition')->sole()->volume);
    }

    public function test_uploading_a_month_again_replaces_the_whole_month_and_keeps_known_names(): void
    {
        $this->import(RaceMetric::Position, self::POSITION_CSV);
        $this->import(RaceMetric::Position, implode("\n", [
            'id,Date,marketing_name,Volume Posisi,Sales Name,Jabatan,Kode Jabatan',
            '7401_2025-12-31,2025-12-31,7401,5,-,-,-',
        ]));

        $this->assertSame(1, SalesVolume::count());
        $this->assertSame('5.00', SalesVolume::where('marketing_name', '7401')->sole()->volume);
        $this->assertSame('Muhammad Fajar Elsyaf', SalesPerson::where('marketing_name', '7401')->sole()->sales_name);
    }

    public function test_rejects_the_whole_file_when_a_row_is_wrong(): void
    {
        try {
            $this->import(RaceMetric::Position, implode("\n", [
                'id,Date,marketing_name,Volume Posisi,Sales Name,Jabatan,Kode Jabatan',
                '1,12/31/2025,1,100,A,B,C',
                '2,31/12/2025,2,100,A,B,C',
                '3,12/31/2025,3,abc,A,B,C',
            ]));
            $this->fail('Expected an import error');
        } catch (RaceImportException $e) {
            $this->assertCount(2, $e->problems);
            $this->assertStringContainsString('Line 3', $e->problems[0]);
            $this->assertStringContainsString('Line 4', $e->problems[1]);
        }

        $this->assertSame(0, SalesVolume::count());
    }

    public function test_update_mode_only_changes_people_in_the_file(): void
    {
        $this->import(RaceMetric::Position, self::POSITION_CSV);
        $upload = $this->import(RaceMetric::Position, implode("\n", [
            'id,Date,marketing_name,Volume Posisi,Sales Name,Jabatan,Kode Jabatan',
            '7401_2025-12-31,12/31/2025,7401,5,-,-,-',
            '7401_2026-01-31,1/31/2026,7401,6,-,-,-',
        ]), RaceImportMode::Update);

        $this->assertSame(RaceImportMode::Update, $upload->mode);
        $this->assertSame(3, SalesVolume::count());
        $this->assertSame('208591809.00', SalesVolume::where('marketing_name', '1001')->sole()->volume);
        $this->assertSame(['5.00', '6.00'], SalesVolume::where('marketing_name', '7401')->orderBy('date')->pluck('volume')->all());
    }

    public function test_update_mode_still_removes_unnamed_codes_saved_before(): void
    {
        SalesPerson::create(['marketing_name' => '10001']);
        DB::table('sales_volumes')->insert(['metric' => 'position', 'marketing_name' => '10001', 'date' => '2025-11-30', 'volume' => 1]);

        $this->import(RaceMetric::Position, self::POSITION_CSV, RaceImportMode::Update);

        $this->assertFalse(SalesVolume::where('marketing_name', '10001')->exists());
        $this->assertFalse(SalesPerson::where('marketing_name', '10001')->exists());
    }

    public function test_reupload_removes_unnamed_codes_saved_before(): void
    {
        SalesPerson::create(['marketing_name' => '10001']);
        DB::table('sales_volumes')->insert(['metric' => 'position', 'marketing_name' => '10001', 'date' => '2025-12-31', 'volume' => 1]);

        $this->import(RaceMetric::Position, self::POSITION_CSV);

        $this->assertSame(2, SalesVolume::count());
        $this->assertFalse(SalesPerson::where('marketing_name', '10001')->exists());
    }

    public function test_tells_when_the_file_is_for_the_other_metric(): void
    {
        $this->expectExceptionMessage('This looks like an Acquisition file');
        $this->import(RaceMetric::Position, "id,Date,marketing_name,Volume Akuisisi\n1,12/31/2025,1,5");
    }

    public function test_admin_uploads_from_the_race_data_page(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $this->actingAs($admin)->get('/race-data')->assertOk()->assertSee('Race Data');

        Livewire::actingAs($admin)
            ->test(RaceData::class)
            ->set('positionFile', UploadedFile::fake()->createWithContent('posisi.csv', self::POSITION_CSV))
            ->call('importCsv', 'position')
            ->assertHasNoErrors();

        $this->assertSame(2, SalesVolume::count());
        $this->assertSame($admin->id, RaceUpload::sole()->uploaded_by);
        $this->assertSame(RaceImportMode::Replace, RaceUpload::sole()->mode);
    }

    public function test_acquisition_can_be_uploaded_without_position_and_with_its_own_mode(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $csv = implode("\n", [
            'id,Date,marketing_name,Volume Akuisisi,Sales Name,Jabatan,Kode Jabatan',
            '7401_2025-12-31,12/31/2025,7401,"107,505",Muhammad Fajar Elsyaf,Bank At Work Specialist,Others',
        ]);

        Livewire::actingAs($admin)
            ->test(RaceData::class)
            ->assertSeeHtml('wire:key="import-position-empty"')
            ->assertSeeHtml('wire:key="import-acquisition-empty"')
            ->set('acquisitionFile', UploadedFile::fake()->createWithContent('akuisisi.csv', $csv))
            ->assertSeeHtml('wire:key="import-acquisition-ready"')
            ->assertSeeHtml('wire:key="import-position-empty"')
            ->set('modes.acquisition', 'update')
            ->call('importCsv', 'acquisition')
            ->assertHasNoErrors();

        $upload = RaceUpload::sole();
        $this->assertSame(RaceMetric::Acquisition, $upload->metric);
        $this->assertSame(RaceImportMode::Update, $upload->mode);
        $this->assertSame(0, SalesVolume::where('metric', 'position')->count());
    }

    public function test_regular_users_cannot_open_the_page(): void
    {
        $user = User::create(['name' => 'User', 'email' => 'user@test.id', 'role' => Role::User]);
        $this->actingAs($user)->get('/race-data')->assertForbidden();
    }
}
