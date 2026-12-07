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
 * Pushes one daily reminder to a chunk of people, each with their own words, to every phone that has a push token.
 * An iPhone has one only once Apple push (APNs) is set up for the app; until then it books the reminders itself (see
 * Reminders::forUser), and once it has one it stops booking them, so nothing rings twice.
 *
 * Like the adzan, a reminder rings at its time or not at all: phones that were off or offline don't get it after
 * $expiresAt.
 */
class SendReminderPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    /** @param  int[]  $userIds */
    public function __construct(public int $reminderId, public array $userIds, public ?int $expiresAt = null) {}

    public function handle(FcmClient $fcm, Reminders $reminders, ReminderText $text): void
    {
        $reminder = PushReminder::find($this->reminderId);
        if (! $reminder || ! $fcm->enabled()) {
            return;
        }

        if ($this->expiresAt !== null && $this->expiresAt <= time()) {
            return;
        }
        $tokens = DeviceToken::whereIn('user_id', $this->userIds)->get(['user_id', 'token'])->groupBy('user_id');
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
                ] + ($this->expiresAt !== null ? ['expires_at' => $this->expiresAt] : []);
            }
        }

        $dead = $fcm->sendEach($messages);
        if ($dead !== []) {
            DeviceToken::whereIn('token', $dead)->delete();
        }
    }
}
