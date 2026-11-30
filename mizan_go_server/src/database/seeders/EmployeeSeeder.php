<?php

namespace Database\Seeders;

use App\Employees\EmployeeFile;
use App\Employees\EmployeeSync;
use Illuminate\Database\Seeder;

/**
 * Employees from the HR file (config employees.seed_file) as users without a login, like an import from the
 * admin. Adds the new ones and updates the ones already there; nobody else is touched or marked as missing.
 * Safe to run again. Needs BranchSeeder first, so offices find their branch.
 */
class EmployeeSeeder extends Seeder
{
    public function run(EmployeeSync $sync): void
    {
        $path = (string) config('employees.seed_file');
        if (! is_file($path)) {
            $this->command?->warn("No employee file at $path; skipped. Set EMPLOYEE_SEED_FILE to seed employees.");

            return;
        }

        $file = EmployeeFile::read($path);
        $plan = $sync->plan($file);
        // A seed only adds people; users missing from the file stay as they are
        $plan->missing = collect();
        foreach ($plan->unknownOffices as $office => $count) {
            $this->command?->warn("Office \"$office\" matches no branch ($count people get none).");
        }
        $summary = $sync->apply($plan, null, basename($path));

        $this->command?->info("Employees: {$summary['added']} new, {$summary['changed']} changed, {$summary['unchanged']} already up to date.");
    }
}
