<?php

namespace App\Livewire\Notifications;

use App\Livewire\Concerns\PicksAudience;
use App\Models\Dashboard;
use App\Models\DeviceToken;
use App\Models\PushNotification;
use App\Push\Audience;
use App\Push\PushNotifier;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Write a notification, pick who gets it, and send it now or later. */
#[Title('New Notification')]
class Form extends Component
{
    use PicksAudience;

    public string $title = '';

    public string $body = '';

    public string $target = 'home';

    public ?int $dashboardId = null;

    public string $when = 'now';

    // Local time in push.timezone, from <input type="datetime-local">
    public string $sendAt = '';

    /** People it would reach now, and how many of them have the app with notifications on. */
    #[Computed]
    public function reach(): array
    {
        $ids = $this->audience->query()->select('id');

        return [
            'people' => $this->audience->query()->count(),
            'devices' => DeviceToken::whereIn('user_id', $ids)->distinct()->count('user_id'),
        ];
    }

    public function sendTest(PushNotifier $notifier): void
    {
        $this->validateMessage();
        $notifier->create($this->message(), Audience::people([auth()->id()]), auth()->user());
        session()->flash('success', 'Test sent to you. Check your phone and the app inbox.');
    }

    public function send(PushNotifier $notifier)
    {
        $this->validateMessage();
        if ($this->audience->isEmpty()) {
            $this->addError('audience', 'Choose who should get this notification.');

            return null;
        }

        $at = null;
        if ($this->when === 'later') {
            $this->validate(['sendAt' => ['required', 'date']], ['sendAt.required' => 'Choose when to send it.']);
            $at = Carbon::parse($this->sendAt, config('push.timezone'))->utc();
            if (! $at->isFuture()) {
                $this->addError('sendAt', 'Choose a time in the future.');

                return null;
            }
        }

        $notification = $notifier->create($this->message(), $this->audience, auth()->user(), $at);

        session()->flash('success', $at
            ? "\"{$notification->title}\" is scheduled for ".$at->timezone(config('push.timezone'))->format('j M Y, H:i').'.'
            : "\"{$notification->title}\" was sent to {$notification->recipients_count} people.");

        return $this->redirectRoute('notifications.index', navigate: true);
    }

    private function validateMessage(): void
    {
        $this->title = trim($this->title);
        $this->body = trim($this->body);
        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'target' => ['required', Rule::in(array_keys(PushNotification::TARGETS))],
            'dashboardId' => ['nullable', 'integer', Rule::exists('dashboards', 'id')],
        ]);
    }

    private function message(): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'target' => $this->target,
            'target_id' => $this->target === 'dashboard' ? $this->dashboardId : null,
        ];
    }

    public function render()
    {
        return view('livewire.notifications.form', [
            ...$this->audienceOptions(),
            'dashboards' => Dashboard::where('active', true)->orderBy('sort_order')->orderBy('title')->get(['id', 'title', 'category']),
            'targets' => PushNotification::TARGETS,
        ]);
    }
}
