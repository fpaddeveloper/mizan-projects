<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\SalesPerson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class RaceApiTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();

        $people = [
            ['1617', 'Wini Inggrianti', 'PBRM'],
            ['1618', 'Andi Lesmana', 'PBRM'],
            ['1619', 'Maya Sari', 'PBRM'],
            ['1620', 'Rudi Arman', 'PBRM'],
            ['2001', 'Hendra Kusuma', 'HFO'],
        ];
        foreach ($people as [$code, $name, $role]) {
            SalesPerson::create(['marketing_name' => $code, 'sales_name' => $name, 'kode_jabatan' => $role]);
        }

        // Month-end values (Rupiah): Dec 2025 is last season and must be ignored
        $values = [
            'position' => [
                '2025-12-31' => ['1617' => 99, '1618' => 1, '1619' => 1, '1620' => 1, '2001' => 1],
                '2026-01-31' => ['1617' => 10, '1618' => 30, '1619' => 20, '1620' => 5, '2001' => 50],
                '2026-02-28' => ['1617' => 40, '1618' => 35, '1619' => 25, '1620' => 8, '2001' => 60],
            ],
            'acquisition' => [
                '2025-12-31' => ['1617' => 999],
                '2026-01-31' => ['1617' => 100, '1618' => 300, '1620' => 50],
                '2026-02-28' => ['1617' => 250, '1618' => 10, '1620' => 20],
            ],
        ];
        foreach ($values as $metric => $byDate) {
            foreach ($byDate as $date => $people) {
                foreach ($people as $code => $volume) {
                    DB::table('sales_volumes')->insert([
                        'metric' => $metric, 'marketing_name' => $code, 'date' => $date, 'volume' => $volume,
                    ]);
                }
            }
        }

        $this->me = User::create(['name' => 'Rudi', 'email' => 'rudi@test.id', 'role' => Role::User, 'marketing_name' => '1620']);
    }

    private function race(array $query = []): TestResponse
    {
        return $this->actingAs($this->me, 'api')->getJson('/api/race?'.http_build_query($query));
    }

    public function test_requires_login(): void
    {
        $this->getJson('/api/race')->assertUnauthorized();
    }

    public function test_position_today_for_my_role_uses_the_latest_month(): void
    {
        $this->race(['metric' => 'position'])
            ->assertOk()
            ->assertJsonPath('as_of', '2026-02-28')
            ->assertJsonPath('season_year', 2026)
            ->assertJsonPath('scope_label', 'PBRM only')
            ->assertJsonPath('participants', 4)
            ->assertJsonPath('standings.0.marketing_name', '1617')
            ->assertJsonPath('standings.0.value', 40)
            ->assertJsonPath('standings.1.marketing_name', '1618')
            ->assertJsonPath('me.rank', 4)
            ->assertJsonPath('me.name', 'Rudi Arman')
            ->assertJsonPath('trend', []);
    }

    public function test_top_person_includes_every_role(): void
    {
        $this->race(['scope' => 'top_person', 'metric' => 'position'])
            ->assertJsonPath('scope_label', 'PBRM & HFO')
            ->assertJsonPath('participants', 5)
            ->assertJsonPath('standings.0.marketing_name', '2001')
            ->assertJsonPath('standings.0.role', 'HFO');
    }

    public function test_top_person_label_follows_the_roles_in_the_data(): void
    {
        foreach (['3001' => 'Senior', '3002' => 'Junior', '3003' => 'Junior'] as $code => $role) {
            SalesPerson::create(['marketing_name' => $code, 'sales_name' => "Sales {$code}", 'kode_jabatan' => $role]);
            DB::table('sales_volumes')->insert(['metric' => 'position', 'marketing_name' => $code, 'date' => '2026-02-28', 'volume' => 1]);
        }

        // Most people first: 4 PBRM, 2 Junior, then HFO and Senior with one each (by name)
        $this->race(['scope' => 'top_person', 'metric' => 'position'])
            ->assertJsonPath('scope_label', 'PBRM, Junior, HFO +1');
        $this->race(['metric' => 'position'])->assertJsonPath('scope_label', 'PBRM only');
    }

    public function test_people_without_a_name_are_not_ranked(): void
    {
        // A CSV row with only a code and a value: no name
        SalesPerson::create(['marketing_name' => '9999', 'kode_jabatan' => 'PBRM']);
        DB::table('sales_volumes')->insert(['metric' => 'position', 'marketing_name' => '9999', 'date' => '2026-02-28', 'volume' => 1000]);

        $this->race(['scope' => 'top_person', 'metric' => 'position'])
            ->assertJsonPath('participants', 5)
            ->assertJsonPath('standings.0.marketing_name', '2001');
        $this->race(['metric' => 'position'])->assertJsonPath('participants', 4);
    }

    public function test_acquisition_season_adds_up_the_months_since_january(): void
    {
        $response = $this->race(['metric' => 'acquisition', 'period' => 'season'])->assertOk();

        // 1617: 100 + 250 = 350, 1618: 300 + 10 = 310, 1620: 50 + 20 = 70 (Dec 2025 ignored)
        $response->assertJsonPath('standings.0.marketing_name', '1617')
            ->assertJsonPath('standings.0.value', 350)
            ->assertJsonPath('standings.1.value', 310)
            ->assertJsonPath('me.value', 70);

        $trend = collect($response->json('trend'))->keyBy('marketing_name');
        $this->assertEquals([100, 350], $trend['1617']['monthly']);
        $this->assertEquals([50, 70], $trend['1620']['monthly']);
    }

    public function test_acquisition_today_is_the_latest_month_only(): void
    {
        $this->race(['metric' => 'acquisition'])
            ->assertJsonPath('standings.0.marketing_name', '1617')
            ->assertJsonPath('standings.0.value', 250)
            ->assertJsonPath('me.value', 20);
    }

    public function test_position_season_ranks_by_latest_month_with_monthly_trend(): void
    {
        $response = $this->race(['period' => 'season', 'metric' => 'position'])->assertOk()
            ->assertJsonPath('standings.0.marketing_name', '1617');

        $trend = collect($response->json('trend'));
        $this->assertSame(['1617', '1618', '1619', '1620'], $trend->pluck('marketing_name')->all());
        $this->assertEquals([10, 40], $trend->first()['monthly']);
    }

    public function test_user_without_sales_code_sees_everyone_and_no_own_row(): void
    {
        $this->me->update(['marketing_name' => null]);

        $this->race(['metric' => 'position'])
            ->assertJsonPath('scope_label', 'PBRM & HFO')
            ->assertJsonPath('participants', 5)
            ->assertJsonPath('me', null);
    }

    public function test_defaults_to_acquisition(): void
    {
        $this->race()->assertJsonPath('metric', 'acquisition');
    }

    public function test_pages_through_the_ranking_and_always_returns_me(): void
    {
        $first = $this->race(['scope' => 'top_person', 'metric' => 'position', 'period' => 'season', 'limit' => 2])
            ->assertJsonPath('participants', 5)
            ->assertJsonPath('offset', 0)
            ->assertJsonCount(2, 'standings')
            ->assertJsonPath('me.rank', 5);
        $this->assertNotEmpty($first->json('trend'));

        $this->race(['scope' => 'top_person', 'metric' => 'position', 'period' => 'season', 'offset' => 4, 'limit' => 2])
            ->assertJsonPath('offset', 4)
            ->assertJsonCount(1, 'standings')
            ->assertJsonPath('standings.0.rank', 5)
            ->assertJsonPath('me.rank', 5)
            ->assertJsonPath('trend', []);

        $this->race(['limit' => 500])->assertUnprocessable();
    }

    public function test_search_finds_people_by_name_or_code_with_their_rank(): void
    {
        $search = fn (array $query) => $this->actingAs($this->me, 'api')
            ->getJson('/api/race/search?'.http_build_query($query));

        // "an" matches Wini Inggrianti, Andi Lesmana and Rudi Arman, best first
        $search(['q' => 'AN', 'scope' => 'top_person', 'metric' => 'position'])
            ->assertOk()
            ->assertJsonCount(3, 'results')
            ->assertJsonPath('results.0.marketing_name', '1617')
            ->assertJsonPath('results.0.rank', 2)
            ->assertJsonPath('results.2.marketing_name', '1620')
            ->assertJsonPath('results.2.rank', 5);

        // My Role leaves out the HFO person
        $search(['q' => 'hendra', 'metric' => 'position'])->assertJsonCount(0, 'results');

        $search(['q' => '1619', 'metric' => 'position'])
            ->assertJsonPath('results.0.name', 'Maya Sari')
            ->assertJsonPath('results.0.rank', 3);

        $search([])->assertUnprocessable();
    }

    public function test_rejects_unknown_options(): void
    {
        $this->race(['metric' => 'reward'])->assertUnprocessable();
    }

    public function test_portfolio_has_my_numbers_ranks_and_last_12_months(): void
    {
        $res = $this->actingAs($this->me, 'api')->getJson('/api/race/portfolio')
            ->assertOk()
            ->assertJsonPath('marketing_name', '1620')
            ->assertJsonPath('role', 'PBRM');

        $position = collect($res->json('metrics'))->firstWhere('metric', 'position');
        $this->assertSame('2026-02-28', $position['as_of']);
        $this->assertEqualsWithDelta(8, $position['current'], 0.001);
        $this->assertEqualsWithDelta(5, $position['previous'], 0.001);
        $this->assertEqualsWithDelta(8, $position['season'], 0.001);
        $this->assertSame(['rank' => 4, 'of' => 4, 'label' => 'PBRM'], $position['rank_role']);
        $this->assertSame(['rank' => 5, 'of' => 5], $position['rank_all']);
        $this->assertCount(12, $position['months']);
        $this->assertSame(['month' => '2025-03', 'value' => null], $position['months'][0]);
        $this->assertSame('2025-12', $position['months'][9]['month']);
        $this->assertEqualsWithDelta(1, $position['months'][9]['value'], 0.001);
        $this->assertSame('2026-02', $position['months'][11]['month']);

        // Acquisition is a flow: the season adds this year's months up
        $acquisition = collect($res->json('metrics'))->firstWhere('metric', 'acquisition');
        $this->assertTrue($acquisition['cumulative']);
        $this->assertEqualsWithDelta(20, $acquisition['current'], 0.001);
        $this->assertEqualsWithDelta(50, $acquisition['previous'], 0.001);
        $this->assertEqualsWithDelta(70, $acquisition['season'], 0.001);
        $this->assertSame(['rank' => 2, 'of' => 3, 'label' => 'PBRM'], $acquisition['rank_role']);
    }

    public function test_portfolio_without_a_sales_code_still_answers(): void
    {
        $nobody = User::create(['name' => 'Tanpa Kode', 'email' => 'nokode@test.id']);

        $res = $this->actingAs($nobody, 'api')->getJson('/api/race/portfolio')
            ->assertOk()
            ->assertJsonPath('marketing_name', null)
            ->assertJsonPath('role', null);

        $position = collect($res->json('metrics'))->firstWhere('metric', 'position');
        $this->assertNull($position['current']);
        $this->assertNull($position['season']);
        $this->assertNull($position['rank_role']);
        $this->assertSame(['rank' => null, 'of' => 5], $position['rank_all']);
    }
}
