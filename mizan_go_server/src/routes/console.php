<?php

use App\Dashboard\DashboardMaintenance;
use App\Models\ActivityLog;
use App\Push\PushNotifier;
use App\Push\Reminders;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('push:send-due', function (PushNotifier $notifier) {
    $this->info($notifier->deliverDue().' notification(s) sent.');
})->purpose('Send scheduled push notifications whose time has come');

Schedule::command('push:send-due')->everyMinute()->withoutOverlapping();

Artisan::command('dashboards:daily-takedown', function (DashboardMaintenance $maintenance) {
    $count = $maintenance->runDailyTakedown();
    $this->info($count === null ? 'Nothing due.' : "$count dashboard(s) taken down.");
    // Dashboards whose remaining maintainers were deactivated meanwhile come back
    $settled = $maintenance->settle();
    if ($settled > 0) {
        $this->info("$settled dashboard(s) back with nobody left to check them.");
    }
})->purpose('Take down dashboards with maintainers once a day from 06:00 WIB until they all tap Finish');

// Checked often instead of once at 23:00 UTC, so a server that was off at 06:00 WIB still runs it later that day
Schedule::command('dashboards:daily-takedown')->everyFiveMinutes()->withoutOverlapping();

// Activity log rows older than ActivityLog::KEEP_DAYS
Schedule::command('model:prune', ['--model' => [ActivityLog::class]])->dailyAt('19:30');

Artisan::command('reminders:send-due', function (Reminders $reminders) {
    $this->info($reminders->sendDue().' reminder(s) sent.');
})->purpose('Push the daily reminders whose time has come to Android phones');

Schedule::command('reminders:send-due')->everyMinute()->withoutOverlapping();
