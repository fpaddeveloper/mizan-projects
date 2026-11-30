<?php

namespace App\Http\Controllers\Api\Chat;

use App\Chat\ChatAccess;
use App\Chat\ChatQuery;
use App\Chat\ConversationStatus;
use App\Chat\Helpdesk;
use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The helpdesk's side: the chats they answer, and each one's history. */
class AgentController extends Controller
{
    public function __construct(private ChatAccess $access, private ChatQuery $query, private Helpdesk $helpdesk) {}

    /** The desk with its counts when this user is the helpdesk; empty otherwise (the app hides the Call Center tab). */
    public function desks(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $this->helpdesk->is($user)) {
            return response()->json(['data' => []]);
        }
        $desk = $this->helpdesk->desk();
        $open = $this->query->base($user, withNotes: false)->where('status', '!=', ConversationStatus::Closed)->setEagerLoads([])->get();

        return response()->json(['data' => [[
            'id' => $desk->id,
            'name' => $desk->name,
            'open' => $open->count(),
            // Chats with a message they haven't read yet
            'unread' => $open->filter(fn ($c) => (int) $c->unread > 0)->count(),
        ]]]);
    }

    public function conversations(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->helpdesk->is($user), 403);
        $data = $request->validate([
            'box' => ['required', Rule::in(['open', 'closed'])],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $q = $this->query->base($user, withNotes: true);
        match ($data['box']) {
            'open' => $q->where('status', '!=', ConversationStatus::Closed)->orderByDesc('last_message_at'),
            'closed' => $q->where('status', ConversationStatus::Closed)->orderByDesc('closed_at'),
        };
        $page = $q->simplePaginate((int) config('chat.page_size'));

        return response()->json([
            'data' => collect($page->items())->map(fn ($c) => $this->query->summary($c)),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function events(Request $request, ChatConversation $conversation): JsonResponse
    {
        abort_unless($this->access->canView($request->user(), $conversation), 404);
        abort_unless($this->access->canSeeInternal($request->user(), $conversation), 403);

        $events = $conversation->events()->with(['actor', 'fromAgent', 'toAgent'])->orderBy('id')->get();

        return response()->json([
            'data' => $events->map(fn (ChatEvent $e) => [
                'id' => $e->id,
                'action' => $e->action->value,
                'actor' => $e->actor ? ['id' => $e->actor->id, 'name' => $e->actor->name] : null,
                'from_agent' => $e->fromAgent ? ['id' => $e->fromAgent->id, 'name' => $e->fromAgent->name] : null,
                'to_agent' => $e->toAgent ? ['id' => $e->toAgent->id, 'name' => $e->toAgent->name] : null,
                'note' => $e->note,
                'created_at' => $e->created_at?->toIso8601String(),
            ]),
        ]);
    }
}
