<?php

namespace Tests\Feature;

use App\Chat\Helpdesk;
use App\Enums\Role;
use App\Jobs\SendChatPush;
use App\Livewire\Help\ArticleForm;
use App\Livewire\Help\Index;
use App\Livewire\Help\TopicForm;
use App\Models\ChatConversation;
use App\Models\HelpArticle;
use App\Models\HelpTopic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake([SendChatPush::class]);
        app(Helpdesk::class)->rename('Human Agent');
    }

    private function topic(array $audience = ['everyone' => true], bool $active = true): HelpTopic
    {
        return HelpTopic::create(['name_en' => 'Account', 'name_id' => 'Akun', 'icon' => 'lock', 'audience' => $audience, 'is_active' => $active]);
    }

    private function article(HelpTopic $topic, array $attrs = []): HelpArticle
    {
        return $topic->articles()->create($attrs + ['question_en' => 'Forgot password?', 'question_id' => 'Lupa password?', 'answer_en' => '<p>Reset it.</p><script>x</script>', 'keywords' => 'sandi']);
    }

    private function employee(string $division = 'FPAD'): User
    {
        return User::create(['name' => 'Andi', 'email' => 'andi.'.$division.'@test.id', 'role' => Role::User, 'division' => $division]);
    }

    public function test_the_bot_gets_topics_for_the_persons_audience_in_both_languages(): void
    {
        $everyone = $this->topic();
        $this->article($everyone);
        $fpadOnly = $this->topic(['divisions' => ['FPAD']]);
        $this->article($fpadOnly, ['question_en' => 'FPAD only', 'question_id' => null]);
        $empty = $this->topic();
        $this->article($empty, ['is_active' => false]);
        $off = $this->topic(active: false);
        $this->article($off);

        $this->actingAs($this->employee('IT'), 'api')->getJson('/api/help')->assertOk()
            ->assertJsonPath('bot.name.id', 'Asisten MIZAN')
            ->assertJsonCount(1, 'topics')
            ->assertJsonPath('topics.0.name.id', 'Akun')
            ->assertJsonPath('topics.0.desk', 'Human Agent')
            ->assertJsonPath('topics.0.articles.0.answer.en', '<p>Reset it.</p>')
            ->assertJsonPath('topics.0.articles.0.answer.id', '<p>Reset it.</p>');

        $this->actingAs($this->employee('FPAD'), 'api')->getJson('/api/help')
            ->assertJsonCount(2, 'topics')
            ->assertJsonPath('topics.1.articles.0.question.id', 'FPAD only');
    }

    public function test_an_answer_that_did_not_help_reaches_the_helpdesk_with_context(): void
    {
        $article = $this->article($this->topic());
        $andi = $this->employee();

        $this->actingAs($andi, 'api')->postJson("/api/help/articles/{$article->id}/views")->assertNoContent();
        $this->actingAs($andi, 'api')->postJson("/api/help/articles/{$article->id}/feedback", ['helpful' => false])->assertNoContent();
        $this->actingAs($andi, 'api')->postJson("/api/help/articles/{$article->id}/escalate", ['body' => 'Still locked out'])
            ->assertCreated()
            ->assertJsonPath('conversation.desk.name', 'Human Agent')
            ->assertJsonPath('conversation.help.question.id', 'Lupa password?')
            ->assertJsonPath('message.body', 'Still locked out');

        $this->assertSame($article->id, ChatConversation::first()->help_article_id);
        $this->assertDatabaseHas('help_events', ['article_id' => $article->id, 'event' => 'escalated']);
        $this->assertDatabaseHas('activity_logs', ['event' => 'help_escalated', 'user_id' => $andi->id]);
        $this->assertDatabaseHas('activity_logs', ['event' => 'faq_opened', 'user_id' => $andi->id]);
    }

    public function test_people_cannot_reach_the_helpdesk_without_a_visible_answer(): void
    {
        $article = $this->article($this->topic(['divisions' => ['FPAD']]));
        $outsider = $this->employee('IT');

        $this->actingAs($outsider, 'api')->postJson("/api/help/articles/{$article->id}/escalate", ['body' => 'Hi'])->assertNotFound();
        // There is no other way to pick a desk
        $this->actingAs($outsider, 'api')->postJson('/api/chat/conversations', ['body' => 'Hi'])->assertStatus(405);
        $this->actingAs($outsider, 'api')->getJson('/api/chat/desks')->assertNotFound();
    }

    public function test_a_topic_turns_on_only_with_an_active_answer_and_goes_off_without_one(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $this->actingAs($admin);

        Livewire::test(TopicForm::class)
            ->set('nameEn', 'Payroll')
            ->set('isActive', true)
            ->call('save');
        $topic = HelpTopic::firstOrFail();
        $this->assertFalse($topic->is_active);

        Livewire::test(ArticleForm::class, ['topic' => $topic->id])
            ->set('questionId', 'Kapan gaji masuk?')
            ->set('answerId', '<p>Tanggal 25.</p>')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(TopicForm::class, ['id' => $topic->id])->set('isActive', true)->call('save')->assertHasNoErrors();
        $this->assertTrue($topic->fresh()->is_active);

        Livewire::test(ArticleForm::class, ['id' => $topic->articles()->first()->id])->call('delete');
        $this->assertFalse($topic->fresh()->is_active);

        $this->get('/help')->assertOk()->assertSee('Payroll');
        Livewire::test(Index::class)->set('botId', 'Mia')->call('saveBot');
        $this->actingAs($this->employee(), 'api')->getJson('/api/help')->assertJsonPath('bot.name.id', 'Mia')->assertJsonPath('bot.name.en', 'MIZAN Assistant');
    }

    public function test_an_answer_needs_a_question_and_answer_in_some_language(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.id', 'role' => Role::Admin]);
        $topic = $this->topic(active: false);

        Livewire::actingAs($admin)->test(ArticleForm::class, ['topic' => $topic->id])
            ->call('save')
            ->assertHasErrors(['questionEn', 'answerEn']);
    }
}
