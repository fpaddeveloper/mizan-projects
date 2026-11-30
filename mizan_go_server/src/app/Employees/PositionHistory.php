<?php

namespace App\Employees;

use App\Models\EmployeeImport;
use App\Models\User;
use App\Models\UserPosition;
use Closure;

/** Keeps user_positions in step with the job title, division and branch on the user. */
final class PositionHistory
{
    public const FIELDS = ['job_title', 'division', 'branch_id'];

    private static ?EmployeeImport $import = null;

    /** Runs $work with every position change in it put down to that HR file. */
    public static function from(EmployeeImport $import, Closure $work): mixed
    {
        $before = self::$import;
        self::$import = $import;
        try {
            return $work();
        } finally {
            self::$import = $before;
        }
    }

    /** Closes the open position and opens the user's current one. */
    public static function record(User $user): void
    {
        $now = now();
        UserPosition::where('user_id', $user->id)->whereNull('ended_at')->update(['ended_at' => $now]);
        if ($user->job_title === null && $user->division === null && $user->branch_id === null) {
            return;
        }
        UserPosition::create([
            'user_id' => $user->id,
            'job_title' => $user->job_title,
            'division' => $user->division,
            'branch_id' => $user->branch_id,
            'started_at' => $now,
            'employee_import_id' => self::$import?->id,
            'changed_by' => self::$import?->user_id ?? auth()->id(),
        ]);
    }
}
