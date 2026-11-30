<?php

namespace App\Workstation;

use App\Models\User;
use App\Models\WorkstationUpload;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Replaces the whole RM Workstation with the sheets of an uploaded workbook. */
class WorkstationImporter
{
    /** @throws RuntimeException with a message for the admin; nothing changes then */
    public function import(string $path, string $filename, ?User $by): WorkstationUpload
    {
        $file = WorkstationFile::read($path);

        return DB::transaction(function () use ($file, $filename, $by) {
            DB::table('rm_workstation_sheets')->delete();
            $upload = WorkstationUpload::create([
                'filename' => mb_substr($filename, 0, 255),
                'sheet_count' => count($file->sheets),
                'line_count' => array_sum(array_map(fn ($s) => count($s['lines']), $file->sheets)),
                'skipped_count' => $file->skipped,
                'uploaded_by' => $by?->id,
            ]);
            foreach ($file->sheets as $position => $sheet) {
                $id = DB::table('rm_workstation_sheets')->insertGetId([
                    'upload_id' => $upload->id,
                    'name' => $sheet['name'],
                    'columns' => json_encode($sheet['columns']),
                    'position' => $position,
                ]);
                $lines = array_map(fn ($line, $i) => [
                    'sheet_id' => $id,
                    'sales_code' => $line['sales_code'],
                    'nip' => $line['nip'],
                    'cells' => json_encode($line['cells']),
                    'position' => $i,
                ], $sheet['lines'], array_keys($sheet['lines']));
                foreach (array_chunk($lines, 500) as $chunk) {
                    DB::table('rm_workstation_lines')->insert($chunk);
                }
            }
            $upload->notes = $file->notes;

            return $upload;
        });
    }
}
