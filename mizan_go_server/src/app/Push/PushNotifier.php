<?php

namespace App\Push;

use App\Jobs\SendPushNotification;
use App\Models\PushNotification;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Creates notifications, fills the app inboxes and queues the pushes. */
class PushNotifier
{
    /**
     * Saves a notification and sends it now, or later when $at is in the future.
     *
     * @param  array{kind?: string, title: string, body: string, target?: string, target_id?: int|null}  $message
     */
    public function create(array $message, Audience $audience, ?User $by = null, ?CarbonInterface $at = null): PushNotification
    {
        $later = $at !== null && $at->isFuture();

        $notification = PushNotification::create([
            'kind' => $message['kind'] ?? PushNotification::KIND_MANUAL,
            'title' => $message['title'],
            'body' => $message['body'],
            'target' => $message['target'] ?? 'home',
            'target_id' => $message['target_id'] ?? null,
            'audience' => $audience->toArray(),
            'status' => PushNotification::STATUS_SCHEDULED,
            'scheduled_at' => $later ? $at : null,
            'created_by' => $by?->id,
        ]);

        if (! $later) {
            $this->deliver($notification);
        }

        return $notification;
    }

    /**
     * Puts the notification in every recipient's inbox and queues the pushes.
     * The audience is resolved now, so people added since scheduling get it too.
     */
    public function deliver(PushNotification $notification): void
    {
        $claimed = PushNotification::whereKey($notification->id)
            ->where('status', PushNotification::STATUS_SCHEDULED)
            ->update(['status' => PushNotification::STATUS_SENT, 'sent_at' => now()]);
        if ($claimed === 0) {
            return;
        }

        $count = 0;
        $notification->audienceOf()->query()->select('id')->orderBy('id')
            ->chunkById(config('push.chunk'), function ($users) use ($notification, &$count) {
                $ids = $users->pluck('id')->all();
                $now = now();
                DB::table('push_notification_recipients')->insertOrIgnore(array_map(
                    fn (int $id) => ['notification_id' => $notification->id, 'user_id' => $id, 'created_at' => $now],
                    $ids,
                ));
                $count += count($ids);
                SendPushNotification::dispatch($notification->id, $ids);
            });

        $notification->forceFill(['recipients_count' => $count])->save();
        $notification->refresh();
    }

    /** Sends every scheduled notification whose time has come. Returns how many. */
    public function deliverDue(): int
    {
        $due = PushNotification::where('status', PushNotification::STATUS_SCHEDULED)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();
        $due->each(fn (PushNotification $n) => $this->deliver($n));

        return $due->count();
    }

    public function cancel(PushNotification $notification): bool
    {
        return PushNotification::whereKey($notification->id)
            ->where('status', PushNotification::STATUS_SCHEDULED)
            ->update(['status' => PushNotification::STATUS_CANCELLED]) > 0;
    }
}
