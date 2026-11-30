<?php

return [
    // Timezone for schedules and for times shown in the admin (employees are in WIB).
    'timezone' => env('PUSH_TIMEZONE', 'Asia/Jakarta'),

    // Notifications per page in the app inbox.
    'page_size' => 30,

    // Days a notification stays in the app inbox.
    'inbox_days' => 90,

    // Users per queued send job.
    'chunk' => 500,
];
