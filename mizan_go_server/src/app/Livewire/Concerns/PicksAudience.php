<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use App\Push\Audience;
use Livewire\Attributes\Computed;

/**
 * The "who gets it" picker shared by notifications, campaigns, help topics and dashboards: everyone, or divisions, areas,
 * branches, job titles, roles and named people. The view is `livewire.partials.audience-picker`.
 */
trait PicksAudience
{
    public bool $everyone = false;

    public array $divisions = [];

    public array $areas = [];

    public array $branches = [];

    public array $jobTitles = [];

    public array $roles = [];

    public array $userIds = [];

    public string $userSearch = '';

    public function addUser(int $id): void
    {
        $user = User::where('is_active', true)->findOrFail($id);
        $this->userIds = array_values(array_unique([...$this->userIds, $user->id]));
        $this->userSearch = '';
    }

    public function removeUser(int $id): void
    {
        $this->userIds = array_values(array_diff($this->userIds, [$id]));
    }

    #[Computed]
    public function audience(): Audience
    {
        return Audience::fromArray([
            'everyone' => $this->everyone,
            'divisions' => $this->divisions,
            'areas' => $this->areas,
            'branches' => $this->branches,
            'job_titles' => $this->jobTitles,
            'roles' => $this->roles,
            'users' => $this->userIds,
        ]);
    }

    protected function fillAudience(Audience $audience): void
    {
        $this->everyone = $audience->everyone;
        $this->divisions = $audience->divisions;
        $this->areas = $audience->areas;
        $this->branches = $audience->branches;
        $this->jobTitles = $audience->jobTitles;
        $this->roles = $audience->roles;
        $this->userIds = $audience->users;
    }

    /** What the picker view needs. */
    protected function audienceOptions(): array
    {
        $distinct = fn (string $column) => User::where('is_active', true)->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->orderBy($column)->pluck($column);

        $search = trim($this->userSearch);

        return [
            'divisionOptions' => $distinct('division'),
            'areaOptions' => $distinct('area'),
            'jobTitleOptions' => $distinct('job_title'),
            'branchOptions' => Branch::where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
            'roleOptions' => Role::cases(),
            'picked' => User::whereIn('id', $this->userIds)->orderBy('name')->get(['id', 'name', 'nip', 'email', 'division', 'avatar_path']),
            'results' => mb_strlen($search) >= 2
                ? User::where('is_active', true)->search($search)->whereNotIn('id', $this->userIds)->orderBy('name')->limit(6)->get()
                : collect(),
        ];
    }
}
