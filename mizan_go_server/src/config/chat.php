<?php

return [
    // Messages per page in the API.
    'page_size' => 30,

    // Longest message, in characters.
    'max_body' => 4_000,

    // Messages one person may send per minute.
    'send_per_minute' => 30,

    // Photos: longest side of the full picture and of the small one shown in the chat bubble, in pixels.
    'image_side' => 2048,
    'image_thumb_side' => 480,

    // Photos one person may send per minute and per day.
    'images_per_minute' => 10,
    'images_per_day' => 200,

    // Photo downloads per minute per person (a chat can show many at once).
    'image_views_per_minute' => 300,

    // Characters of a message shown in a push notification.
    'preview_length' => 100,

    // Firebase service account JSON for push notifications. Empty turns push off.
    'firebase_credentials' => env('FIREBASE_CREDENTIALS'),
];
