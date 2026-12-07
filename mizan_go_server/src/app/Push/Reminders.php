<?php

namespace App\Push;

use App\Jobs\SendReminderPush;
use App\Models\PushReminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Daily reminders. Phones with a push token get them as pushes when they are due (sendDue, every minute): every
 * Android phone, and iPhones once Apple push (APNs) is set up for the app. Until then the app books them on the
 * iPhone itself from forUser(), filled when it last opened.
 */
class Reminders
{
    // iOS keeps 64 pending notifications and the adzan books up to 35
    public const MAX_BOOKED = 25;

    /** Queues the pushes of every reminder whose time has come. Returns how many went out. */
    public function sendDue(?CarbonInterface $now = null): int
    {
        $now = CarbonImmutable::parse($now ?? now());
        $today = $now->timezone(config('push.timezone'))->toDateString();
        $sent = 0;

        foreach (PushReminder::where('active', true)->get() as $reminder) {
            if (! $reminder->dueAt($now)) {
                continue;
            }
            $claimed = PushReminder::whereKey($reminder->id)
                ->where(fn ($q) => $q->whereNull('last_sent_on')->orWhere('last_sent_on', '!=', $today))
                ->update(['last_sent_on' => $today]);
            if ($claimed === 0) {
                continue;
            }
            // Rings until LATE_MINUTES after its time, like the window it is sent in, and not after
            [$hour, $minute] = array_map('intval', explode(':', $reminder->send_time));
            $expiresAt = $now->timezone(config('push.timezone'))->setTime($hour, $minute)->addMinutes(PushReminder::LATE_MINUTES)->getTimestamp();
            $reminder->audienceOf()->query()->select('id')->orderBy('id')
                ->chunkById(config('push.chunk'), fn ($users) => SendReminderPush::dispatch($reminder->id, $users->pluck('id')->all(), $expiresAt));
            $sent++;
        }

        return $sent;
    }

    /** Whether $user is meant to get $reminder. */
    public function reaches(PushReminder $reminder, User $user): bool
    {
        return $reminder->audienceOf()->includes($user);
    }

    /**
     * What this user's phone should book: each reminder filled for them, with the times it goes
     * out in the next $days days. At most MAX_BOOKED times in all, the soonest first.
     *
     * @return list<array{id: int, title: string, body: string, target: string, at: list<string>}>
     */
    public function forUser(User $user, CarbonInterface $now, int $days = 7): array
    {
        $text = app(ReminderText::class);
        $items = [];
        foreach (PushReminder::where('active', true)->orderBy('send_time')->get() as $reminder) {
            if (! $this->reaches($reminder, $user)) {
                continue;
            }
            $filled = $text->render($reminder->title, $reminder->body, $user);
            if ($filled === null) {
                continue;
            }
            foreach ($reminder->upcoming($now, $days) as $at) {
                $items[] = [$at, $reminder, $filled];
            }
        }
        usort($items, fn (array $a, array $b) => $a[0] <=> $b[0]);

        $out = [];
        foreach (array_slice($items, 0, self::MAX_BOOKED) as [$at, $reminder, [$title, $body]]) {
            $out[$reminder->id] ??= ['id' => $reminder->id, 'title' => $title, 'body' => $body, 'target' => $reminder->target, 'at' => []];
            $out[$reminder->id]['at'][] = $at->toIso8601ZuluString();
        }

        return array_values($out);
    }
}
