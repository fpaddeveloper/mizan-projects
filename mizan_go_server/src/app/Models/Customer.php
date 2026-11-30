<?php

namespace App\Models;

use App\Customers\CustomerKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** A customer built from the uploaded customer data, looked up by CIF. */
class Customer extends Model
{
    protected $fillable = ['cif', 'name', 'branch_code', 'branch_id', 'kind', 'sales_codes', 'opened_at', 'first_seen_at', 'last_seen_at', 'summary'];

    protected function casts(): array
    {
        return [
            'kind' => CustomerKind::class,
            'sales_codes' => 'array',
            'summary' => 'array',
            'opened_at' => 'date',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** Since when the bank has known this CIF. */
    public function knownSince(): Carbon
    {
        return $this->opened_at ?? $this->first_seen_at;
    }

    /** One of the customer's accounts is with this user's sales code. */
    public function isManagedBy(?User $user): bool
    {
        $code = mb_strtolower(trim((string) $user?->marketing_name));

        return $code !== '' && in_array($code, array_map(fn ($c) => mb_strtolower($c), $this->sales_codes ?? []), true);
    }

    /** The sales codes with the names of the users who have them. */
    public function salesPeople(): Collection
    {
        $codes = $this->sales_codes ?? [];
        $names = $codes ? User::whereIn('marketing_name', $codes)->pluck('name', 'marketing_name') : collect();

        return collect($codes)->map(fn ($c) => isset($names[$c]) ? "{$names[$c]} ($c)" : $c);
    }

    public static function normalizeCif(string $cif): string
    {
        return strtoupper(preg_replace('/\s+/', '', $cif));
    }
}
