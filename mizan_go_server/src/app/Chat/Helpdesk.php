<?php

namespace App\Chat;

use App\Events\Chat\ChatConversationUpdated;
use App\Live\LiveUpdates;
use App\Models\ChatConversation;
use App\Models\ChatDesk;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The one person behind the in-app chat, who also takes every dashboard report. The admin picks them. Employees never
 * see who it is: the app shows the desk's name instead (e.g. "Human Agent").
 */
class Helpdesk
{
    private ?ChatDesk $desk = null;

    private ?int $personId = null;

    private bool $personLoaded = false;

    /** The one desk every conversation belongs to; created on first use. */
    public function desk(): ChatDesk
    {
        return $this->desk ??= ChatDesk::orderBy('id')->first()
            ?? ChatDesk::create(['code' => 'HELP', 'name' => 'Human Agent']);
    }

    /** What employees see in place of the person's name. */
    public function name(): string
    {
        return $this->desk()->name;
    }

    public function personId(): ?int
    {
        if (! $this->personLoaded) {
            $this->personId = DB::table('chat_desk_agents')
                ->join('users', 'users.id', '=', 'chat_desk_agents.user_id')
                ->where('chat_desk_agents.desk_id', $this->desk()->id)
                ->where('users.is_active', true)
                ->value('users.id');
            $this->personLoaded = true;
        }

        return $this->personId;
    }

    public function person(): ?User
    {
        $id = $this->personId();

        return $id === null ? null : User::find($id);
    }

    public function is(User $user): bool
    {
        return $this->personId() === $user->id;
    }

    public function rename(string $name): void
    {
        $this->desk()->update(['name' => $name]);
    }

    /**
     * Makes $person the helpdesk (null = nobody). Every open chat moves to them at once; with nobody they wait until
     * someone is picked.
     */
    public function setPerson(?User $person, User $by): void
    {
        $before = $this->personId();
        if ($before === $person?->id) {
            return;
        }
        $desk = $this->desk();

        $moved = DB::transaction(function () use ($desk, $person, $by, $before) {
            DB::table('chat_desk_agents')->where('desk_id', $desk->id)->delete();
            if ($person) {
                DB::table('chat_desk_agents')->insert([
                    'desk_id' => $desk->id, 'user_id' => $person->id, 'is_supervisor' => false, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $this->personId = $person?->id;
            $this->personLoaded = true;

            $moved = [];
            foreach (ChatConversation::where('status', '!=', ConversationStatus::Closed)->lockForUpdate()->get() as $c) {
                $to = $person && $c->requester_id !== $person->id ? $person->id : null;
                if ($c->assignee_id === $to) {
                    continue;
                }
                $c->update([
                    'status' => $to ? ConversationStatus::Active : ConversationStatus::Waiting,
                    'assignee_id' => $to,
                    'claimed_at' => $to ? now() : null,
                ]);
                $c->events()->create([
                    'action' => ChatAction::Reassigned, 'actor_id' => $by->id, 'from_agent_id' => $before, 'to_agent_id' => $to,
                ]);
                $moved[] = $c;
            }

            return $moved;
        });

        foreach ($moved as $c) {
            event(new ChatConversationUpdated($c, 'reassigned'));
        }
        // Both see the Call Center tab and every report appear or go
        app(LiveUpdates::class)->users(array_filter([$before, $person?->id]), LiveUpdates::HELPDESK, LiveUpdates::MAINTENANCE);
    }
}
