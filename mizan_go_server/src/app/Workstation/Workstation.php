<?php

namespace App\Workstation;

use App\Models\User;
use App\Models\WorkstationUpload;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * One person's RM Workstation for the app: a tab per uploaded sheet that has lines for them, each a pivot of
 * the sheet's columns. A line is theirs by its sales code, or by its NIP when it has no sales code.
 */
class Workstation
{
    public function forUser(User $user): ?array
    {
        $upload = WorkstationUpload::latest('id')->first();
        if ($upload === null || ($user->marketing_name === null && $user->nip === null)) {
            return null;
        }
        $lines = DB::table('rm_workstation_lines')
            ->where(fn (Builder $q) => self::belongsTo($q, $user))
            ->orderBy('position')
            ->get(['sheet_id', 'cells'])
            ->groupBy('sheet_id');
        if ($lines->isEmpty()) {
            return null;
        }

        $sheets = [];
        foreach (DB::table('rm_workstation_sheets')->whereIn('id', $lines->keys())->orderBy('position')->get() as $sheet) {
            $cells = $lines[$sheet->id]->map(fn ($l) => json_decode($l->cells, true))->all();
            $sheets[] = ['name' => $sheet->name] + Pivot::of(json_decode($sheet->columns, true), $cells);
        }

        return ['as_of' => $upload->created_at->toDateString(), 'sheets' => $sheets];
    }

    /** Lines matching this user: by sales code, or by NIP for lines without one */
    public static function belongsTo(Builder $q, User $user): void
    {
        $q->whereRaw('1 = 0');
        if ($user->marketing_name !== null && $user->marketing_name !== '') {
            $q->orWhere('sales_code', $user->marketing_name);
        }
        if ($user->nip !== null && $user->nip !== '') {
            $q->orWhere(fn (Builder $q) => $q->whereNull('sales_code')->where('nip', $user->nip));
        }
    }
}
