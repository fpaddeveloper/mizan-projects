<?php

namespace App\Branches;

use App\Models\Branch;
use Illuminate\Support\Collection;

/** What a branch file would change, shown to the admin before it is applied. */
final class BranchPlan
{
    /** @var list<array{code: string, name: string, area: string}> */
    public array $added = [];

    /**
     * Changes are field => [from, to]; name and area are names, active is a bool.
     *
     * @var list<array{branch: Branch, row: array{code: string, name: string, area: string}, changes: array<string, array{0: mixed, 1: mixed}>}>
     */
    public array $changed = [];

    public int $unchanged = 0;

    /** @var Collection<int, Branch> active branches the file doesn't have, with users_count */
    public Collection $missing;

    /** @var list<string> areas in the file that Mizan doesn't have yet */
    public array $newAreas = [];

    /** @var list<string> */
    public array $problems = [];

    public function __construct()
    {
        $this->missing = collect();
    }

    public function summary(): array
    {
        return [
            'added' => count($this->added),
            'changed' => count($this->changed),
            'unchanged' => $this->unchanged,
            'missing' => $this->missing->count(),
        ];
    }

    /** How many users get a new area */
    public function movedUsers(): int
    {
        return (int) collect($this->changed)->filter(fn ($c) => isset($c['changes']['area']))->sum(fn ($c) => $c['branch']->users_count);
    }
}
