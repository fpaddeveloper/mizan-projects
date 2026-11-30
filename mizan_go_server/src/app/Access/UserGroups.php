<?php

namespace App\Access;

use App\Live\LiveUpdates;
use App\Models\Area;
use App\Models\Branch;
use App\Models\Group;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gives people groups, each with its scope. Someone who is not an admin can only hand out, change or take
 * away groups whose permissions they have themselves, and never their own.
 */
final class UserGroups
{
    /**
     * @param  list<array{group_id: int|string, scope_type?: ?string, branch_ids?: list<int|string>, area_ids?: list<int|string>}>  $assignments
     *
     * @throws ValidationException keyed assignments.N.field
     */
    public function sync(User $user, array $assignments, User $by): void
    {
        $this->save($user, $this->prepare($user, $user->branch_id, $assignments, $by), $by);
    }

    /**
     * Checks the assignments without saving, so a form can stop before anything else changes.
     * $user is null for someone not saved yet.
     *
     * @return array<int, array{scope: ?ScopeType, branches: list<int>, areas: list<int>}> group id => what to save
     *
     * @throws ValidationException
     */
    public function prepare(?User $user, ?int $branchId, array $assignments, User $by): array
    {
        $current = $user ? UserGroup::with('scopes')->where('user_id', $user->id)->get()->keyBy('group_id') : collect();
        $groups = Group::whereIn('id', array_map('intval', array_column($assignments, 'group_id')))->get()->keyBy('id');
        $wanted = [];
        $errors = [];

        foreach (array_values($assignments) as $i => $a) {
            $group = $groups->get((int) $a['group_id']);
            if (! $group) {
                $errors["assignments.$i.group_id"] = 'Pick a group.';

                continue;
            }
            if (isset($wanted[$group->id])) {
                $errors["assignments.$i.group_id"] = 'This group is already given.';

                continue;
            }
            $scope = null;
            $branches = $areas = [];
            if ($group->needsScope()) {
                $scope = ScopeType::tryFrom((string) ($a['scope_type'] ?? ''));
                $branches = Branch::whereIn('id', array_map('intval', $a['branch_ids'] ?? []))->pluck('id')->all();
                $areas = Area::whereIn('id', array_map('intval', $a['area_ids'] ?? []))->pluck('id')->all();
                $problem = match (true) {
                    $scope === null => 'Pick which branches this group covers.',
                    $scope === ScopeType::Branches && $branches === [] => 'Pick at least one branch.',
                    $scope === ScopeType::Areas && $areas === [] => 'Pick at least one area.',
                    in_array($scope, [ScopeType::OwnBranch, ScopeType::OwnArea], true) && ! $branchId => 'This person has no branch, so pick the branches.',
                    default => null,
                };
                if ($problem) {
                    $errors["assignments.$i.scope_type"] = $problem;

                    continue;
                }
            }
            $wanted[$group->id] = [
                'scope' => $scope,
                'branches' => $scope === ScopeType::Branches ? $branches : [],
                'areas' => $scope === ScopeType::Areas ? $areas : [],
            ];
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $touched = collect(array_keys($wanted))->merge($current->keys())->unique()
            ->filter(fn ($groupId) => ! isset($wanted[$groupId]) || ! $current->has($groupId) || $this->differs($current[$groupId], $wanted[$groupId]));
        $this->authorize($user, $by, Group::whereIn('id', $touched)->get());

        return $wanted;
    }

    /** @param  array<int, array{scope: ?ScopeType, branches: list<int>, areas: list<int>}>  $wanted  from prepare() */
    public function save(User $user, array $wanted, User $by): void
    {
        $current = UserGroup::with('scopes')->where('user_id', $user->id)->get()->keyBy('group_id');
        DB::transaction(function () use ($user, $by, $current, $wanted) {
            UserGroup::where('user_id', $user->id)->whereNotIn('group_id', array_keys($wanted))->delete();
            foreach ($wanted as $groupId => $w) {
                $row = $current->get($groupId);
                if ($row && ! $this->differs($row, $w)) {
                    continue;
                }
                $row ??= new UserGroup(['user_id' => $user->id, 'group_id' => $groupId]);
                $row->fill(['scope_type' => $w['scope'], 'assigned_by' => $by->id])->save();
                $row->scopes()->delete();
                foreach ($w['branches'] as $id) {
                    $row->scopes()->create(['branch_id' => $id]);
                }
                foreach ($w['areas'] as $id) {
                    $row->scopes()->create(['area_id' => $id]);
                }
            }
        });
        $user->forgetAccess();
        app(LiveUpdates::class)->users([$user->id], LiveUpdates::PROFILE);
    }

    /** Whether $by may give or take away this group at all, for showing it in the form. */
    public function mayHandOut(User $by, Group $group): bool
    {
        $access = $by->access();

        return $access->managesAccess() || collect($group->permissions())->every(fn (Permission $p) => $access->has($p));
    }

    /** @param  Collection<int, Group>  $groups */
    private function authorize(?User $user, User $by, $groups): void
    {
        if ($groups->isEmpty() || $by->access()->managesAccess()) {
            return;
        }
        if ($user?->is($by)) {
            throw ValidationException::withMessages(['assignments' => 'You cannot change your own groups.']);
        }
        $denied = $groups->reject(fn (Group $g) => $this->mayHandOut($by, $g));
        if ($denied->isNotEmpty()) {
            throw ValidationException::withMessages(['assignments' => 'You can only give groups whose permissions you have yourself: '.$denied->pluck('name')->join(', ').'.']);
        }
    }

    private function differs(UserGroup $row, array $wanted): bool
    {
        return $row->scope_type !== $wanted['scope']
            || $row->scopes->pluck('branch_id')->filter()->sort()->values()->all() !== collect($wanted['branches'])->sort()->values()->all()
            || $row->scopes->pluck('area_id')->filter()->sort()->values()->all() !== collect($wanted['areas'])->sort()->values()->all();
    }
}
