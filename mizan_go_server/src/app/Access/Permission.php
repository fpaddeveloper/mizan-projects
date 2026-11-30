<?php

namespace App\Access;

/**
 * What a group can let its members do in the admin. Scoped permissions also need a scope when the group
 * is given to someone: which branches' people (the RM of a row) it covers.
 */
enum Permission: string
{
    case CustomerData = 'customers.upload';
    case WorkstationView = 'workstation.view';
    case RaceUpload = 'race.upload';
    case DashboardManage = 'dashboard.manage';
    case DashboardReports = 'dashboard.reports';
    case PushSend = 'push.send';
    case CampaignManage = 'campaign.manage';
    case HelpManage = 'help.manage';
    case LoginScreenManage = 'login_screen.manage';
    case AppTextManage = 'app_text.manage';
    case MasterManage = 'master.manage';
    case UsersManage = 'users.manage';
    case GroupsManage = 'groups.manage';
    case ActivityView = 'activity.view';
    case SystemManage = 'system.manage';

    public function label(): string
    {
        return match ($this) {
            self::CustomerData => 'Upload the RM Workstation and the customer data',
            self::WorkstationView => 'See the RM Workstation',
            self::RaceUpload => 'Upload race data',
            self::DashboardManage => 'Manage dashboards, categories and maintenance',
            self::DashboardReports => 'Follow up dashboard reports',
            self::PushSend => 'Send notifications',
            self::CampaignManage => 'Manage campaigns',
            self::HelpManage => 'Manage the help center',
            self::LoginScreenManage => 'Manage the login screen',
            self::AppTextManage => 'Change and translate the app\'s texts',
            self::MasterManage => 'Manage branches, areas and religions',
            self::UsersManage => 'Manage users and import employee data',
            self::GroupsManage => 'Manage groups',
            self::ActivityView => 'See the activity log',
            self::SystemManage => 'App lock, the helpdesk and the privacy policy',
        };
    }

    public function feature(): string
    {
        return match ($this) {
            self::CustomerData, self::WorkstationView => 'RM Workstation',
            self::RaceUpload => 'Race',
            self::DashboardManage, self::DashboardReports => 'Dashboard',
            self::PushSend, self::CampaignManage, self::HelpManage, self::LoginScreenManage, self::AppTextManage => 'Content',
            self::MasterManage, self::UsersManage, self::GroupsManage, self::ActivityView => 'Accounts and data',
            self::SystemManage => 'System',
        };
    }

    public function scoped(): bool
    {
        return $this === self::WorkstationView;
    }

    /** @return array<string, list<self>> feature => its permissions, in this order */
    public static function byFeature(): array
    {
        $out = [];
        foreach (self::cases() as $p) {
            $out[$p->feature()][] = $p;
        }

        return $out;
    }
}
