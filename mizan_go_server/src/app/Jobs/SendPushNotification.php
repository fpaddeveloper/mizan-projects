<?php

namespace App\Jobs;

use App\Chat\Push\FcmClient;
use App\Models\DeviceToken;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Pushes one notification to the phones of some of its recipients. */
class SendPushNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    /** @param  int[]  $userIds */
    public function __construct(public int $notificationId, public array $userIds) {}

    public function handle(FcmClient $fcm): void
    {
        $notification = PushNotification::find($this->notificationId);
        if (! $notification || ! $fcm->enabled()) {
            return;
        }

        $tokens = DeviceToken::whereIn('user_id', $this->userIds)->get(['user_id', 'token'])->groupBy('user_id');
        if ($tokens->isEmpty()) {
            return;
        }

        $data = array_filter([
            'type' => 'notification',
            'notification_id' => (string) $notification->id,
            'target' => $notification->target,
            'target_id' => $notification->target_id !== null ? (string) $notification->target_id : null,
        ], fn ($v) => $v !== null);

        $messages = [];
        foreach (User::whereIn('id', $tokens->keys())->get(['id', 'name']) as $user) {
            [$title, $body] = $notification->renderFor($user);
            foreach ($tokens[$user->id] as $device) {
                $messages[] = ['token' => $device->token, 'title' => $title, 'body' => $body, 'data' => $data];
            }
        }

        $dead = $fcm->sendEach($messages);
        if ($dead !== []) {
            DeviceToken::whereIn('token', $dead)->delete();
        }
    }
}
