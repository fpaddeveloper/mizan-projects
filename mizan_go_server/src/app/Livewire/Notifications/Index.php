<?php

namespace App\Livewire\Notifications;

use App\Models\PushNotification;
use App\Push\PushNotifier;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Every notification sent or scheduled, with how many people read it. Tabs group them by what sent them and only show
 * when they have something, with how many. Daily reminders aren't listed: phones get them straight away (iPhones book
 * them themselves), so they have their own page.
 */
#[Title('Notifications')]
class Index extends Component
{
    use WithPagination;

    /** Badge on each row. */
    public const KINDS = [
        PushNotification::KIND_MANUAL => 'Sent by admin',
        PushNotification::KIND_DASHBOARD_MAINTENANCE => 'Dashboard maintenance',
        PushNotification::KIND_DASHBOARD_UPDATED => 'Dashboard updated',
        PushNotification::KIND_DASHBOARD_REPORT => 'Dashboard report',
        PushNotification::KIND_SIGNUP => 'Sign-up',
    ];

    /** Tab => [label, kinds in it]. */
    public const TABS = [
        'manual' => ['Sent by admin', [PushNotification::KIND_MANUAL]],
        'dashboard' => ['Dashboard', [
            PushNotification::KIND_DASHBOARD_MAINTENANCE,
            PushNotification::KIND_DASHBOARD_UPDATED,
            PushNotification::KIND_DASHBOARD_REPORT,
        ]],
        'signup' => ['Sign-up', [PushNotification::KIND_SIGNUP]],
    ];

    /** A key of TABS; '' = all. */
    #[Url(except: '')]
    public string $kind = '';

    public function paginationView(): string
    {
        return 'partials.pagination';
    }

    public function setKind(string $kind): void
    {
        $this->kind = array_key_exists($kind, self::TABS) ? $kind : '';
        $this->resetPage();
    }

    public function cancel(int $id, PushNotifier $notifier): void
    {
        $notification = PushNotification::findOrFail($id);
        if ($notifier->cancel($notification)) {
            session()->flash('success', "\"{$notification->title}\" was cancelled.");
        }
    }

    public function render()
    {
        $notifications = PushNotification::query()
            ->with('creator:id,name')
            ->withCount(['recipients as read_count' => fn ($q) => $q->whereNotNull('push_notification_recipients.read_at')])
            ->when(isset(self::TABS[$this->kind]), fn ($q) => $q->whereIn('kind', self::TABS[$this->kind][1]))
            ->orderByRaw('case when status = ? then 0 else 1 end', [PushNotification::STATUS_SCHEDULED])
            ->orderByDesc('id')
            ->paginate(20);

        $perKind = PushNotification::selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind');
        $tabs = ['' => ['All', $perKind->sum()]];
        foreach (self::TABS as $key => [$label, $kinds]) {
            $count = $perKind->only($kinds)->sum();
            // An empty tab stays only while it is picked (e.g. from a saved link)
            if ($count > 0 || $key === $this->kind) {
                $tabs[$key] = [$label, $count];
            }
        }

        return view('livewire.notifications.index', [
            'notifications' => $notifications,
            'tabs' => $tabs,
            'timezone' => config('push.timezone'),
        ]);
    }
}
