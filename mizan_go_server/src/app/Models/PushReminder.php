<?php

namespace App\Models;

use App\Push\Audience;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A notification that goes out on the same days at the same time every week, such as
 * "Good morning, check the dashboard" at 08:00 on weekdays. Android phones get it as a
 * push at that minute; iPhones book it themselves from GET /api/reminders.
 */
class PushReminder extends Model
{
    public const TARGETS = ['home' => 'Home', 'dashboard' => 'Dashboard', 'race' => 'Race'];

    public const DAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    // A server that was down at the time still sends it this long after, not later
    public const LATE_MINUTES = 30;

    protected $fillable = ['title', 'body', 'target', 'send_time', 'days', 'audience', 'active', 'created_by'];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'audience' => 'array',
            'active' => 'boolean',
            'last_sent_on' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function audienceOf(): Audience
    {
        return Audience::fromArray($this->audience ?? []);
    }

    /** Whether it should go out now: today is one of its days, its time has come, and it hasn't gone out today. */
    public function dueAt(CarbonInterface $now): bool
    {
        $local = CarbonImmutable::parse($now)->timezone(config('push.timezone'));
        if (! in_array($local->dayOfWeekIso, $this->days ?? [], true)) {
            return false;
        }
        if ($this->last_sent_on?->toDateString() === $local->toDateString()) {
            return false;
        }
        $at = $this->timeOn($local);

        return $local->greaterThanOrEqualTo($at) && $local->lessThan($at->addMinutes(self::LATE_MINUTES));
    }

    /**
     * The times it goes out after $now, for the next $days days, in UTC.
     *
     * @return list<CarbonImmutable>
     */
    public function upcoming(CarbonInterface $now, int $days): array
    {
        $local = CarbonImmutable::parse($now)->timezone(config('push.timezone'));
        $times = [];
        for ($i = 0; $i <= $days; $i++) {
            $day = $local->addDays($i);
            if (! in_array($day->dayOfWeekIso, $this->days ?? [], true)) {
                continue;
            }
            $at = $this->timeOn($day);
            if ($at->greaterThan($local) && $at->lessThanOrEqualTo($local->addDays($days))) {
                $times[] = $at->utc();
            }
        }

        return $times;
    }

    /** "Mon–Fri", "Every day", or the days listed. */
    public function daysLabel(): string
    {
        $days = $this->days ?? [];
        sort($days);

        return match ($days) {
            [1, 2, 3, 4, 5, 6, 7] => 'Every day',
            [1, 2, 3, 4, 5] => 'Mon–Fri',
            [1, 2, 3, 4, 5, 6] => 'Mon–Sat',
            [6, 7] => 'Weekends',
            default => implode(', ', array_map(fn (int $d) => self::DAYS[$d], $days)),
        };
    }

    private function timeOn(CarbonImmutable $localDay): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $this->send_time));

        return $localDay->setTime($hour, $minute);
    }
}
