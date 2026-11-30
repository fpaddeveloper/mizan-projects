<?php

namespace App\Livewire\Help;

use App\Help\HelpCenter;
use App\Models\HelpTopic;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Help center topics with how their answers did over the last 30 days, and the bot's name. */
#[Title('Help Center')]
class Index extends Component
{
    public string $botEn = '';

    public string $botId = '';

    public function mount(HelpCenter $help): void
    {
        ['en' => $this->botEn, 'id' => $this->botId] = $help->botName();
    }

    public function saveBot(HelpCenter $help): void
    {
        $this->validate(['botEn' => ['nullable', 'string', 'max:40'], 'botId' => ['nullable', 'string', 'max:40']], [], ['botEn' => 'English name', 'botId' => 'Indonesian name']);
        $help->saveBotName($this->botEn, $this->botId, auth()->user());
        ['en' => $this->botEn, 'id' => $this->botId] = $help->botName();
        session()->flash('success', 'Bot name saved.');
    }

    public function moveUp(int $id): void
    {
        $this->move($id, -1);
    }

    public function moveDown(int $id): void
    {
        $this->move($id, 1);
    }

    private function move(int $id, int $step): void
    {
        $topics = HelpTopic::orderBy('sort_order')->orderBy('id')->get()->values();
        $i = $topics->search(fn ($t) => $t->id === $id);
        $j = $i + $step;
        if ($i === false || $j < 0 || $j >= $topics->count()) {
            return;
        }
        $order = $topics->pluck('id')->all();
        [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        foreach ($order as $pos => $topicId) {
            HelpTopic::whereKey($topicId)->update(['sort_order' => $pos]);
        }
    }

    public function render(HelpCenter $help)
    {
        $topics = HelpTopic::query()
            ->withCount(['articles', 'articles as active_articles_count' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('sort_order')->orderBy('id')->get();

        return view('livewire.help.index', [
            'topics' => $topics,
            'stats' => $help->topicStats($topics->pluck('id')->all()),
        ]);
    }
}
