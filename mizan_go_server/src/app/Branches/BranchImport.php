<?php

namespace App\Branches;

use App\Models\Area;
use App\Models\Branch;
use App\Services\UserDirectory;
use Illuminate\Support\Facades\DB;

/**
 * Brings the branch master data in line with the bank's list, matched by code. Users keep their branch:
 * a new name or area reaches them through the branch. Branches are never removed, since that would take
 * the branch off every profile; ones the file doesn't have can be deactivated.
 */
final class BranchImport
{
    public function __construct(private UserDirectory $directory) {}

    public function plan(BranchFile $file): BranchPlan
    {
        $plan = new BranchPlan;
        $plan->problems = $file->problems;
        $areas = Area::pluck('name')->mapWithKeys(fn ($name) => [mb_strtoupper($name) => $name]);
        $branches = Branch::with('area')->withCount('users')->get()->keyBy(fn (Branch $b) => mb_strtoupper($b->code));

        foreach ($file->rows as $code => $row) {
            if (! isset($areas[$row['area']]) && ! in_array($row['area'], $plan->newAreas, true)) {
                $plan->newAreas[] = $row['area'];
            }
            $branch = $branches[$code] ?? null;
            if (! $branch) {
                $plan->added[] = $row;

                continue;
            }
            $changes = [];
            // The bank writes names in capitals; Mizan's own way of writing the same name is kept
            if (mb_strtoupper(preg_replace('/\s+/', ' ', trim($branch->name))) !== mb_strtoupper($row['name'])) {
                $changes['name'] = [$branch->name, $row['name']];
            }
            if (mb_strtoupper((string) $branch->area?->name) !== $row['area']) {
                $changes['area'] = [$branch->area?->name, $areas[$row['area']] ?? $row['area']];
            }
            if (! $branch->is_active) {
                $changes['active'] = [false, true];
            }
            if ($changes) {
                $plan->changed[] = ['branch' => $branch, 'row' => $row, 'changes' => $changes];
            } else {
                $plan->unchanged++;
            }
        }

        $plan->missing = $branches->filter(fn (Branch $b) => $b->is_active && ! isset($file->rows[mb_strtoupper($b->code)]))
            ->sortBy('code')->values();

        return $plan;
    }

    /** @return array{added: int, changed: int, deactivated: int, warning: ?string} */
    public function apply(BranchPlan $plan, bool $deactivateMissing): array
    {
        $moved = [];
        DB::transaction(function () use ($plan, $deactivateMissing, &$moved) {
            $areaIds = Area::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtoupper($name) => $id])->all();
            foreach ($plan->newAreas as $name) {
                $areaIds[$name] = Area::create(['name' => $name, 'is_active' => true])->id;
            }

            foreach ($plan->added as $row) {
                Branch::create(['code' => $row['code'], 'name' => $row['name'], 'area_id' => $areaIds[$row['area']], 'is_active' => true]);
            }
            foreach ($plan->changed as ['branch' => $branch, 'row' => $row, 'changes' => $changes]) {
                $branch->fill(array_filter([
                    'name' => isset($changes['name']) ? $row['name'] : null,
                    'area_id' => isset($changes['area']) ? $areaIds[$row['area']] : null,
                    'is_active' => isset($changes['active']) ? true : null,
                ], fn ($v) => $v !== null))->save();
                if (isset($changes['area'])) {
                    $moved[] = $branch->id;
                }
            }
            if ($deactivateMissing && $plan->missing->isNotEmpty()) {
                Branch::whereIn('id', $plan->missing->pluck('id'))->update(['is_active' => false]);
            }
        });

        // Users of a branch that moved get its new area, in Mizan and in Keycloak
        $warning = $moved ? $this->directory->syncBranchUsers($moved) : null;

        return [
            'added' => count($plan->added),
            'changed' => count($plan->changed),
            'deactivated' => $deactivateMissing ? $plan->missing->count() : 0,
            'warning' => $warning,
        ];
    }
}
