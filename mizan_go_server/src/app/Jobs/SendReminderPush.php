<?php

namespace App\Jobs;

use App\Chat\Push\FcmClient;
use App\Models\DeviceToken;
use App\Models\PushReminder;
use App\Models\User;
use App\Push\Reminders;
use App\Push\ReminderText;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Pushes one daily reminder to a chunk of people, each with their own words. Only to Android:
 * iPhones book reminders themselves (see Reminders::forUser), so they would get it twice.
 */
class SendReminderPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    /** @param  int[]  $userIds */
    public function __construct(public int $reminderId, public array $userIds) {}

    public function handle(FcmClient $fcm, Reminders $reminders, ReminderText $text): void
    {
        $reminder = PushReminder::find($this->reminderId);
        if (! $reminder || ! $fcm->enabled()) {
            return;
        }

        $tokens = DeviceToken::whereIn('user_id', $this->userIds)->where('platform', 'android')
            ->get(['user_id', 'token'])->groupBy('user_id');
        if ($tokens->isEmpty()) {
            return;
        }

        $messages = [];
        foreach (User::whereIn('id', $tokens->keys())->get() as $user) {
            if (! $reminders->reaches($reminder, $user)) {
                continue;
            }
            $filled = $text->render($reminder->title, $reminder->body, $user);
            if ($filled === null) {
                continue;
            }
            foreach ($tokens[$user->id] as $device) {
                $messages[] = [
                    'token' => $device->token, 'title' => $filled[0], 'body' => $filled[1],
                    'data' => ['type' => 'reminder', 'target' => $reminder->target],
                ];
            }
        }

        $dead = $fcm->sendEach($messages);
        if ($dead !== []) {
            DeviceToken::whereIn('token', $dead)->delete();
        }
    }
}
