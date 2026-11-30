<?php

namespace Tests\Support;

use App\Chat\Helpdesk;
use App\Live\LiveUpdates;
use App\Models\HelpArticle;
use App\Models\HelpTopic;
use App\Models\User;

/** Conversations with the helpdesk start from a help answer that didn't help. */
trait HelpFixtures
{
    private ?HelpArticle $helpArticle = null;

    protected function helpArticle(): HelpArticle
    {
        return $this->helpArticle ??= HelpTopic::create([
            'name_en' => 'Account', 'icon' => 'star', 'audience' => ['everyone' => true], 'is_active' => true,
        ])->articles()->create(['question_en' => 'Something about my account?', 'answer_en' => '<p>Try this.</p>']);
    }

    protected function escalateUrl(): string
    {
        return '/api/help/articles/'.$this->helpArticle()->id.'/escalate';
    }

    /** Makes $user the helpdesk, as the admin would. */
    protected function makeHelpdesk(?User $user): void
    {
        app(Helpdesk::class)->setPerson($user, $user ?? User::firstOrCreate(['email' => 'admin@test.id'], ['name' => 'Admin']));
        // Sent now, as at the end of the admin's request
        app(LiveUpdates::class)->flush();
        app()->forgetScopedInstances();
    }
}
