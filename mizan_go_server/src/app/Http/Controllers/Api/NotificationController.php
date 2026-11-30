<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PushNotification;
use App\Models\User;
use App\Push\MissedNotifications;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** The signed-in user's notification inbox in the app. */
class NotificationController extends Controller
{
    /** Newest first. `?before=<id>` loads the next page. */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $size = config('push.page_size');
        $before = $request->integer('before') ?: null;

        $rows = $this->inbox($user)
            ->when($before, fn ($q) => $q->where('r.id', '<', $before))
            ->orderByDesc('r.id')
            ->limit($size + 1)
            ->get(['r.id as entry_id', 'r.read_at', 'r.created_at as received_at', 'n.*']);

        $notifications = PushNotification::hydrate($rows->take($size)->map(fn ($r) => (array) $r)->all());

        return response()->json([
            'data' => $notifications->values()->map(function (PushNotification $n) use ($user) {
                [$title, $body] = $n->renderFor($user);

                return [
                    'id' => (int) $n->entry_id,
                    'notification_id' => $n->id,
                    'kind' => $n->kind,
                    'title' => $title,
                    'body' => $body,
                    'target' => $n->target,
                    'target_id' => $n->target_id !== null ? (int) $n->target_id : null,
                    'read' => $n->read_at !== null,
                    'created_at' => Carbon::parse($n->received_at)->toIso8601String(),
                ];
            }),
            'has_more' => $rows->count() > $size,
            'unread' => $this->unreadCount($user),
        ]);
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['unread' => $this->unreadCount($request->user())]);
    }

    /** Marks one inbox entry read. */
    public function read(Request $request, int $id): JsonResponse
    {
        DB::table('push_notification_recipients')
            ->where('id', $id)->where('user_id', $request->user()->id)->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['unread' => $this->unreadCount($request->user())]);
    }

    /**
     * For phones without pushes: unread notifications and chat messages after the cursor the phone kept
     * (`?inbox_after=&chat_after=`), shown there as its own notifications. Without a cursor only the cursor.
     */
    public function missed(Request $request, MissedNotifications $missed): JsonResponse
    {
        $request->validate(['inbox_after' => ['nullable', 'integer', 'min:0'], 'chat_after' => ['nullable', 'integer', 'min:0']]);

        return response()->json($missed->for(
            $request->user(),
            $request->filled('inbox_after') ? $request->integer('inbox_after') : null,
            $request->filled('chat_after') ? $request->integer('chat_after') : null,
        ));
    }

    public function readAll(Request $request): JsonResponse
    {
        DB::table('push_notification_recipients')
            ->where('user_id', $request->user()->id)->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['unread' => 0]);
    }

    private function inbox(User $user)
    {
        return DB::table('push_notification_recipients as r')
            ->join('push_notifications as n', 'n.id', '=', 'r.notification_id')
            ->where('r.user_id', $user->id)
            ->where('n.status', PushNotification::STATUS_SENT)
            ->where('r.created_at', '>=', now()->subDays(config('push.inbox_days')));
    }

    private function unreadCount(User $user): int
    {
        return $this->inbox($user)->whereNull('r.read_at')->count();
    }
}
