<?php

namespace App\Http\Controllers\Api\Chat;

use App\Chat\ChatAccess;
use App\Chat\ChatImages;
use App\Chat\ChatPayload;
use App\Chat\ChatQuery;
use App\Chat\ChatService;
use App\Chat\ConversationStatus;
use App\Chat\MessageKind;
use App\Http\Controllers\Controller;
use App\Images\InvalidImage;
use App\Models\ChatAttachment;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Chat for every employee: my conversations with the helpdesk, messages. */
class ConversationController extends Controller
{
    public function __construct(private ChatAccess $access, private ChatQuery $query, private ChatService $chat) {}

    public function config(): JsonResponse
    {
        return response()->json([
            'reverb_key' => config('broadcasting.connections.reverb.key'),
            'max_body' => (int) config('chat.max_body'),
            'image_max_kb' => (int) config('images.max_kb'),
            'page_size' => (int) config('chat.page_size'),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:open,closed'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $user = $request->user();

        $page = $this->query->base($user, withNotes: false)
            ->where('requester_id', $user->id)
            ->when(($data['status'] ?? null) === 'open', fn ($q) => $q->where('status', '!=', ConversationStatus::Closed))
            ->when(($data['status'] ?? null) === 'closed', fn ($q) => $q->where('status', ConversationStatus::Closed))
            ->orderByDesc('last_message_at')
            ->simplePaginate((int) config('chat.page_size'));

        return response()->json([
            'data' => collect($page->items())->map(fn ($c) => $this->query->summary($c)),
            'has_more' => $page->hasMorePages(),
        ]);
    }

    public function show(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->viewable($request, $conversation);

        return response()->json($this->query->detail($request->user(), $conversation));
    }

    public function messages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->viewable($request, $conversation);
        $data = $request->validate([
            'after_id' => ['sometimes', 'integer', 'min:0'],
            'before_id' => ['sometimes', 'integer', 'min:1'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);
        $limit = (int) ($data['limit'] ?? config('chat.page_size'));

        $q = $conversation->messages()->with(['sender', 'attachment'])
            ->when(! $this->access->canSeeInternal($request->user(), $conversation), fn ($q) => $q->where('kind', '!=', MessageKind::Note));

        if (isset($data['after_id'])) {
            $rows = $q->where('id', '>', $data['after_id'])->orderBy('id')->limit($limit + 1)->get();
            $hasMore = $rows->count() > $limit;
            $rows = $rows->take($limit);
        } else {
            $rows = $q->when(isset($data['before_id']), fn ($q) => $q->where('id', '<', $data['before_id']))
                ->orderByDesc('id')->limit($limit + 1)->get();
            $hasMore = $rows->count() > $limit;
            $rows = $rows->take($limit)->reverse()->values();
        }

        return response()->json([
            'data' => $rows->map(fn (ChatMessage $m) => ChatPayload::message($m, $conversation->requester_id)),
            'has_more' => $hasMore,
        ]);
    }

    public function send(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->viewable($request, $conversation);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:'.config('chat.max_body')],
            'client_id' => ['nullable', 'uuid'],
            'kind' => ['sometimes', Rule::in([MessageKind::Text->value, MessageKind::Note->value])],
        ]);

        $message = $this->chat->send(
            $request->user(),
            $conversation,
            trim($data['body']),
            $data['client_id'] ?? null,
            MessageKind::from($data['kind'] ?? MessageKind::Text->value),
        );

        return response()->json(ChatPayload::message($message->loadMissing('sender')), 201);
    }

    /** A photo with an optional caption. Same rules as a text reply. */
    public function sendImage(Request $request, ChatConversation $conversation, ChatImages $images): JsonResponse
    {
        $this->viewable($request, $conversation);
        $data = $request->validate([
            'image' => ['required', 'file', 'max:'.config('images.max_kb'), 'mimetypes:image/jpeg,image/png,image/webp'],
            'body' => ['nullable', 'string', 'max:'.config('chat.max_body')],
            'client_id' => ['nullable', 'uuid'],
        ]);

        try {
            $image = $images->prepare($request->file('image'));
        } catch (InvalidImage $e) {
            throw ValidationException::withMessages(['image' => $e->getMessage()]);
        }

        $message = $this->chat->send(
            $request->user(),
            $conversation,
            trim($data['body'] ?? ''),
            $data['client_id'] ?? null,
            image: $image,
        );

        return response()->json(ChatPayload::message($message->loadMissing(['sender', 'attachment'])), 201);
    }

    public function image(Request $request, ChatAttachment $image, ChatImages $images): Response
    {
        return $this->photo($request, $image, $images, thumb: false);
    }

    public function thumb(Request $request, ChatAttachment $image, ChatImages $images): Response
    {
        return $this->photo($request, $image, $images, thumb: true);
    }

    public function read(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->viewable($request, $conversation);
        $data = $request->validate([
            'delivered_id' => ['sometimes', 'integer', 'min:0'],
            'read_id' => ['sometimes', 'integer', 'min:0'],
        ]);

        return response()->json($this->chat->markRead(
            $request->user(), $conversation, $data['delivered_id'] ?? null, $data['read_id'] ?? null,
        ));
    }

    public function close(Request $request, ChatConversation $conversation): JsonResponse
    {
        $this->viewable($request, $conversation);
        $this->chat->close($request->user(), $conversation);

        return response()->json($this->query->detail($request->user(), $conversation));
    }

    private function viewable(Request $request, ChatConversation $conversation): void
    {
        abort_unless($this->access->canView($request->user(), $conversation), 404);
    }

    // Checked against the chat on every request; someone without access gets the same 404 as a photo that does not exist
    private function photo(Request $request, ChatAttachment $image, ChatImages $images, bool $thumb): Response
    {
        $user = $request->user();
        $message = $image->message()->with('conversation')->firstOrFail();
        $c = $message->conversation;
        $allowed = $this->access->canView($user, $c)
            && ($message->kind !== MessageKind::Note || $this->access->canSeeInternal($user, $c));
        abort_unless($allowed, 404);

        try {
            $bytes = $images->read($image, $thumb);
        } catch (Throwable $e) {
            report($e);
            abort(404);
        }
        $images->recordView($image, $user, $thumb, $request->ip());

        return response($bytes, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Length' => (string) strlen($bytes),
            'Content-Disposition' => 'inline; filename="photo.jpg"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
