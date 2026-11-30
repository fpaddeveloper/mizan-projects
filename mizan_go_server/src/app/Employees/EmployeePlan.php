<?php

namespace App\Employees;

use App\Models\User;

/** What an HR file would change, shown to the admin before it is applied. */
final class EmployeePlan
{
    /** @var list<array{row: EmployeeRow, branch_id: ?int}> people not in Mizan yet */
    public array $added = [];

    /** @var list<array{user: User, row: EmployeeRow, changes: array<string, array{0: mixed, 1: mixed}>}> */
    public array $changed = [];

    /** @var list<array{user: User, row: EmployeeRow}> in the file and already up to date */
    public array $unchanged = [];

    /** @var array<string, int> Office names that match no branch => how many people */
    public array $unknownOffices = [];

    /** @var list<string> */
    public array $problems = [];

    public function summary(): array
    {
        return [
            'added' => count($this->added),
            'changed' => count($this->changed),
            'unchanged' => count($this->unchanged),
            'unknown_offices' => array_sum($this->unknownOffices),
        ];
    }
}
