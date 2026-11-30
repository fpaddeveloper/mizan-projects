<?php

namespace App\Http\Controllers\Api;

use App\Campaigns\RichText;
use App\Chat\ChatPayload;
use App\Chat\ChatQuery;
use App\Chat\Helpdesk;
use App\Help\HelpCenter;
use App\Help\HelpEvent;
use App\Http\Controllers\Controller;
use App\Models\HelpArticle;
use App\Models\HelpTopic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The app's help bot: topics, answers, feedback, and asking a call center when an answer didn't help. */
class HelpController extends Controller
{
    public function __construct(private HelpCenter $help) {}

    /** Everything the bot needs in one call, so searching works on the phone. */
    public function index(Request $request): JsonResponse
    {
        $desk = app(Helpdesk::class)->name();

        return response()->json([
            'bot' => ['name' => $this->help->botName()],
            'topics' => $this->help->topicsFor($request->user())->map(fn (HelpTopic $t) => [
                'id' => $t->id,
                'name' => ['en' => $t->name('en'), 'id' => $t->name('id')],
                'icon' => $t->icon,
                'desk' => $desk,
                'articles' => $t->articles->map(fn (HelpArticle $a) => [
                    'id' => $a->id,
                    'question' => ['en' => $a->question('en'), 'id' => $a->question('id')],
                    // Cleaned again on the way out, in case the editor's rules changed since it was saved
                    'answer' => [
                        'en' => RichText::clean($a->answer_en ?: $a->answer_id),
                        'id' => RichText::clean($a->answer_id ?: $a->answer_en),
                    ],
                    'keywords' => $a->keywords,
                ])->values(),
            ])->values(),
        ]);
    }

    public function view(Request $request, int $id): Response
    {
        $article = $this->help->articleFor($request->user(), $id) ?? abort(404);
        $this->help->record(HelpEvent::Viewed, $article, $request->user(), $request);

        return response()->noContent();
    }

    public function feedback(Request $request, int $id): Response
    {
        $data = $request->validate(['helpful' => ['required', 'boolean']]);
        $article = $this->help->articleFor($request->user(), $id) ?? abort(404);
        $this->help->record($data['helpful'] ? HelpEvent::Helpful : HelpEvent::NotHelpful, $article, $request->user());

        return response()->noContent();
    }

    /** "This didn't help": the message goes to the helpdesk. */
    public function escalate(Request $request, int $id, ChatQuery $query): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:'.config('chat.max_body')],
            'client_id' => ['nullable', 'uuid'],
        ]);
        $article = $this->help->articleFor($request->user(), $id) ?? abort(404);
        $message = $this->help->escalate($request->user(), $article, trim($data['body']), $data['client_id'] ?? null, $request);

        return response()->json([
            'conversation' => $query->detail($request->user(), $message->conversation),
            'message' => ChatPayload::message($message->loadMissing('sender')),
        ], 201);
    }
}
