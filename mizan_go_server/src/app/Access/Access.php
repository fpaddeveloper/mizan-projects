<?php

namespace App\Access;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use App\Models\UserGroup;

/**
 * What one person may do, worked out once per request from their groups. Super admins and admins may
 * do everything everywhere. Admin users only manage accounts and groups, but may hand out any permission;
 * their groups add nothing. Everyone else gets what their groups give, within each group's scope.
 */
final class Access
{
    /** @var array<string, true> */
    private array $permissions = [];

    /** @var array<string, array<int, true>|null> scoped permission => branch ids, null for every branch */
    private array $branches = [];

    private bool $everything;

    private bool $managesAccess;

    public function __construct(private User $user)
    {
        $this->everything = $user->is_active && in_array($user->role, [Role::SuperAdmin, Role::Admin], true);
        $this->managesAccess = $this->everything || ($user->is_active && $user->role === Role::AdminUser);
        if ($this->managesAccess && ! $this->everything) {
            $this->permissions = [Permission::UsersManage->value => true, Permission::GroupsManage->value => true];
        }
        if ($this->managesAccess || ! $user->is_active || ! $user->exists) {
            return;
        }

        $assignments = UserGroup::with('group', 'scopes')->where('user_id', $user->id)->get();
        foreach ($assignments as $assignment) {
            $covered = null;
            foreach ($assignment->group->permissions() as $permission) {
                $this->permissions[$permission->value] = true;
                if (! $permission->scoped()) {
                    continue;
                }
                $covered ??= $this->covered($assignment);
                $key = $permission->value;
                if (array_key_exists($key, $this->branches) && $this->branches[$key] === null) {
                    continue;
                }
                $this->branches[$key] = $covered === null ? null : ($this->branches[$key] ?? []) + $covered;
            }
        }
    }

    public function has(Permission $permission): bool
    {
        return $this->everything || isset($this->permissions[$permission->value]);
    }

    public function hasAny(Permission ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->has($permission)) {
                return true;
            }
        }

        return false;
    }

    /** Whether they may open the admin at all. */
    public function canUsePanel(): bool
    {
        return $this->everything || $this->permissions !== [];
    }

    public function isEverything(): bool
    {
        return $this->everything;
    }

    /** Super admins, admins and admin users may put any permission in a group and give any group. */
    public function managesAccess(): bool
    {
        return $this->managesAccess;
    }

    /** Whether they may put this permission in a group: their own, or any when they manage access. */
    public function mayGrant(Permission $permission): bool
    {
        return $this->managesAccess || $this->has($permission);
    }

    /**
     * Branches a scoped permission covers, joined over the permissions given: null for every branch, [] for none.
     *
     * @return list<int>|null
     */
    public function branchIds(Permission ...$permissions): ?array
    {
        if ($this->everything) {
            return null;
        }
        $ids = [];
        foreach ($permissions as $permission) {
            if (! $this->has($permission)) {
                continue;
            }
            if (array_key_exists($permission->value, $this->branches) && $this->branches[$permission->value] === null) {
                return null;
            }
            $covered = $this->branches[$permission->value] ?? [];
            $ids += $covered;
        }

        return array_keys($ids);
    }

    /** Whether a person working at this branch (the maker, the RM) is within the permission's scope. */
    public function covers(Permission $permission, ?int $branchId): bool
    {
        $ids = $this->branchIds($permission);

        return $ids === null || ($branchId !== null && in_array($branchId, $ids, true));
    }

    /** The first admin page they may open, for when the overview is not for them. */
    public function homeRoute(): string
    {
        $pages = [
            'rm-workstation' => [Permission::WorkstationView],
            'users.index' => [Permission::UsersManage],
            'groups.index' => [Permission::GroupsManage],
            'dashboards.index' => [Permission::DashboardManage],
            'dashboards.reports' => [Permission::DashboardReports],
            'race-data' => [Permission::RaceUpload],
            'notifications.index' => [Permission::PushSend],
            'campaigns.index' => [Permission::CampaignManage],
            'help.index' => [Permission::HelpManage],
            'login-screen.index' => [Permission::LoginScreenManage],
            'customers.index' => [Permission::CustomerData],
            'branches.index' => [Permission::MasterManage],
            'activity' => [Permission::ActivityView],
            'help.helpdesk' => [Permission::SystemManage],
        ];
        foreach ($pages as $route => $needed) {
            if ($this->hasAny(...$needed)) {
                return $route;
            }
        }

        return 'profile';
    }

    /** @return list<string> */
    public function list(): array
    {
        return $this->everything
            ? array_map(fn (Permission $p) => $p->value, Permission::cases())
            : array_keys($this->permissions);
    }

    /** @return array<int, true>|null */
    private function covered(UserGroup $assignment): ?array
    {
        $own = $this->user->branch_id;
        $ids = match ($assignment->scope_type) {
            ScopeType::All => null,
            ScopeType::OwnBranch => $own ? [$own] : [],
            ScopeType::OwnArea => ($area = $own ? Branch::whereKey($own)->value('area_id') : null)
                ? Branch::where('area_id', $area)->pluck('id')->all()
                : [],
            ScopeType::Branches => $assignment->scopes->pluck('branch_id')->filter()->all(),
            ScopeType::Areas => Branch::whereIn('area_id', $assignment->scopes->pluck('area_id')->filter())->pluck('id')->all(),
            // A scoped permission given without a scope covers nobody
            default => [],
        };

        return $ids === null ? null : array_fill_keys(array_map('intval', $ids), true);
    }
}
