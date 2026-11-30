<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * Tells phones which parts of the app changed on the server, so they load those parts again. Carries no data:
 * the app asks the API, where the usual access rules apply. Sent by App\Live\LiveUpdates.
 */
class AppChanged implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    /**
     * @param  list<string>  $parts  App\Live\LiveUpdates::PARTS
     * @param  list<int>|null  $userIds  null = everyone signed in
     */
    public function __construct(public array $parts, public ?array $userIds = null) {}

    public function broadcastOn(): array
    {
        if ($this->userIds === null) {
            return [new PrivateChannel('app')];
        }

        return array_map(fn (int $id) => new PrivateChannel("user.$id"), $this->userIds);
    }

    public function broadcastAs(): string
    {
        return 'app.changed';
    }

    public function broadcastWith(): array
    {
        return ['parts' => $this->parts];
    }
}
