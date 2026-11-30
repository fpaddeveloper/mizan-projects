<?php

namespace Tests\Feature;

use App\Dashboard\DashboardException;
use App\Dashboard\DashboardService;
use App\Dashboard\LookerUrl;
use App\Dashboard\ProfileAttribute;
use App\Dashboard\UnmatchedBehavior;
use App\Enums\Role;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Dashboard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Ported from DashboardServiceTest (mizan-server). Position = job title in Mizan. */
class DashboardServiceTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = 'https://datastudio.google.com/embed/reporting/fa17ff4f/page/rYuAG';

    private DashboardService $service;

    private ?Dashboard $current = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DashboardService;
    }

    public function test_filter_is_filled_from_the_profile(): void
    {
        $user = $this->user(area: 'AREA 2', division: 'Sales');
        $this->dashboard($this->filter('df25', 'AREA'), $this->filter('df30', 'DIVISION'));

        $this->assertSame($this->url(['df25' => ['AREA 2'], 'df30' => ['Sales']]), $this->service->forUser($user)[0]['url']);
    }

    public function test_empty_profile_field_means_no_filter_or_hidden(): void
    {
        $user = $this->user(area: null);
        $this->dashboard($this->filter('df25', 'AREA'));
        $this->assertSame(self::BASE, $this->service->forUser($user)[0]['url']);

        $this->current->filters()->update(['unmatched' => 'HIDE']);
        $this->assertSame([], $this->service->forUser($user));
    }

    public function test_filter_matches_branch_name_and_sales_code(): void
    {
        [$jakarta] = $this->branches();
        $user = $this->user(area: 'AREA 1', branch: $jakarta);
        $user->update(['marketing_name' => 'S001']);
        $this->dashboard($this->filter('df25', 'BRANCH'), $this->filter('df30', 'MARKETING_NAME'));

        $this->assertSame($this->url(['df25' => ['Jakarta Pusat'], 'df30' => ['S001']]), $this->service->forUser($user->fresh())[0]['url']);
    }

    public function test_button_values_come_from_the_system(): void
    {
        Area::create(['name' => 'AREA 1']);
        Area::create(['name' => 'AREA 2']);
        Area::create(['name' => 'OLD AREA', 'is_active' => false]);
        $user = $this->user(area: 'AREA 1', position: 'Kepala Sales');
        $this->dashboard($this->button($this->filter('df25', 'AREA'), 'Area', 'Kepala Sales'));

        // Not tied to anything: every active area; starts at All = every value in the dropdown
        $this->assertSame(
            [['paramId' => 'df25', 'label' => 'Area', 'values' => ['AREA 1', 'AREA 2'], 'selected' => null]],
            $this->service->forUser($user)[0]['filters'],
        );
        $this->assertSame($this->url(['df25' => ['AREA 1', 'AREA 2']]), $this->service->forUser($user)[0]['url']);
    }

    public function test_branch_button_only_offers_branches_of_the_users_area(): void
    {
        [$jakarta, , $bandung] = $this->branches();
        $head = $this->user(area: 'AREA 1', position: 'Kepala Area', branch: $jakarta);
        $id = $this->dashboard($this->button($this->filter('df25', 'BRANCH'), 'Branch', 'Kepala Area'));

        $dashboard = $this->service->forUser($head)[0];
        $this->assertSame(['Bogor', 'Jakarta Pusat'], $dashboard['filters'][0]['values']);
        // All = every branch of their area, never the whole company
        $this->assertSame($this->url(['df25' => ['Bogor', 'Jakarta Pusat']]), $dashboard['url']);

        $this->assertSame($this->url(['df25' => ['Bogor']]), $this->service->urlForUser($head, $id, ['df25' => 'Bogor'])['url']);
        $this->assertErrorCode('invalid_value', fn () => $this->service->urlForUser($head, $id, ['df25' => $bandung->name]));
    }

    public function test_button_user_without_choices_gets_their_profile(): void
    {
        $this->branches();
        $user = $this->user(area: null, position: 'Kepala Area');
        $id = $this->dashboard($this->button($this->filter('df25', 'BRANCH', 'HIDE'), 'Branch', 'Kepala Area'));

        $this->assertSame([], $this->service->forUser($user));
        $this->assertErrorCode('filter_not_allowed', fn () => $this->service->urlForUser($user, $id, ['df25' => 'Bogor']));
    }

    public function test_positions_without_the_button_get_their_profile_value(): void
    {
        [$jakarta] = $this->branches();
        $sales = $this->user(area: 'AREA 1', position: 'Sales', branch: $jakarta);
        $empty = $this->user(area: 'AREA 1', position: 'Sales');
        $id = $this->dashboard($this->button($this->filter('df25', 'BRANCH', 'HIDE'), 'Branch', 'Kepala Area'));

        $this->assertSame($this->url(['df25' => ['Jakarta Pusat']]), $this->service->forUser($sales)[0]['url']);
        $this->assertSame([], $this->service->forUser($sales)[0]['filters']);
        $this->assertErrorCode('filter_not_allowed', fn () => $this->service->urlForUser($sales, $id, ['df25' => 'Bogor']));

        $this->assertSame([], $this->service->forUser($empty));
    }

    public function test_save_requires_a_profile_attribute_and_keeps_the_settings(): void
    {
        $filter = ['paramId' => 'df25', 'userSelectable' => true, 'buttonLabel' => 'Branch', 'visiblePositions' => ['Kepala Area']];
        $this->assertErrorCode('invalid_attribute', fn () => $this->service->create('admin', ['title' => 'Penjualan', 'embedUrl' => self::BASE, 'filters' => [$filter]]));

        $saved = $this->service->create('admin', ['title' => 'Penjualan', 'embedUrl' => self::BASE, 'filters' => [[...$filter, 'attribute' => 'BRANCH', 'unmatched' => 'HIDE']]]);
        $saved = $saved->filters->first();
        $this->assertSame(ProfileAttribute::BRANCH, $saved->attribute);
        $this->assertSame(UnmatchedBehavior::HIDE, $saved->unmatched);
        $this->assertSame(['Kepala Area'], $saved->visiblePositions());
    }

    public function test_duplicate_filter_id_is_rejected(): void
    {
        $this->assertErrorCode('duplicate_param_id', fn () => $this->service->create('admin', [
            'title' => 'Penjualan',
            'embedUrl' => self::BASE,
            'filters' => [['paramId' => 'df25', 'attribute' => 'AREA'], ['paramId' => 'df25', 'attribute' => 'DIVISION']],
        ]));
    }

    public function test_embed_url_must_be_https(): void
    {
        $this->assertErrorCode('invalid_url', fn () => $this->service->create('admin', ['title' => 'Penjualan', 'embedUrl' => 'http://datastudio.google.com/x']));
    }

    public function test_a_change_made_with_plain_sql_reaches_the_next_request(): void
    {
        $user = $this->user(area: 'AREA 2');
        $this->dashboard($this->filter('df25', 'AREA'));
        $this->assertSame('Penjualan', $this->service->forUser($user)[0]['title']);

        // No updated_at change: the list is cached by the rows themselves
        DB::table('dashboards')->update(['title' => 'Penjualan Harian']);
        $this->assertSame('Penjualan Harian', (new DashboardService)->forUser($user)[0]['title']);

        DB::table('dashboard_filters')->update(['unmatched' => 'HIDE']);
        $this->assertSame($this->url(['df25' => ['AREA 2']]), (new DashboardService)->forUser($user)[0]['url']);
        $this->assertSame([], (new DashboardService)->forUser($this->user(area: null)));

        DB::table('dashboards')->update(['active' => false]);
        $this->assertSame([], (new DashboardService)->forUser($user));
    }

    public function test_api_returns_dashboards_for_the_user(): void
    {
        $user = $this->user(area: 'AREA 2');
        $this->dashboard($this->filter('df25', 'AREA'));

        $this->actingAs($user, 'api')->getJson('/api/dashboards')
            ->assertOk()
            ->assertJsonPath('0.title', 'Penjualan')
            ->assertJsonPath('0.url', $this->url(['df25' => ['AREA 2']]));

        $this->actingAs($user, 'api')->postJson('/api/dashboards/999/url', ['selections' => []])
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found');
    }

    private function assertErrorCode(string $code, callable $action): void
    {
        try {
            $action();
        } catch (DashboardException $e) {
            $this->assertSame($code, $e->errorCode);

            return;
        }
        $this->fail("Expected DashboardException with code $code");
    }

    /** @param  array<string, string[]>  $filters */
    private function url(array $filters): string
    {
        return LookerUrl::build(self::BASE, array_map(fn (array $values) => LookerUrl::filterValue(...LookerUrl::caseVariants(...$values)), $filters));
    }

    public function test_profile_value_is_sent_in_every_letter_case(): void
    {
        [$jakarta] = $this->branches();
        $user = $this->user(area: 'AREA 1', branch: $jakarta);
        $this->dashboard($this->filter('df25', 'BRANCH'));

        $url = $this->service->forUser($user)[0]['url'];
        $this->assertSame($this->url(['df25' => ['Jakarta Pusat']]), $url);
        $params = urldecode(urldecode($url));
        foreach (['Jakarta Pusat', 'JAKARTA PUSAT', 'jakarta pusat'] as $form) {
            $this->assertStringContainsString($form, $params);
        }
    }

    public function test_area_in_another_letter_case_still_finds_its_branches(): void
    {
        [$jakarta] = $this->branches();
        $head = $this->user(area: 'Area 1', position: 'Kepala Area', branch: $jakarta);
        $this->dashboard($this->button($this->filter('df25', 'BRANCH'), 'Branch', 'Kepala Area'));

        $this->assertSame(['Bogor', 'Jakarta Pusat'], $this->service->forUser($head)[0]['filters'][0]['values']);
    }

    public function test_picked_value_in_another_letter_case_is_accepted(): void
    {
        [$jakarta] = $this->branches();
        $head = $this->user(area: 'AREA 1', position: 'Kepala Area', branch: $jakarta);
        $id = $this->dashboard($this->button($this->filter('df25', 'BRANCH'), 'Branch', 'Kepala Area'));

        $this->assertSame(
            $this->url(['df25' => ['Bogor']]),
            $this->service->urlForUser($head, $id, ['df25' => 'BOGOR'])['url'],
        );
    }

    public function test_choices_that_differ_only_in_letter_case_are_one_choice(): void
    {
        $this->user(area: null, division: 'Sales');
        $this->user(area: null, division: 'Sales');
        $this->user(area: null, division: 'SALES');
        $this->user(area: null, division: 'Funding');

        $this->assertSame(['Funding', 'Sales'], ProfileAttribute::DIVISION->values());
    }

    /** Jakarta Pusat and Bogor in AREA 1, Bandung in AREA 2. */
    private function branches(): array
    {
        $area1 = Area::create(['name' => 'AREA 1']);
        $area2 = Area::create(['name' => 'AREA 2']);

        return [
            Branch::create(['code' => 'JKT', 'name' => 'Jakarta Pusat', 'area_id' => $area1->id]),
            Branch::create(['code' => 'BGR', 'name' => 'Bogor', 'area_id' => $area1->id]),
            Branch::create(['code' => 'BDG', 'name' => 'Bandung', 'area_id' => $area2->id]),
        ];
    }

    private function user(?string $area, ?string $division = null, ?string $position = null, ?Branch $branch = null): User
    {
        return User::create([
            'name' => 'A', 'email' => uniqid().'@b.c', 'role' => Role::User,
            'area' => $area, 'division' => $division, 'job_title' => $position, 'branch_id' => $branch?->id,
        ]);
    }

    private function filter(string $paramId, string $attribute, string $unmatched = 'NO_FILTER'): array
    {
        return ['param_id' => $paramId, 'attribute' => $attribute, 'unmatched' => $unmatched];
    }

    private function button(array $filter, string $label, string ...$positions): array
    {
        return [...$filter, 'user_selectable' => true, 'button_label' => $label, 'visible_positions' => $positions ? implode("\n", $positions) : null];
    }

    private function dashboard(array ...$filters): int
    {
        $this->current ??= Dashboard::create(['title' => 'Penjualan', 'embed_url' => self::BASE, 'created_by' => 'admin']);
        foreach ($filters as $i => $f) {
            $this->current->filters()->create([...$f, 'position' => $i]);
        }

        return $this->current->id;
    }
}
