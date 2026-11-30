<?php

namespace App\Livewire\Notifications;

use App\Models\PushReminder;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The daily reminders: turn them on or off, or delete them. */
#[Title('Daily Reminders')]
class Reminders extends Component
{
    public function toggle(int $id): void
    {
        $reminder = PushReminder::findOrFail($id);
        $reminder->update(['active' => ! $reminder->active]);
    }

    public function delete(int $id): void
    {
        $reminder = PushReminder::findOrFail($id);
        $reminder->delete();
        session()->flash('success', "\"{$reminder->title}\" was deleted.");
    }

    public function render()
    {
        return view('livewire.notifications.reminders', [
            'reminders' => PushReminder::orderBy('send_time')->get(),
        ]);
    }
}
