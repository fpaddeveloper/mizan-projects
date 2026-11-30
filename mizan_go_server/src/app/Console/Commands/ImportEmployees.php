<?php

namespace App\Console\Commands;

use App\Employees\EmployeeFile;
use App\Employees\EmployeeSync;
use Illuminate\Console\Command;
use RuntimeException;

class ImportEmployees extends Command
{
    protected $signature = 'mizan:import-employees {file : The HR employee file (.xlsx)} {--apply : Save the changes; without it only shows them}';

    protected $description = 'Bring the HR employee file (Emp ID, Full Name, Position, Divisi, Office) into the users';

    public function handle(EmployeeSync $sync): int
    {
        try {
            $file = EmployeeFile::read($this->argument('file'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $plan = $sync->plan($file);

        foreach ($plan->problems as $problem) {
            $this->warn($problem);
        }
        foreach ($plan->unknownOffices as $office => $count) {
            $this->warn("Office \"$office\" matches no branch ($count people); pick it on the Import page.");
        }
        $this->table(['New', 'Changed', 'Up to date', 'Not in the file'], [array_values(array_slice($plan->summary(), 0, 4))]);

        if (! $this->option('apply')) {
            $this->line('Nothing saved. Run again with --apply to save.');

            return self::SUCCESS;
        }
        $summary = $sync->apply($plan, null, basename($this->argument('file')));
        $this->info('Saved.'.($summary['failed'] ? " {$summary['failed']} people could not be updated in Keycloak." : ''));

        return self::SUCCESS;
    }
}
