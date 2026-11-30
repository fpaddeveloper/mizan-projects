<?php

namespace App\Push;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who a notification goes to, as picked in the admin. Either everyone, or anyone who
 * matches at least one pick (a division, area, branch, job title, role, or a named person).
 * Only active users ever receive anything.
 */
final class Audience
{
    /**
     * @param  string[]  $divisions
     * @param  string[]  $areas
     * @param  int[]  $branches
     * @param  string[]  $jobTitles
     * @param  string[]  $roles
     * @param  int[]  $users
     */
    public function __construct(
        public bool $everyone = false,
        public array $divisions = [],
        public array $areas = [],
        public array $branches = [],
        public array $jobTitles = [],
        public array $roles = [],
        public array $users = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $strings = fn (string $key) => array_values(array_unique(array_filter(array_map(
            fn ($v) => trim((string) $v), (array) ($data[$key] ?? []),
        ), 'strlen')));
        $ids = fn (string $key) => array_values(array_unique(array_filter(array_map(
            'intval', (array) ($data[$key] ?? []),
        ))));

        return new self(
            everyone: (bool) ($data['everyone'] ?? false),
            divisions: $strings('divisions'),
            areas: $strings('areas'),
            branches: $ids('branches'),
            jobTitles: $strings('job_titles'),
            roles: $strings('roles'),
            users: $ids('users'),
        );
    }

    /** @param  int[]  $userIds */
    public static function people(array $userIds): self
    {
        return new self(users: $userIds);
    }

    public function toArray(): array
    {
        return [
            'everyone' => $this->everyone,
            'divisions' => $this->divisions,
            'areas' => $this->areas,
            'branches' => $this->branches,
            'job_titles' => $this->jobTitles,
            'roles' => $this->roles,
            'users' => $this->users,
        ];
    }

    public function isEmpty(): bool
    {
        return ! $this->everyone && $this->divisions === [] && $this->areas === [] && $this->branches === []
            && $this->jobTitles === [] && $this->roles === [] && $this->users === [];
    }

    /** Active users this audience covers. */
    public function query(): Builder
    {
        $query = User::query()->where('is_active', true);
        if ($this->everyone) {
            return $query;
        }
        if ($this->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) {
            if ($this->divisions !== []) {
                $q->orWhereIn('division', $this->divisions);
            }
            if ($this->areas !== []) {
                $q->orWhereIn('area', $this->areas);
            }
            if ($this->branches !== []) {
                $q->orWhereIn('branch_id', $this->branches);
            }
            if ($this->jobTitles !== []) {
                $q->orWhereIn('job_title', $this->jobTitles);
            }
            if ($this->roles !== []) {
                $q->orWhereIn('role', $this->roles);
            }
            if ($this->users !== []) {
                $q->orWhereIn('id', $this->users);
            }
        });
    }

    /** Whether $user is covered, the same rule as query() but for one user already loaded. */
    public function includes(User $user): bool
    {
        if (! $user->is_active) {
            return false;
        }
        if ($this->everyone) {
            return true;
        }

        return in_array($user->division, $this->divisions, true)
            || in_array($user->area, $this->areas, true)
            || ($user->branch_id !== null && in_array((int) $user->branch_id, $this->branches, true))
            || in_array($user->job_title, $this->jobTitles, true)
            || in_array($user->role?->value, $this->roles, true)
            || in_array((int) $user->id, $this->users, true);
    }

    /** Short description for the history list, e.g. "Division: FPAD · 2 people". */
    public function label(): string
    {
        if ($this->everyone) {
            return 'Everyone';
        }

        $parts = [];
        if ($this->divisions !== []) {
            $parts[] = 'Division: '.implode(', ', $this->divisions);
        }
        if ($this->areas !== []) {
            $parts[] = 'Area: '.implode(', ', $this->areas);
        }
        if ($this->branches !== []) {
            $parts[] = 'Branch: '.Branch::whereIn('id', $this->branches)->orderBy('name')->pluck('name')->implode(', ');
        }
        if ($this->jobTitles !== []) {
            $parts[] = 'Job title: '.implode(', ', $this->jobTitles);
        }
        if ($this->roles !== []) {
            $parts[] = 'Role: '.implode(', ', $this->roles);
        }
        if ($this->users !== []) {
            $names = User::whereIn('id', $this->users)->orderBy('name')->limit(3)->pluck('name');
            $more = count($this->users) - $names->count();
            $parts[] = $names->implode(', ').($more > 0 ? " +$more" : '');
        }

        return implode(' · ', $parts) ?: 'Nobody';
    }
}
