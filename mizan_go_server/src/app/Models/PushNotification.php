<?php

namespace App\Models;

use App\Push\Audience;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PushNotification extends Model
{
    public const KIND_MANUAL = 'manual';

    public const KIND_DASHBOARD_MAINTENANCE = 'dashboard_maintenance';

    // Dashboards back after their check, for the users who see them
    public const KIND_DASHBOARD_UPDATED = 'dashboard_updated';

    // Reports: new ones for the dashboard's maintainers, how it ended for the reporter
    public const KIND_DASHBOARD_REPORT = 'dashboard_report';

    // Google sign-ups: new ones for admins, the decision for the person
    public const KIND_SIGNUP = 'signup';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_SENT = 'sent';

    public const STATUS_CANCELLED = 'cancelled';

    public const TARGETS = ['home' => 'Home', 'dashboard' => 'Dashboard', 'race' => 'Race', 'chat' => 'Chat'];

    protected $fillable = [
        'kind', 'title', 'body', 'target', 'target_id', 'audience', 'status',
        'scheduled_at', 'sent_at', 'recipients_count', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'audience' => 'array',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function recipients(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'push_notification_recipients', 'notification_id', 'user_id')
            ->withPivot('read_at', 'created_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function audienceOf(): Audience
    {
        return Audience::fromArray($this->audience ?? []);
    }

    /** Title and body with {name} replaced by the recipient's first name. */
    public function renderFor(User $user): array
    {
        $first = strtok(trim($user->name), ' ') ?: $user->name;
        $fill = fn (string $text) => str_replace(['{name}', '{nama}'], $first, $text);

        return [$fill($this->title), $fill($this->body)];
    }
}
