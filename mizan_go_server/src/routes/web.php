<?php

use App\Http\Controllers\Admin\CustomerFormatFileController;
use App\Http\Controllers\Admin\ReportPhotoController;
use App\Http\Controllers\Auth\KeycloakLoginController;
use App\Http\Controllers\PrivacyPageController;
use App\Livewire\Activity;
use App\Livewire\AppLock;
use App\Livewire\AppTexts;
use App\Livewire\Areas;
use App\Livewire\Branches;
use App\Livewire\BranchImport;
use App\Livewire\Campaigns;
use App\Livewire\Customers;
use App\Livewire\Dashboard;
use App\Livewire\Dashboards;
use App\Livewire\Groups;
use App\Livewire\Help;
use App\Livewire\Helpdesk;
use App\Livewire\LoginScreen;
use App\Livewire\Notifications;
use App\Livewire\PrivacyPolicy;
use App\Livewire\Profile;
use App\Livewire\RaceData;
use App\Livewire\Religions;
use App\Livewire\RmWorkstation;
use App\Livewire\Users;
use Illuminate\Support\Facades\Route;

// Public, for the app stores
Route::get('/privacy', PrivacyPageController::class)->middleware('throttle:60,1')->name('privacy.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [KeycloakLoginController::class, 'show'])->name('login');
    Route::get('/auth/redirect', [KeycloakLoginController::class, 'redirect'])->name('auth.redirect');
});
Route::get('/auth/callback', [KeycloakLoginController::class, 'callback'])->name('auth.callback');
Route::post('/logout', [KeycloakLoginController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::redirect('/', '/dashboard');
    Route::livewire('/dashboard', Dashboard::class)->name('dashboard');
    Route::livewire('/profile', Profile::class)->name('profile');

    Route::middleware('perm:users.manage')->group(function () {
        Route::livewire('/users', Users\Index::class)->name('users.index');
        Route::livewire('/users/create', Users\Form::class)->name('users.create');
        Route::livewire('/users/import', Users\Import::class)->name('users.import');
        Route::livewire('/users/{user}/edit', Users\Form::class)->name('users.edit');
    });
    Route::middleware('perm:groups.manage')->group(function () {
        Route::livewire('/groups', Groups\Index::class)->name('groups.index');
        Route::livewire('/groups/new', Groups\Form::class)->name('groups.create');
        Route::livewire('/groups/{id}', Groups\Form::class)->whereNumber('id')->name('groups.edit');
    });
    Route::middleware('perm:master.manage')->group(function () {
        Route::livewire('/branches', Branches::class)->name('branches.index');
        Route::livewire('/branches/import', BranchImport::class)->name('branches.import');
        Route::livewire('/areas', Areas::class)->name('areas.index');
        Route::livewire('/religions', Religions::class)->name('religions.index');
    });
    Route::livewire('/activity', Activity::class)->middleware('perm:activity.view')->name('activity');
    Route::middleware('perm:system.manage')->group(function () {
        Route::livewire('/app-lock', AppLock::class)->name('app-lock');
        // Opened from the Help Center, but only for system.manage
        Route::livewire('/help/helpdesk', Helpdesk::class)->name('help.helpdesk');
        Route::livewire('/privacy-policy', PrivacyPolicy::class)->name('privacy-policy');
    });
    Route::middleware('perm:help.manage')->group(function () {
        Route::livewire('/help', Help\Index::class)->name('help.index');
        Route::livewire('/help/topics/new', Help\TopicForm::class)->name('help.topics.create');
        Route::livewire('/help/topics/{id}', Help\TopicForm::class)->whereNumber('id')->name('help.topics.edit');
        Route::livewire('/help/topics/{topic}/answers/new', Help\ArticleForm::class)->whereNumber('topic')->name('help.articles.create');
        Route::livewire('/help/answers/{id}', Help\ArticleForm::class)->whereNumber('id')->name('help.articles.edit');
    });
    Route::middleware('perm:dashboard.manage')->group(function () {
        Route::livewire('/dashboards', Dashboards\Index::class)->name('dashboards.index');
        Route::livewire('/dashboards/new', Dashboards\Form::class)->name('dashboards.create');
        Route::livewire('/dashboards/categories', Dashboards\Categories::class)->name('dashboards.categories');
        Route::livewire('/dashboards/maintenance', Dashboards\Maintenance::class)->name('dashboards.maintenance');
        Route::livewire('/dashboards/{id}', Dashboards\Form::class)->whereNumber('id')->name('dashboards.edit');
    });
    Route::middleware('perm:dashboard.reports')->group(function () {
        Route::livewire('/dashboards/reports', Dashboards\Reports::class)->name('dashboards.reports');
        Route::get('/dashboards/reports/photos/{photo}', [ReportPhotoController::class, 'full'])->whereUuid('photo')->name('dashboards.reports.photo');
        Route::get('/dashboards/reports/photos/{photo}/thumb', [ReportPhotoController::class, 'thumb'])->whereUuid('photo')->name('dashboards.reports.photo.thumb');
    });
    Route::livewire('/race-data', RaceData::class)->middleware('perm:race.upload')->name('race-data');
    Route::livewire('/rm-workstation', RmWorkstation::class)->middleware('perm:workstation.view')->name('rm-workstation');
    Route::middleware('perm:push.send')->group(function () {
        Route::livewire('/notifications', Notifications\Index::class)->name('notifications.index');
        Route::livewire('/notifications/new', Notifications\Form::class)->name('notifications.create');
        Route::livewire('/notifications/reminders', Notifications\Reminders::class)->name('notifications.reminders');
        Route::livewire('/notifications/reminders/new', Notifications\ReminderForm::class)->name('notifications.reminders.create');
        Route::livewire('/notifications/reminders/{id}', Notifications\ReminderForm::class)->whereNumber('id')->name('notifications.reminders.edit');
    });
    Route::middleware('perm:campaign.manage')->group(function () {
        Route::livewire('/campaigns', Campaigns\Index::class)->name('campaigns.index');
        Route::livewire('/campaigns/new', Campaigns\Form::class)->name('campaigns.create');
        Route::livewire('/campaigns/{id}', Campaigns\Form::class)->whereNumber('id')->name('campaigns.edit');
    });
    Route::livewire('/app-texts', AppTexts\Index::class)->middleware('perm:app_text.manage')->name('app-texts.index');
    Route::middleware('perm:login_screen.manage')->group(function () {
        Route::livewire('/login-screen', LoginScreen\Index::class)->name('login-screen.index');
        Route::livewire('/login-screen/themes/new', LoginScreen\ThemeForm::class)->name('login-screen.themes.create');
        Route::livewire('/login-screen/themes/{id}', LoginScreen\ThemeForm::class)->whereNumber('id')->name('login-screen.themes.edit');
        Route::livewire('/login-screen/templates/new', LoginScreen\TemplateForm::class)->name('login-screen.templates.create');
        Route::livewire('/login-screen/templates/{id}', LoginScreen\TemplateForm::class)->whereNumber('id')->name('login-screen.templates.edit');
    });
    Route::middleware('perm:customers.upload')->group(function () {
        Route::livewire('/customers', Customers\Index::class)->name('customers.index');
        Route::get('/customers/format.xlsx', CustomerFormatFileController::class)->name('customers.format-file');
        Route::livewire('/customers/format', Customers\FormatEditor::class)->name('customers.format');
    });
});
