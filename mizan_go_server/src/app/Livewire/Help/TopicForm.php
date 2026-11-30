<?php

namespace App\Livewire\Help;

use App\Dashboard\CategoryIcon;
use App\Help\HelpCenter;
use App\Livewire\Concerns\PicksAudience;
use App\Models\HelpTopic;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/** A help topic: its names, icon, who sees it, and its answers. */
#[Title('Help topic')]
class TopicForm extends Component
{
    use PicksAudience;

    public ?int $topicId = null;

    public string $nameEn = '';

    public string $nameId = '';

    public string $icon = 'star';

    public bool $isActive = false;

    public function mount(?int $id = null): void
    {
        if ($id === null) {
            $this->everyone = true;

            return;
        }
        $topic = HelpTopic::findOrFail($id);
        $this->topicId = $topic->id;
        $this->nameEn = (string) $topic->name_en;
        $this->nameId = (string) $topic->name_id;
        $this->icon = $topic->icon;
        $this->isActive = $topic->is_active;
        $this->fillAudience($topic->audienceOf());
    }

    public function updatedNameEn(string $value): void
    {
        if ($this->topicId === null && trim($value) !== '') {
            $this->icon = CategoryIcon::guess($value)->value;
        }
    }

    public function save(): void
    {
        $this->nameEn = trim($this->nameEn);
        $this->nameId = trim($this->nameId);
        $this->validate([
            'nameEn' => ['nullable', 'string', 'max:80', 'required_without:nameId'],
            'nameId' => ['nullable', 'string', 'max:80'],
            'icon' => ['required', Rule::enum(CategoryIcon::class)],
            'isActive' => ['boolean'],
        ], ['nameEn.required_without' => 'Give the topic a name in at least one language.']);

        if ($this->audience->isEmpty()) {
            $this->addError('audience', 'Choose who sees this topic.');

            return;
        }

        $topic = $this->topicId ? HelpTopic::findOrFail($this->topicId) : new HelpTopic(['sort_order' => (int) HelpTopic::max('sort_order') + 1]);
        // A topic without answers would leave people with no way to the helpdesk
        if ($this->isActive && (! $topic->exists || ! $topic->articles()->where('is_active', true)->exists())) {
            $this->addError('isActive', 'Add at least one active answer before turning this topic on.');
            $this->isActive = false;
            if ($topic->exists) {
                return;
            }
        }

        $topic->fill([
            'name_en' => $this->nameEn ?: null,
            'name_id' => $this->nameId ?: null,
            'icon' => $this->icon,
            'audience' => $this->audience->toArray(),
            'is_active' => $this->isActive,
        ])->save();

        session()->flash('success', $this->topicId ? 'Topic saved.' : 'Topic added. Now write its answers, then turn it on.');
        $this->redirectRoute('help.topics.edit', $topic->id, navigate: true);
    }

    public function delete(): void
    {
        HelpTopic::findOrFail($this->topicId)->delete();
        session()->flash('success', 'Topic removed.');
        $this->redirectRoute('help.index', navigate: true);
    }

    public function render(HelpCenter $help)
    {
        $topic = $this->topicId ? HelpTopic::with(['articles' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])->find($this->topicId) : null;

        return view('livewire.help.topic-form', [
            'topic' => $topic,
            'icons' => CategoryIcon::cases(),
            'stats' => $topic ? $help->articleStats($topic->articles->pluck('id')->all()) : collect(),
            ...$this->audienceOptions(),
        ]);
    }
}
