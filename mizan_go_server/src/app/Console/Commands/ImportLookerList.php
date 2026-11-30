<?php

namespace App\Console\Commands;

use App\Dashboard\DashboardException;
use App\Dashboard\LookerSheet;
use Illuminate\Console\Command;
use RuntimeException;

class ImportLookerList extends Command
{
    protected $signature = 'mizan:import-looker
        {file=/run/secrets/mizan/Parameter All Looker.xlsx : The dashboard list workbook (sheet "Link Dashboard")}
        {--apply : Save the changes; without it only shows them}';

    protected $description = 'Bring the Looker dashboard list (name, link, area and branch parameters) into the dashboards';

    public function handle(LookerSheet $sheet): int
    {
        try {
            $plan = $sheet->plan($this->argument('file'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Line', 'Dashboard', 'Category', 'Area', 'Branch', ''],
            array_map(fn (array $r) => [$r['line'], $r['title'], $r['category'] ?? '-', $r['area'] ?: '-', $r['branch'] ?: '-', $r['change']], $plan['rows']),
        );
        foreach ($plan['skipped'] as $line) {
            $this->warn("Skipped: $line");
        }
        $changes = array_count_values(array_column($plan['rows'], 'change'));
        $this->line(sprintf('%d new, %d changed, %d up to date.', $changes['new'] ?? 0, $changes['changed'] ?? 0, $changes['same'] ?? 0));

        if (! $this->option('apply')) {
            $this->line('Nothing saved. Run again with --apply to save.');

            return self::SUCCESS;
        }
        try {
            $count = $sheet->apply($plan, 'looker-import');
        } catch (DashboardException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Saved: {$count['created']} added, {$count['updated']} updated.");

        return self::SUCCESS;
    }
}
