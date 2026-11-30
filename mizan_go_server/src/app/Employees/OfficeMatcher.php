<?php

namespace App\Employees;

use App\Models\Branch;
use App\Models\OfficeAlias;

/** Finds the branch for an Office name from the HR file: by name, then by the way it is written, then by an alias. */
final class OfficeMatcher
{
    /** @var array<string, int> */
    private array $exact = [];

    /** @var array<string, int> */
    private array $loose = [];

    /** @var array<string, int> */
    private array $aliases = [];

    public function __construct()
    {
        foreach (Branch::where('is_active', true)->orderBy('id')->get(['id', 'name']) as $branch) {
            $this->exact[mb_strtoupper(trim($branch->name))] ??= $branch->id;
            $this->loose[Names::office($branch->name)] ??= $branch->id;
        }
        foreach (OfficeAlias::all(['name', 'branch_id']) as $alias) {
            $this->aliases[mb_strtoupper(trim($alias->name))] = $alias->branch_id;
        }
    }

    public function branchId(?string $office): ?int
    {
        $key = mb_strtoupper(trim((string) $office));
        if ($key === '') {
            return null;
        }

        return $this->aliases[$key] ?? $this->exact[$key] ?? $this->loose[Names::office($office)] ?? null;
    }
}
