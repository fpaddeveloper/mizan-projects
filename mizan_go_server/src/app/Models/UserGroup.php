<?php

namespace App\Models;

use App\Access\ScopeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A group given to one person, with the branches its scoped permissions cover for them. */
class UserGroup extends Model
{
    protected $fillable = ['user_id', 'group_id', 'scope_type', 'assigned_by'];

    protected function casts(): array
    {
        return ['scope_type' => ScopeType::class];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function scopes(): HasMany
    {
        return $this->hasMany(UserGroupScope::class);
    }

    /** "KC Solo, KCP Klaten" or "Own branch (KC Solo)", for lists. */
    public function scopeLabel(): string
    {
        return match ($this->scope_type) {
            null => '',
            ScopeType::Branches => $this->scopes->map(fn ($s) => $s->branch?->name)->filter()->join(', ') ?: 'No branch picked',
            ScopeType::Areas => $this->scopes->map(fn ($s) => $s->area?->name)->filter()->join(', ') ?: 'No area picked',
            ScopeType::OwnBranch => 'Own branch'.($this->user?->branch ? " ({$this->user->branch->name})" : ', none set'),
            ScopeType::OwnArea => 'Own area'.($this->user?->area ? " ({$this->user->area})" : ', none set'),
            ScopeType::All => 'All branches',
        };
    }
}
