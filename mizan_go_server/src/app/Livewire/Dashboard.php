<?php

namespace App\Livewire;

use App\Activity\ActivityEvent;
use App\Chat\ConversationStatus;
use App\Models\ActivityLog;
use App\Models\ChatConversation;
use App\Models\Dashboard as DashboardModel;
use App\Models\DashboardReport;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Component;

/** The console's home: how much the dashboards are used this week, and what needs an admin's attention. Days are WIB days. */
#[Title('Dashboard')]
class Dashboard extends Component
{
    public const TIMEZONE = 'Asia/Jakarta';

    public function mount()
    {
        // The overview is about the whole app; people with a few permissions start at their first page
        $access = auth()->user()->access();
        if (! $access->isEverything()) {
            return $this->redirectRoute($access->homeRoute(), navigate: true);
        }
    }

    public function render()
    {
        $today = now(self::TIMEZONE)->startOfDay();
        $weekStart = $today->copy()->subDays(6)->utc();
        $prevWeekStart = $today->copy()->subDays(13)->utc();
        $opens = ActivityLog::where('event', ActivityEvent::DashboardOpened);

        $visitsWeek = (clone $opens)->where('created_at', '>=', $weekStart)->count();
        $visitsPrev = (clone $opens)->whereBetween('created_at', [$prevWeekStart, $weekStart])->count();

        return view('livewire.dashboard', [
            'visits' => [
                'week' => $visitsWeek,
                'change' => $visitsPrev > 0 ? (int) round(($visitsWeek - $visitsPrev) / $visitsPrev * 100) : null,
                'viewers' => (clone $opens)->where('created_at', '>=', $weekStart)->distinct()->count('user_id'),
                'activeToday' => ActivityLog::whereIn('event', [ActivityEvent::Login, ActivityEvent::DashboardOpened])
                    ->where('created_at', '>=', $today->copy()->utc())->distinct()->count('user_id'),
            ],
            'tiles' => [
                [
                    'label' => 'Dashboards live',
                    'value' => DashboardModel::where('active', true)->where('maintenance_status', '!=', DashboardModel::DOWN)->count(),
                    'note' => ($down = DashboardModel::where('active', true)->where('maintenance_status', DashboardModel::DOWN)->count())
                        ? "$down down for checking" : DashboardModel::count().' dashboards in total',
                    'alert' => $down > 0,
                    'href' => route($down ? 'dashboards.maintenance' : 'dashboards.index'),
                ],
                [
                    'label' => 'Open reports',
                    'value' => $reports = DashboardReport::whereNull('resolved_at')->count(),
                    'note' => $reports ? 'Problems users reported' : 'Nothing to fix',
                    'alert' => $reports > 0,
                    'href' => route('dashboards.reports'),
                ],
                [
                    'label' => 'Users',
                    'value' => User::where('is_active', true)->count(),
                    'note' => User::where('is_active', true)->whereNull('last_login_at')->count().' never signed in',
                    'alert' => false,
                    'href' => route('users.index'),
                ],
                [
                    'label' => 'Chats waiting',
                    'value' => $waiting = ChatConversation::where('status', ConversationStatus::Waiting)->count(),
                    'note' => ChatConversation::where('status', ConversationStatus::Active)->count().' being handled',
                    'alert' => $waiting > 0,
                    'href' => route('help.helpdesk'),
                ],
            ],
        ]);
    }
}
