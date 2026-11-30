<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Race\RaceBoardService;
use App\Race\RaceMetric;
use App\Race\RacePeriod;
use App\Race\RaceScope;
use App\Workstation\Workstation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Sales race leaderboard for the app. "Me" is the signed-in user's sales code (marketing_name).
 * The ranking comes in pages: `offset` + `limit` (the trend is only sent with the first page).
 */
class RaceController extends Controller
{
    public function board(Request $request, RaceBoardService $race): JsonResponse
    {
        $data = $request->validate($this->rankingRules() + [
            'offset' => ['sometimes', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:'.config('race.max_page')],
        ]);

        return response()->json($race->board(
            $request->user()->marketing_name,
            ...$this->ranking($data),
            offset: (int) ($data['offset'] ?? 0),
            limit: isset($data['limit']) ? (int) $data['limit'] : null,
        ));
    }

    /** People in the same ranking whose name or sales code contains `q`, with their rank. */
    public function search(Request $request, RaceBoardService $race): JsonResponse
    {
        $data = $request->validate($this->rankingRules() + [
            'q' => ['required', 'string', 'max:100'],
        ]);

        return response()->json($race->search(
            $request->user()->marketing_name,
            ...$this->ranking($data),
            term: $data['q'],
        ));
    }

    private function rankingRules(): array
    {
        return [
            'scope' => ['sometimes', Rule::enum(RaceScope::class)],
            'period' => ['sometimes', Rule::enum(RacePeriod::class)],
            'metric' => ['sometimes', Rule::enum(RaceMetric::class)],
        ];
    }

    /** @return array{scope: RaceScope, period: RacePeriod, metric: RaceMetric} */
    private function ranking(array $data): array
    {
        return [
            'scope' => RaceScope::from($data['scope'] ?? RaceScope::MyRole->value),
            'period' => RacePeriod::from($data['period'] ?? RacePeriod::Today->value),
            'metric' => RaceMetric::from($data['metric'] ?? RaceMetric::Acquisition->value),
        ];
    }

    /** The signed-in user's own race numbers and monthly history, for their profile. */
    public function portfolio(Request $request, RaceBoardService $race, Workstation $workstation): JsonResponse
    {
        // The RM Workstation tabs under the chart, from the admin's upload; the app hides them when there are none
        return response()->json($race->portfolio($request->user()->marketing_name) + [
            'rm_workstation' => $workstation->forUser($request->user()),
        ]);
    }
}
