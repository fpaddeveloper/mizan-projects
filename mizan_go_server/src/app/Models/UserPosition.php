<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One position a person held: job title, division and branch, from started_at until ended_at (null: still). */
class UserPosition extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'job_title', 'division', 'branch_id', 'started_at', 'ended_at', 'employee_import_id', 'changed_by'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function employeeImport(): BelongsTo
    {
        return $this->belongsTo(EmployeeImport::class);
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
