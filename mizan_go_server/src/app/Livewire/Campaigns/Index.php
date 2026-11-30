<?php

namespace App\Livewire\Campaigns;

use App\Models\Campaign;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Every campaign, running ones first. */
#[Title('Campaigns')]
class Index extends Component
{
    use WithPagination;

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function setActive(int $id, bool $active): void
    {
        $campaign = Campaign::findOrFail($id);
        $campaign->update(['active' => $active]);
        session()->flash('success', $active ? "\"{$campaign->title}\" is back on." : "\"{$campaign->title}\" is paused.");
    }

    public function render()
    {
        $now = now();
        $campaigns = Campaign::query()
            ->with('creator:id,name')
            // Running, then upcoming, then the rest
            ->orderByRaw('case when active and starts_at <= ? and ends_at > ? then 0 when active and starts_at > ? then 1 else 2 end', [$now, $now, $now])
            ->orderByDesc('priority')
            ->orderByDesc('starts_at')
            ->paginate(20);

        return view('livewire.campaigns.index', [
            'campaigns' => $campaigns,
            'timezone' => config('push.timezone'),
        ]);
    }
}
