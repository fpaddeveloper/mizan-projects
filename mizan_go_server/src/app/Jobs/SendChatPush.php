<?php

namespace App\Jobs;

use App\Chat\Push\FcmClient;
use App\Models\DeviceToken;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendChatPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    /**
     * @param  int[]  $userIds
     * @param  array<string, string>  $data
     */
    public function __construct(public array $userIds, public string $title, public string $body, public array $data) {}

    public function handle(FcmClient $fcm): void
    {
        if (! $fcm->enabled()) {
            return;
        }

        $tokens = DeviceToken::whereIn('user_id', $this->userIds)->pluck('token')->all();
        $dead = $fcm->send($tokens, $this->title, $this->body, $this->data);

        if ($dead !== []) {
            DeviceToken::whereIn('token', $dead)->delete();
        }
    }
}
