<?php

use App\Http\Controllers\Api\AppStatusController;
use App\Http\Controllers\Api\AppTextsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CampaignController;
use App\Http\Controllers\Api\Chat\AgentController as ChatAgent;
use App\Http\Controllers\Api\Chat\ConversationController as Chat;
use App\Http\Controllers\Api\Chat\DeviceController as ChatDevice;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DashboardMaintenanceController;
use App\Http\Controllers\Api\HelpController;
use App\Http\Controllers\Api\LoginScreenController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PrivacyController;
use App\Http\Controllers\Api\RaceController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\SignupController;
use Illuminate\Support\Facades\Route;

Route::get('/auth/config', [AuthController::class, 'config']);
// The bank locks an account after 5 wrong tries; this keeps one phone from trying many accounts
Route::post('/auth/bank-login', [AuthController::class, 'bankLogin'])->middleware('throttle:10,1');
// Accounts with a password set in Mizan (the board of directors, outsource staff); Keycloak also locks after repeated tries
Route::post('/auth/account-login', [AuthController::class, 'accountLogin'])->middleware('throttle:10,1');
// Maintenance and required updates; the app asks before sign-in, so no token is needed
Route::get('/app/status', [AppStatusController::class, 'show'])->middleware('throttle:60,1');
// Themes and banners of the login screen, also before sign-in
Route::get('/login/screen', [LoginScreenController::class, 'show'])->middleware('throttle:60,1');
// The privacy policy, from the login screen too
Route::get('/privacy', [PrivacyController::class, 'show'])->middleware('throttle:60,1');
// The app's texts set in the admin, also before sign-in
Route::get('/app/texts', [AppTextsController::class, 'show'])->middleware('throttle:60,1');

Route::middleware(['auth:api', 'app.gate', 'signup', 'throttle:120,1'])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    // A Google sign-up's profile, sent for an admin to approve
    Route::get('/signup', [SignupController::class, 'show']);
    Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:10,1');
    Route::post('/me/photo', [AuthController::class, 'changePhoto'])->middleware('throttle:profile-photo');
    Route::put('/me/religion', [AuthController::class, 'changeReligion']);
    Route::put('/me/home', [AuthController::class, 'changeHome']);
    Route::get('/religions', [AuthController::class, 'religions']);

    // Dashboards for this user; `url` already contains the filters from their profile
    Route::get('/dashboards', [DashboardController::class, 'mine']);
    // Category tiles above the list, with icon and color
    Route::get('/dashboards/categories', [DashboardController::class, 'categories']);
    // URL with the user's picks in the filter buttons (`selections`: filter id => value from its list)
    Route::post('/dashboards/{id}/url', [DashboardController::class, 'url'])->whereNumber('id');
    // The app opened a dashboard (activity page and morning reminder)
    Route::post('/dashboards/{id}/views', [DashboardController::class, 'view'])->whereNumber('id');
    // Report a problem with a dashboard (reason key + optional note); its maintainers and the helpdesk handle it
    Route::post('/dashboards/{id}/reports', [DashboardController::class, 'report'])->whereNumber('id')->middleware('throttle:dashboard-report');

    // Dashboards this user maintains: taken down every day at 06:00 WIB until they tap Finish
    Route::get('/maintenance/dashboards', [DashboardMaintenanceController::class, 'index']);
    Route::post('/maintenance/dashboards/finish-all', [DashboardMaintenanceController::class, 'finishAll']);
    Route::post('/maintenance/dashboards/{id}/finish', [DashboardMaintenanceController::class, 'finish'])->whereNumber('id');
    Route::post('/maintenance/dashboards/{id}/takedown', [DashboardMaintenanceController::class, 'takedown'])->whereNumber('id');
    // Open reports on those dashboards, or every one for the helpdesk (listed in /maintenance/dashboards): write back to
    // the reporter, take the dashboard down, or finish the report
    Route::post('/maintenance/reports/{id}/replies', [DashboardMaintenanceController::class, 'replyToReport'])->whereNumber('id');
    Route::post('/maintenance/reports/{id}/takedown', [DashboardMaintenanceController::class, 'takedownForReport'])->whereNumber('id');
    Route::post('/maintenance/reports/{id}/finish', [DashboardMaintenanceController::class, 'finishReport'])->whereNumber('id');
    Route::get('/maintenance/reports/{id}/photo', [DashboardMaintenanceController::class, 'reportPhoto'])->whereNumber('id');

    // Campaign posters for this user (popup + Home banners)
    Route::get('/campaigns', [CampaignController::class, 'index']);

    // Notification inbox (push notifications from the admin, reminders, race)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread', [NotificationController::class, 'unread']);
    Route::get('/notifications/missed', [NotificationController::class, 'missed']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id');
    // Daily reminders an iPhone books itself, filled for this person
    Route::get('/reminders', [ReminderController::class, 'index']);

    // FCM tokens of this user's phones (same as /chat/devices)
    Route::post('/devices', [ChatDevice::class, 'store']);
    Route::delete('/devices', [ChatDevice::class, 'destroy']);

    // Sales race: ?scope=my_role|top_person&period=today|season&metric=position|acquisition
    Route::get('/race', [RaceController::class, 'board']);
    // Find people in the same ranking by name or sales code: same options plus ?q=
    Route::get('/race/search', [RaceController::class, 'search']);
    // My own numbers per metric and the last 12 month-ends (profile page)
    Route::get('/race/portfolio', [RaceController::class, 'portfolio']);

    // Help bot: topics and answers for this user; the helpdesk is reached only when an answer didn't help
    Route::get('/help', [HelpController::class, 'index']);
    Route::post('/help/articles/{id}/views', [HelpController::class, 'view'])->whereNumber('id');
    Route::post('/help/articles/{id}/feedback', [HelpController::class, 'feedback'])->whereNumber('id');
    Route::post('/help/articles/{id}/escalate', [HelpController::class, 'escalate'])->whereNumber('id')->middleware('throttle:chat-send');

    // Conversations with the helpdesk. They start from the help bot (above); real-time events come over Reverb (see routes/channels.php).
    Route::prefix('chat')->group(function () {
        Route::get('/config', [Chat::class, 'config']);
        Route::get('/conversations', [Chat::class, 'index']);
        Route::get('/conversations/{conversation}', [Chat::class, 'show']);
        Route::get('/conversations/{conversation}/messages', [Chat::class, 'messages']);
        Route::post('/conversations/{conversation}/messages', [Chat::class, 'send'])->middleware('throttle:chat-send');
        Route::post('/conversations/{conversation}/images', [Chat::class, 'sendImage'])->middleware(['throttle:chat-send', 'throttle:chat-image']);
        Route::post('/conversations/{conversation}/read', [Chat::class, 'read']);
        Route::post('/conversations/{conversation}/close', [Chat::class, 'close']);

        Route::post('/devices', [ChatDevice::class, 'store']);
        Route::delete('/devices', [ChatDevice::class, 'destroy']);

        // The helpdesk, who answers every chat
        Route::get('/agent/desks', [ChatAgent::class, 'desks']);
        Route::get('/agent/conversations', [ChatAgent::class, 'conversations']);
        Route::get('/conversations/{conversation}/events', [ChatAgent::class, 'events']);
    })->whereUuid('conversation');
});

// Chat photos. Never public: the token and the chat's access rules are checked on every download.
// Own limit instead of the 120 above, because one chat screen can show many photos.
Route::middleware(['auth:api', 'app.gate', 'signup', 'throttle:chat-image-view'])->prefix('chat/images')->group(function () {
    Route::get('/{image}', [Chat::class, 'image'])->whereUuid('image');
    Route::get('/{image}/thumb', [Chat::class, 'thumb'])->whereUuid('image');
});
