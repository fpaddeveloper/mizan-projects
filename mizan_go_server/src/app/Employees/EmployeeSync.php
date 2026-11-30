<?php

namespace App\Employees;

use App\Enums\Role;
use App\Keycloak\KeycloakException;
use App\Models\Branch;
use App\Models\EmployeeImport;
use App\Models\OfficeAlias;
use App\Models\User;
use App\Services\UserDirectory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Brings the HR employee file into the users: new people become users without an email (they link
 * their own login when they sign up), changed positions, divisions and offices are copied, and
 * people the file no longer has are marked so an admin can deactivate them.
 */
final class EmployeeSync
{
    public function __construct(private UserDirectory $directory) {}

    /**
     * @param  array<string, int|string|null>  $offices  Office name => branch id an admin picked for it
     */
    public function plan(EmployeeFile $file, array $offices = []): EmployeePlan
    {
        $plan = new EmployeePlan;
        $plan->problems = $file->problems;
        $matcher = new OfficeMatcher;
        $branchOf = function (string $office) use ($matcher, $offices): ?int {
            $picked = $offices[$office] ?? null;

            return filled($picked) ? (int) $picked : $matcher->branchId($office);
        };

        // Sign-ups not approved yet are not employees of Mizan, whatever NIP they typed
        $people = User::whereNull('signup_status')->get();
        $byNip = $people->whereNotNull('nip')->keyBy(fn (User $u) => Names::nip($u->nip));
        $withoutNip = $people->whereNull('nip')->groupBy(fn (User $u) => Names::person($u->name).'|'.$u->branch_id);
        $taken = [];

        foreach ($file->rows as $row) {
            $branchId = $branchOf($row->office);
            if ($branchId === null && $row->office !== '') {
                $plan->unknownOffices[$row->office] = ($plan->unknownOffices[$row->office] ?? 0) + 1;
            }

            $user = $byNip->get($row->nip);
            if (! $user && $branchId) {
                // Registered before by hand, without a NIP: same name in the same branch
                $user = $withoutNip->get(Names::person($row->name).'|'.$branchId)?->first(fn (User $u) => ! isset($taken[$u->id]));
            }
            if (! $user) {
                $plan->added[] = ['row' => $row, 'branch_id' => $branchId];

                continue;
            }
            $taken[$user->id] = true;
            $changes = $this->changes($user, $row, $branchId);
            $changes === []
                ? $plan->unchanged[] = ['user' => $user, 'row' => $row]
                : $plan->changed[] = ['user' => $user, 'row' => $row, 'changes' => $changes];
        }

        return $plan;
    }

    /**
     * @param  array<string, int|string|null>  $offices  saved as aliases, so the next file needs no picking
     * @return array{added: int, changed: int, unchanged: int, unknown_offices: int, failed: int}
     */
    public function apply(EmployeePlan $plan, ?User $by, string $fileName, array $offices = []): array
    {
        foreach ($offices as $office => $branchId) {
            if (filled($branchId) && Branch::whereKey($branchId)->exists()) {
                OfficeAlias::updateOrCreate(['name' => mb_substr(trim($office), 0, 150)], ['branch_id' => (int) $branchId]);
            }
        }

        $now = now();
        $areas = Branch::with('area')->get()->mapWithKeys(fn (Branch $b) => [$b->id => $b->area?->name]);
        // Saved first, so the positions this file changes can point at it
        $import = EmployeeImport::create(['file_name' => mb_substr($fileName, 0, 255), 'user_id' => $by?->id, 'summary' => $plan->summary()]);

        $failed = PositionHistory::from($import, fn () => $this->write($plan, $now, $areas));

        $summary = [...$plan->summary(), 'failed' => $failed];
        $import->update(['summary' => $summary]);

        return $summary;
    }

    /**
     * @param  Collection<int, ?string>  $areas  branch id => area name
     * @return int how many changes Keycloak refused
     */
    private function write(EmployeePlan $plan, Carbon $now, Collection $areas): int
    {
        DB::transaction(function () use ($plan, $now, $areas) {
            foreach ($plan->added as ['row' => $row, 'branch_id' => $branchId]) {
                User::create([
                    'name' => $row->name,
                    'nip' => $row->nip,
                    'nip_formatted' => $row->nipFormatted,
                    'job_title' => $row->jobTitle,
                    'division' => $row->division,
                    'branch_id' => $branchId,
                    'area' => $branchId ? $areas[$branchId] : null,
                    'role' => Role::User,
                    'is_active' => true,
                ])->forceFill(['hr_seen_at' => $now])->save();
            }
            foreach ($plan->unchanged as ['user' => $user, 'row' => $row]) {
                $user->forceFill(['hr_seen_at' => $now, 'nip_formatted' => $row->nipFormatted])->saveQuietly();
            }
        });

        // One by one: a linked account changes in Keycloak first, so a failure there leaves that person as they were
        $failed = 0;
        foreach ($plan->changed as ['user' => $user, 'row' => $row, 'changes' => $changes]) {
            try {
                $this->directory->applyEmployeeData($user, array_map(fn ($pair) => $pair[1], $changes));
                $user->forceFill(['hr_seen_at' => $now, 'nip_formatted' => $row->nipFormatted])->saveQuietly();
            } catch (KeycloakException $e) {
                report($e);
                $failed++;
            }
        }

        return $failed;
    }

    /** @return array<string, array{0: mixed, 1: mixed}> field => [now, from the file] */
    private function changes(User $user, EmployeeRow $row, ?int $branchId): array
    {
        $changes = [];
        if ($user->nip !== $row->nip) {
            $changes['nip'] = [$user->nip, $row->nip];
        }
        // Only a really different name; the way it is capitalised stays as the person wrote it
        if (Names::person($user->name) !== Names::person($row->name)) {
            $changes['name'] = [$user->name, $row->name];
        }
        if ($user->job_title !== $row->jobTitle) {
            $changes['job_title'] = [$user->job_title, $row->jobTitle];
        }
        if ($user->division !== $row->division) {
            $changes['division'] = [$user->division, $row->division];
        }
        // An office that matches no branch doesn't take a branch away
        if ($branchId !== null && $user->branch_id !== $branchId) {
            $changes['branch_id'] = [$user->branch_id, $branchId];
        }

        return $changes;
    }
}
