<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Dashboard;
use App\Models\DashboardReport;
use App\Models\DashboardReportPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DashboardReportPhotoTest extends TestCase
{
    use RefreshDatabase;

    private Dashboard $dashboard;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('reports');
        $this->dashboard = Dashboard::create([
            'title' => 'Funding Overview', 'category' => 'Funding', 'active' => true, 'created_by' => 'admin@test.id',
            'embed_url' => 'https://lookerstudio.google.com/embed/reporting/abc/page/xyz',
        ]);
        $this->user = User::create(['name' => 'Sales', 'email' => 'sales@test.id']);
    }

    private function report(array $fields): TestResponse
    {
        return $this->actingAs($this->user, 'api')
            ->post("/api/dashboards/{$this->dashboard->id}/reports", $fields, ['Accept' => 'application/json']);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin', 'role' => Role::Admin]);
    }

    public function test_report_with_a_screenshot_is_saved_encrypted_and_redrawn(): void
    {
        $this->report([
            'reason' => 'data_wrong',
            'note' => 'Zero for Bogor',
            'selections' => ['branch' => 'Bogor'],
            'image' => UploadedFile::fake()->image('screen.png', 3000, 1500),
        ])->assertCreated()->assertJsonPath('has_photo', true);

        $report = DashboardReport::sole();
        $this->assertSame(['branch' => 'Bogor'], $report->selections);
        $photo = $report->photo;
        // Scaled to the chat photo size, as a JPEG
        $this->assertSame([2048, 1024], [$photo->width, $photo->height]);

        $stored = Storage::disk('reports')->get($photo->path);
        $this->assertStringNotContainsString("\xFF\xD8", substr($stored, 0, 10));
        Storage::disk('reports')->assertExists($photo->thumb_path);
    }

    public function test_screenshot_is_optional(): void
    {
        $this->report(['reason' => 'not_loading'])->assertCreated()->assertJsonPath('has_photo', false);
        $this->assertSame(0, DashboardReportPhoto::count());
    }

    public function test_rejects_files_that_are_not_photos_and_saves_nothing(): void
    {
        $fakes = [
            UploadedFile::fake()->createWithContent('photo.jpg', '<?php system($_GET["c"]); ?>'),
            UploadedFile::fake()->createWithContent('photo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->image('anim.gif', 50, 50),
            UploadedFile::fake()->createWithContent('broken.jpg', substr(UploadedFile::fake()->image('x.jpg', 400, 300)->get(), 0, 200)),
            UploadedFile::fake()->image('huge.jpg', 100, 100)->size(config('images.max_kb') + 1),
        ];
        foreach ($fakes as $file) {
            $this->report(['reason' => 'other', 'image' => $file])->assertUnprocessable()->assertJsonValidationErrors('image');
        }

        config(['images.max_pixels' => 10_000]);
        $this->report(['reason' => 'other', 'image' => UploadedFile::fake()->image('big.jpg', 200, 100)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.image.0', 'The photo dimensions are too large.');

        $this->assertSame(0, DashboardReport::count());
        $this->assertSame([], Storage::disk('reports')->allFiles());
    }

    public function test_only_admins_open_the_screenshot_and_each_view_is_recorded_once(): void
    {
        $this->report(['reason' => 'other', 'image' => UploadedFile::fake()->image('s.jpg', 400, 300)])->assertCreated();
        $photo = DashboardReportPhoto::sole();

        $this->actingAs($this->user)->get(route('dashboards.reports.photo', $photo->id))->assertForbidden();

        $res = $this->actingAs($this->admin())->get(route('dashboards.reports.photo', $photo->id))->assertOk();
        $this->assertSame('image/jpeg', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->assertStringStartsWith("\xFF\xD8", $res->getContent());

        $this->actingAs($this->admin())->get(route('dashboards.reports.photo', $photo->id))->assertOk();
        $this->actingAs($this->admin())->get(route('dashboards.reports.photo.thumb', $photo->id))->assertOk();
        $this->assertSame(2, DB::table('dashboard_report_photo_views')->count());

        $this->actingAs($this->admin())->get('/dashboards/reports')->assertOk()
            ->assertSee(route('dashboards.reports.photo.thumb', $photo->id), false);
    }
}
