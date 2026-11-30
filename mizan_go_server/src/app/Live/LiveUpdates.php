<?php

namespace App\Live;

use App\Events\AppChanged;
use InvalidArgumentException;

/**
 * Collects what changed for whom during one request, job or command and sends it once at the end (flush()), so
 * a burst of writes, like an import of thousands of people, becomes a few broadcasts instead of one per row.
 */
final class LiveUpdates
{
    /** The person's profile: name, photo, branch, groups, permissions and Home (GET /api/me). */
    public const PROFILE = 'profile';

    /** App lock, maintenance and required versions (GET /api/app/status). */
    public const GATE = 'gate';

    /** The dashboards the person sees: which exist, their filters, categories and whether they are down (GET /api/dashboards). */
    public const DASHBOARDS = 'dashboards';

    /** A maintainer's dashboards, who checked them and the open reports (GET /api/maintenance/dashboards). */
    public const MAINTENANCE = 'maintenance';

    /** Whether the person is the helpdesk, who answers every chat (GET /api/chat/agent/desks). */
    public const HELPDESK = 'helpdesk';

    public const PARTS = [self::PROFILE, self::GATE, self::DASHBOARDS, self::MAINTENANCE, self::HELPDESK];

    /** Users per broadcast; Pusher-compatible servers take at most 100 channels per trigger. */
    private const CHUNK = 100;

    /** From this many people at once, one broadcast to everyone is lighter than one per person. */
    public const EVERYONE_FROM = 1000;

    /** @var array<string, array<int, true>> part => user ids */
    private array $users = [];

    /** @var array<string, true> */
    private array $everyone = [];

    /** @param  iterable<int>  $userIds */
    public function users(iterable $userIds, string ...$parts): void
    {
        foreach ($this->check($parts) as $part) {
            foreach ($userIds as $id) {
                $this->users[$part][(int) $id] = true;
            }
        }
    }

    public function everyone(string ...$parts): void
    {
        foreach ($this->check($parts) as $part) {
            $this->everyone[$part] = true;
        }
    }

    public function flush(): void
    {
        $everyone = $this->everyone;
        $users = $this->users;
        $this->everyone = $this->users = [];

        // part sets keyed by user, then users keyed by the same set, so each person gets one signal
        $byUser = [];
        foreach ($users as $part => $ids) {
            if (isset($everyone[$part])) {
                continue;
            }
            if (count($ids) >= self::EVERYONE_FROM) {
                $everyone[$part] = true;

                continue;
            }
            foreach (array_keys($ids) as $id) {
                $byUser[$id][] = $part;
            }
        }
        if ($everyone !== []) {
            event(new AppChanged(array_keys($everyone)));
        }

        $bySet = [];
        foreach ($byUser as $id => $parts) {
            $parts = array_values(array_diff($parts, array_keys($everyone)));
            if ($parts !== []) {
                sort($parts);
                $bySet[implode(',', $parts)][] = $id;
            }
        }
        foreach ($bySet as $set => $ids) {
            foreach (array_chunk($ids, self::CHUNK) as $chunk) {
                event(new AppChanged(explode(',', $set), $chunk));
            }
        }
    }

    /** Drops what was collected, e.g. when the job that changed it failed and rolled back. */
    public function discard(): void
    {
        $this->everyone = $this->users = [];
    }

    /** @return list<string> */
    private function check(array $parts): array
    {
        foreach ($parts as $part) {
            if (! in_array($part, self::PARTS, true)) {
                throw new InvalidArgumentException("Unknown live part [$part].");
            }
        }

        return $parts;
    }
}
