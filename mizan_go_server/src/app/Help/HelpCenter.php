<?php

namespace App\Help;

use App\Activity\ActivityEvent;
use App\Chat\ChatService;
use App\Models\ActivityLog;
use App\Models\ChatMessage;
use App\Models\HelpArticle;
use App\Models\HelpTopic;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The app's help bot: topics and answers set by admins, shown to the people in each topic's audience.
 * Someone reaches a call center only by saying an answer didn't help.
 */
class HelpCenter
{
    public const SETTING = 'help';

    public const DEFAULT_BOT = ['en' => 'MIZAN Assistant', 'id' => 'Asisten MIZAN'];

    public function __construct(private ChatService $chat) {}

    /** @return array{en: string, id: string} */
    public function botName(): array
    {
        $saved = Setting::find(self::SETTING)?->value['bot_name'] ?? [];

        return [
            'en' => ($saved['en'] ?? null) ?: self::DEFAULT_BOT['en'],
            'id' => ($saved['id'] ?? null) ?: self::DEFAULT_BOT['id'],
        ];
    }

    public function saveBotName(?string $en, ?string $id, ?User $by): void
    {
        Setting::updateOrCreate(['key' => self::SETTING], [
            'value' => ['bot_name' => ['en' => trim((string) $en) ?: null, 'id' => trim((string) $id) ?: null]],
            'updated_by' => $by?->id,
        ]);
    }

    /** Active topics for $user, each with its active answers, in the admin's order. Topics without answers are left out. */
    public function topicsFor(User $user): Collection
    {
        return HelpTopic::where('is_active', true)
            ->with(['articles' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->orderBy('id')])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->filter(fn (HelpTopic $t) => $t->articles->isNotEmpty() && $t->audienceOf()->includes($user))
            ->values();
    }

    /** The answer, when $user may see it. */
    public function articleFor(User $user, int $id): ?HelpArticle
    {
        $article = HelpArticle::with('topic')->where('is_active', true)->find($id);

        return $article && $article->topic->is_active && $article->topic->audienceOf()->includes($user) ? $article : null;
    }

    public function record(HelpEvent $event, HelpArticle $article, User $user, ?Request $request = null): void
    {
        DB::table('help_events')->insert([
            'user_id' => $user->id,
            'topic_id' => $article->topic_id,
            'article_id' => $article->id,
            'event' => $event->value,
            'created_at' => now(),
        ]);

        if ($event === HelpEvent::Viewed) {
            ActivityLog::record(ActivityEvent::FaqOpened, $user, $request, [
                'channel' => 'mizan-mobile', 'subject' => $article->question(), 'details' => ['topic' => $article->topic->name()],
            ]);
        }
    }

    /**
     * The answer didn't help: the message goes to the helpdesk, with the answer kept on the conversation so they see
     * what was already read. Joins the open conversation, if any.
     */
    public function escalate(User $user, HelpArticle $article, string $body, ?string $clientId, ?Request $request = null): ChatMessage
    {
        $message = $this->chat->start($user, $body, $clientId, ['help_topic_id' => $article->topic_id, 'help_article_id' => $article->id]);

        $this->record(HelpEvent::Escalated, $article, $user);
        ActivityLog::record(ActivityEvent::HelpEscalated, $user, $request, [
            'channel' => 'mizan-mobile', 'subject' => $article->question(), 'details' => ['topic' => $article->topic->name()],
        ]);

        return $message;
    }

    /**
     * Counts per article over the last $days days.
     *
     * @return Collection<int, array{viewed:int, helpful:int, not_helpful:int, escalated:int}>
     */
    public function articleStats(array $articleIds, int $days = 30): Collection
    {
        return $this->stats('article_id', $articleIds, $days);
    }

    /** Same counts per topic. */
    public function topicStats(array $topicIds, int $days = 30): Collection
    {
        return $this->stats('topic_id', $topicIds, $days);
    }

    private function stats(string $column, array $ids, int $days): Collection
    {
        $rows = DB::table('help_events')->whereIn($column, $ids)->where('created_at', '>=', now()->subDays($days))
            ->select($column, 'event', DB::raw('count(*) as n'))->groupBy($column, 'event')->get();

        return collect($ids)->mapWithKeys(fn ($id) => [$id => collect(HelpEvent::cases())->mapWithKeys(
            fn (HelpEvent $e) => [$e->value => (int) ($rows->first(fn ($r) => (int) $r->{$column} === (int) $id && $r->event === $e->value)?->n ?? 0)],
        )->all()]);
    }
}
