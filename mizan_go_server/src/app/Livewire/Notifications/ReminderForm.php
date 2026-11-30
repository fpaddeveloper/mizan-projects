<?php

namespace App\Livewire\Notifications;

use App\Chat\Push\FcmClient;
use App\Livewire\Concerns\PicksAudience;
use App\Models\DeviceToken;
use App\Models\PushReminder;
use App\Push\ReminderText;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Write a daily reminder: its words, where it opens, its days and time, and who gets it. */
#[Title('Daily Reminder')]
class ReminderForm extends Component
{
    use PicksAudience;

    public ?int $reminderId = null;

    public string $title = '';

    public string $body = '';

    public string $target = 'home';

    public string $sendTime = '08:00';

    /** @var int[] */
    public array $days = [1, 2, 3, 4, 5];

    public bool $active = true;

    public function mount(?int $id = null): void
    {
        if ($id === null) {
            $this->everyone = true;

            return;
        }
        $reminder = PushReminder::findOrFail($id);
        $this->reminderId = $reminder->id;
        $this->title = $reminder->title;
        $this->body = $reminder->body;
        $this->target = $reminder->target;
        $this->sendTime = $reminder->send_time;
        $this->days = $reminder->days;
        $this->active = $reminder->active;
        $this->fillAudience($reminder->audienceOf());
    }

    public function sendTest(FcmClient $fcm, ReminderText $text): void
    {
        $this->validateReminder();
        $filled = $text->render($this->title, $this->body, auth()->user());
        if ($filled === null) {
            $this->addError('title', 'You are not in the race, so {rank}, {top_name} or {gap} can\'t be filled for you.');

            return;
        }
        $tokens = DeviceToken::where('user_id', auth()->id())->pluck('token');
        $fcm->sendEach($tokens->map(fn (string $token) => [
            'token' => $token, 'title' => $filled[0], 'body' => $filled[1], 'data' => ['type' => 'reminder', 'target' => $this->target],
        ])->all());
        session()->flash('success', $tokens->isEmpty()
            ? 'You have no phone with the app and notifications on.'
            : 'Test sent to your phone: "'.$filled[0].'".');
    }

    public function save()
    {
        $this->validateReminder();
        if ($this->audience->isEmpty()) {
            $this->addError('audience', 'Choose who should get this reminder.');

            return null;
        }

        $data = [
            'title' => $this->title,
            'body' => $this->body,
            'target' => $this->target,
            'send_time' => $this->sendTime,
            'days' => $this->days,
            'audience' => $this->audience->toArray(),
            'active' => $this->active,
        ];
        if ($this->reminderId) {
            PushReminder::findOrFail($this->reminderId)->update($data);
        } else {
            PushReminder::create($data + ['created_by' => auth()->id()]);
        }
        session()->flash('success', "\"{$this->title}\" is saved.");

        return $this->redirectRoute('notifications.reminders', navigate: true);
    }

    private function validateReminder(): void
    {
        $this->title = trim($this->title);
        $this->body = trim($this->body);
        $this->days = array_values(array_unique(array_map('intval', $this->days)));
        sort($this->days);
        $this->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:500'],
            'target' => ['required', Rule::in(array_keys(PushReminder::TARGETS))],
            'sendTime' => ['required', 'date_format:H:i'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
        ], ['days.required' => 'Pick at least one day.', 'days.min' => 'Pick at least one day.']);
    }

    public function render()
    {
        return view('livewire.notifications.reminder-form', [
            ...$this->audienceOptions(),
            'targets' => PushReminder::TARGETS,
            'words' => ReminderText::WORDS,
        ]);
    }
}
