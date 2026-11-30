<?php

namespace App\Livewire\Help;

use App\Campaigns\RichText;
use App\Models\HelpArticle;
use App\Models\HelpTopic;
use Livewire\Attributes\Title;
use Livewire\Component;

/** One question and its answer, in English and Indonesian. */
#[Title('Help answer')]
class ArticleForm extends Component
{
    public int $topicId;

    public ?int $articleId = null;

    public string $questionEn = '';

    public string $questionId = '';

    public string $answerEn = '';

    public string $answerId = '';

    public string $keywords = '';

    public int $sortOrder = 0;

    public bool $isActive = true;

    public function mount(?int $topic = null, ?int $id = null): void
    {
        if ($id !== null) {
            $article = HelpArticle::findOrFail($id);
            $this->articleId = $article->id;
            $this->topicId = $article->topic_id;
            $this->questionEn = (string) $article->question_en;
            $this->questionId = (string) $article->question_id;
            $this->answerEn = (string) $article->answer_en;
            $this->answerId = (string) $article->answer_id;
            $this->keywords = (string) $article->keywords;
            $this->sortOrder = $article->sort_order;
            $this->isActive = $article->is_active;

            return;
        }
        $this->topicId = HelpTopic::findOrFail($topic)->id;
        $this->sortOrder = (int) HelpArticle::where('topic_id', $this->topicId)->max('sort_order') + 1;
    }

    public function save(): void
    {
        $this->questionEn = trim($this->questionEn);
        $this->questionId = trim($this->questionId);
        $this->answerEn = RichText::clean($this->answerEn);
        $this->answerId = RichText::clean($this->answerId);
        $this->keywords = trim(preg_replace('/\s+/', ' ', $this->keywords));

        $this->validate([
            'questionEn' => ['nullable', 'string', 'max:200', 'required_without:questionId'],
            'questionId' => ['nullable', 'string', 'max:200'],
            'answerEn' => ['nullable', 'string', 'max:20000', 'required_without:answerId'],
            'answerId' => ['nullable', 'string', 'max:20000'],
            'keywords' => ['nullable', 'string', 'max:300'],
            'sortOrder' => ['integer', 'min:0', 'max:9999'],
            'isActive' => ['boolean'],
        ], [
            'questionEn.required_without' => 'Write the question in at least one language.',
            'answerEn.required_without' => 'Write the answer in at least one language.',
        ]);

        $article = $this->articleId ? HelpArticle::findOrFail($this->articleId) : new HelpArticle(['topic_id' => $this->topicId]);
        $article->fill([
            'question_en' => $this->questionEn ?: null,
            'question_id' => $this->questionId ?: null,
            'answer_en' => $this->answerEn ?: null,
            'answer_id' => $this->answerId ?: null,
            'keywords' => $this->keywords ?: null,
            'sort_order' => $this->sortOrder,
            'is_active' => $this->isActive,
        ])->save();

        session()->flash('success', 'Answer saved.'.$this->switchOffEmptyTopic());
        $this->redirectRoute('help.topics.edit', $this->topicId, navigate: true);
    }

    public function delete(): void
    {
        HelpArticle::findOrFail($this->articleId)->delete();
        session()->flash('success', 'Answer removed.'.$this->switchOffEmptyTopic());
        $this->redirectRoute('help.topics.edit', $this->topicId, navigate: true);
    }

    /** A topic with no active answer leaves people stuck, so it goes off; returns a note for the admin. */
    private function switchOffEmptyTopic(): string
    {
        $topic = HelpTopic::find($this->topicId);
        if ($topic?->is_active && ! $topic->articles()->where('is_active', true)->exists()) {
            $topic->update(['is_active' => false]);

            return ' The topic is now off because it has no active answers.';
        }

        return '';
    }

    public function render()
    {
        return view('livewire.help.article-form', ['topic' => HelpTopic::findOrFail($this->topicId)]);
    }
}
