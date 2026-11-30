<?php

namespace App\Dashboard;

use App\Models\Area;
use App\Models\Branch;
use App\Models\User;

/** User profile attribute a dashboard filter is filled from (same fields as the user form). */
enum ProfileAttribute: string
{
    case AREA = 'AREA';
    case BRANCH = 'BRANCH';
    case DIVISION = 'DIVISION';
    case POSITION = 'POSITION';
    case MARKETING_NAME = 'MARKETING_NAME';
    case NIP = 'NIP';

    public function label(): string
    {
        return match ($this) {
            self::AREA => 'Area',
            self::BRANCH => 'Branch',
            self::DIVISION => 'Division',
            self::POSITION => 'Job title (position)',
            self::MARKETING_NAME => 'Marketing name (sales code)',
            self::NIP => 'NIP',
        };
    }

    /** Default label for the filter button in the app. */
    public function buttonLabel(): string
    {
        return match ($this) {
            self::POSITION => 'Position',
            self::MARKETING_NAME => 'Sales code',
            default => $this->label(),
        };
    }

    public function read(User $user): ?string
    {
        $value = match ($this) {
            self::AREA => $user->area,
            // Branch name, as shown in the user form
            self::BRANCH => $user->branch?->name,
            self::DIVISION => $user->division,
            self::POSITION => $user->job_title,
            self::MARKETING_NAME => $user->marketing_name,
            self::NIP => $user->nip,
        };

        return $value === null || trim($value) === '' ? null : $value;
    }

    /** Branch belongs to an area, so a branch button only offers the branches of the user's own area. */
    public function isTiedToArea(): bool
    {
        return $this === self::BRANCH;
    }

    /** Every value of this attribute in the system: active areas/branches, or what active users have filled in. */
    public function values(): array
    {
        return match ($this) {
            self::AREA => $this->names(Area::where('is_active', true)),
            self::BRANCH => $this->names(Branch::where('is_active', true)),
            self::DIVISION => $this->fromUsers('division'),
            self::POSITION => $this->fromUsers('job_title'),
            self::MARKETING_NAME => $this->fromUsers('marketing_name'),
            self::NIP => $this->fromUsers('nip'),
        };
    }

    /** Choices in $user's filter button: values() limited to the user's area for attributes tied to it. */
    public function valuesFor(User $user): array
    {
        if (! $this->isTiedToArea()) {
            return $this->values();
        }
        $area = self::AREA->read($user);

        return $area === null ? [] : $this->names(
            Branch::where('is_active', true)->whereHas('area', fn ($q) => $q->whereRaw('lower(name) = ?', [mb_strtolower(trim($area))])),
        );
    }

    private function names($query): array
    {
        return self::uniqueIgnoringCase($query->orderBy('name')->pluck('name')->all());
    }

    private function fromUsers(string $column): array
    {
        return self::uniqueIgnoringCase(User::where('is_active', true)->whereNotNull($column)->where($column, '!=', '')
            ->orderBy($column)->pluck($column)->all());
    }

    /** "Sales" and "SALES" are one choice; the most common spelling wins (first on a tie). */
    private static function uniqueIgnoringCase(array $values): array
    {
        $groups = [];
        foreach ($values as $value) {
            $value = trim($value);
            $groups[mb_strtolower($value)][$value] = ($groups[mb_strtolower($value)][$value] ?? 0) + 1;
        }

        return array_values(array_map(function (array $spellings) {
            arsort($spellings);

            return array_key_first($spellings);
        }, $groups));
    }
}
