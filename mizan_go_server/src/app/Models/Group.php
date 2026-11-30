<?php

namespace App\Models;

use App\Access\Permission;
use App\Live\LiveUpdates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A named set of permissions, given to people with a scope (see UserGroup) */
class Group extends Model
{
    protected $fillable = ['name', 'description'];

    protected static function booted(): void
    {
        // Before the memberships go with it
        static::deleting(fn (Group $group) => $group->membersChanged());
    }

    /** The members' permissions changed: their phones load the profile again. */
    public function membersChanged(): void
    {
        app(LiveUpdates::class)->users($this->members()->pluck('user_id'), LiveUpdates::PROFILE);
    }

    public function members(): HasMany
    {
        return $this->hasMany(UserGroup::class);
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return DB::table('group_permissions')->where('group_id', $this->id)->pluck('permission')
            ->map(fn ($p) => Permission::tryFrom($p))->filter()->sortBy(fn (Permission $p) => array_search($p, Permission::cases(), true))->values()->all();
    }

    /** @param  list<Permission>  $permissions */
    public function setPermissions(array $permissions): void
    {
        DB::transaction(function () use ($permissions) {
            DB::table('group_permissions')->where('group_id', $this->id)->delete();
            DB::table('group_permissions')->insert(array_map(
                fn (Permission $p) => ['group_id' => $this->id, 'permission' => $p->value],
                array_values(array_unique($permissions, SORT_REGULAR)),
            ));
        });
        $this->membersChanged();
    }

    public function needsScope(): bool
    {
        return collect($this->permissions())->contains(fn (Permission $p) => $p->scoped());
    }
}
