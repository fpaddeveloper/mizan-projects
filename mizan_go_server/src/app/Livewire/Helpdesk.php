<?php

namespace App\Livewire;

use App\Chat\ConversationStatus;
use App\Chat\Helpdesk as HelpdeskService;
use App\Models\ChatConversation;
use App\Models\DashboardReport;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The one person who answers every chat in the app and takes every dashboard report, and the name employees see
 * instead of theirs.
 */
#[Title('Helpdesk')]
class Helpdesk extends Component
{
    public string $name = '';

    public string $userSearch = '';

    public function mount(HelpdeskService $helpdesk): void
    {
        $this->name = $helpdesk->name();
    }

    public function saveName(HelpdeskService $helpdesk): void
    {
        $this->name = trim($this->name);
        $this->validate(['name' => ['required', 'string', 'max:100']]);
        $helpdesk->rename($this->name);
        session()->flash('success', 'Name saved.');
    }

    public function pick(int $userId, HelpdeskService $helpdesk): void
    {
        $helpdesk->setPerson(User::where('is_active', true)->findOrFail($userId), auth()->user());
        $this->userSearch = '';
        session()->flash('success', 'Helpdesk changed. Open chats moved to them.');
    }

    public function clear(HelpdeskService $helpdesk): void
    {
        $helpdesk->setPerson(null, auth()->user());
        session()->flash('success', 'Nobody is the helpdesk now. New chats wait until you pick someone.');
    }

    public function render(HelpdeskService $helpdesk)
    {
        $person = $helpdesk->person();
        $results = collect();
        if (mb_strlen(trim($this->userSearch)) >= 2) {
            $results = User::search($this->userSearch)
                ->where('is_active', true)
                ->when($person, fn ($q) => $q->where('id', '!=', $person->id))
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        return view('livewire.helpdesk', [
            'person' => $person,
            'results' => $results,
            'open' => ChatConversation::where('status', '!=', ConversationStatus::Closed)->count(),
            'waiting' => ChatConversation::where('status', ConversationStatus::Waiting)->count(),
            'reports' => DashboardReport::whereNull('resolved_at')->count(),
        ]);
    }
}
