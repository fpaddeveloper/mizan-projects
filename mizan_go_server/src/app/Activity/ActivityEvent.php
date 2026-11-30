<?php

namespace App\Activity;

enum ActivityEvent: string
{
    case Login = 'login';
    case LoginRejected = 'login_rejected';
    case Logout = 'logout';
    case DashboardOpened = 'dashboard_opened';
    case DashboardReported = 'dashboard_reported';
    case FaqOpened = 'faq_opened';
    case HelpEscalated = 'help_escalated';

    public function label(): string
    {
        return match ($this) {
            self::Login => 'Signed in',
            self::LoginRejected => 'Sign-in refused',
            self::Logout => 'Signed out',
            self::DashboardOpened => 'Opened dashboard',
            self::DashboardReported => 'Reported dashboard',
            self::FaqOpened => 'Read an FAQ',
            self::HelpEscalated => 'Asked a call center',
        };
    }

    /** Badge colors on the Activity page. */
    public function tone(): string
    {
        return match ($this) {
            self::Login => 'bg-mint text-brand',
            self::LoginRejected => 'bg-danger-soft text-danger-text',
            self::Logout => 'bg-canvas text-ink-muted',
            self::DashboardOpened => 'bg-primary-soft text-primary-deep',
            self::DashboardReported => 'bg-gold-soft text-gold-ink',
            self::FaqOpened => 'bg-canvas text-ink',
            self::HelpEscalated => 'bg-navy text-white',
        };
    }
}
