<?php

namespace App\Models;

use App\Access\Access;
use App\Access\Permission;
use App\Employees\Names;
use App\Employees\PositionHistory;
use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\SignupStatus;
use App\Live\LiveUpdates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    private ?Access $accessCache = null;

    protected $fillable = [
        'keycloak_id', 'name', 'email', 'nip', 'nip_formatted', 'job_title', 'marketing_name', 'division', 'branch_id', 'area',
        'religion_id', 'role', 'avatar_path', 'is_active', 'last_login_at',
        'signup_status', 'signup_note', 'signup_sent_at', 'home_parts',
    ];

    /** What GET /api/me shows of the person; a change reloads their profile on their phones. */
    private const PROFILE_FIELDS = [
        'name', 'email', 'nip', 'job_title', 'marketing_name', 'division', 'branch_id', 'area', 'religion_id', 'role',
        'avatar_path', 'is_active', 'signup_status', 'signup_note', 'signup_match_id', 'home_parts',
    ];

    /** What dashboard filters read from the person (App\Dashboard\ProfileAttribute). */
    private const DASHBOARD_FIELDS = ['area', 'branch_id', 'division', 'job_title', 'marketing_name', 'nip'];

    protected static function booted(): void
    {
        static::created(function (User $user) {
            if ($user->job_title !== null || $user->division !== null || $user->branch_id !== null) {
                PositionHistory::record($user);
            }
        });
        static::updated(function (User $user) {
            if ($user->wasChanged(PositionHistory::FIELDS)) {
                PositionHistory::record($user);
            }
            if ($user->wasChanged(self::PROFILE_FIELDS)) {
                app(LiveUpdates::class)->users([$user->id], LiveUpdates::PROFILE);
            }
            // Dashboard filters follow the profile: area, branch, division, position, marketing name, NIP
            if ($user->wasChanged(self::DASHBOARD_FIELDS)) {
                app(LiveUpdates::class)->users([$user->id], LiveUpdates::DASHBOARDS);
            }
        });
    }

    protected $attributes = [
        'role' => 'user',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'signup_status' => SignupStatus::class,
            'signup_sent_at' => 'datetime',
            'hr_seen_at' => 'datetime',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password_set_at' => 'datetime',
            'account_type' => AccountType::class,
            'home_parts' => 'array',
        ];
    }

    /**
     * Their Keycloak username is not their email: a NIP from a bank sign-in, or one an admin picked, or an
     * account without an email.
     */
    public function signsInWithUsername(): bool
    {
        return $this->keycloak_id !== null && ($this->username !== null || $this->email === null);
    }

    // Login hanya lewat Keycloak, tidak ada password lokal
    public function getAuthPassword(): string
    {
        return '';
    }

    public function getRememberTokenName(): ?string
    {
        return null;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /** The employee from the HR file that this Google sign-up matched. */
    public function signupMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'signup_match_id');
    }

    public function religion(): BelongsTo
    {
        return $this->belongsTo(Religion::class);
    }

    // Dashboards this user brings back every morning with Finish
    public function maintainedDashboards(): BelongsToMany
    {
        return $this->belongsToMany(Dashboard::class, 'dashboard_maintainers')->withTimestamps();
    }

    /** How a person is shown in pickers: "Name - NIP", or just the name without a NIP. */
    public function pickerLabel(): string
    {
        return filled($this->nip) ? "{$this->name} - {$this->nip}" : $this->name;
    }

    /** What this person may do in the admin, loaded once per request. */
    public function access(): Access
    {
        return $this->accessCache ??= new Access($this);
    }

    public function forgetAccess(): void
    {
        $this->accessCache = null;
    }

    public function hasPermission(Permission $permission): bool
    {
        return $this->access()->has($permission);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(UserGroup::class);
    }

    /** Every job title, division and branch they have held, newest first */
    public function positions(): HasMany
    {
        return $this->hasMany(UserPosition::class)->orderByDesc('started_at')->orderByDesc('id');
    }

    public function avatarUrl(): ?string
    {
        return self::avatarUrlOf($this->avatar_path);
    }

    public static function avatarUrlOf(?string $path): ?string
    {
        return $path ? url(Storage::disk('public')->url($path)) : null;
    }

    /** Signed up with Google and not approved yet: everything but the sign-up is locked. */
    public function isLocked(): bool
    {
        return $this->signup_status !== null;
    }

    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'Inactive',
            $this->signup_status !== null => $this->signup_status->label(),
            $this->keycloak_id === null => 'Not signed up',
            $this->last_login_at === null => 'Never signed in',
            default => 'Active',
        };
    }

    /**
     * The employee a NIP belongs to. Mizan keeps it two ways: `nip` without dots (the LDAP username)
     * and `nip_formatted` as written in the HR file (22.0072.1.79); either may match. Sign-ups are not
     * employees yet, and an active employee wins over a deactivated one with the same NIP.
     */
    public static function employeeWithNip(?string $nip): ?self
    {
        $nip = Names::nip($nip);
        if ($nip === null) {
            return null;
        }

        return self::whereNull('signup_status')
            ->where(fn ($q) => $q
                ->whereRaw('upper(nip) = ?', [$nip])
                ->orWhereRaw("upper(replace(replace(nip_formatted, '.', ''), ' ', '')) = ?", [$nip]))
            ->orderByDesc('is_active')
            ->first();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.mb_strtolower($term).'%';

        return $query->where(fn ($q) => $q
            ->whereRaw('lower(name) like ?', [$like])
            ->orWhereRaw('lower(email) like ?', [$like])
            ->orWhereRaw('lower(nip) like ?', [$like])
            ->orWhereRaw('lower(marketing_name) like ?', [$like]));
    }
}
