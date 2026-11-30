<?php

return [
    // Largest CSV the admin can upload, in kilobytes.
    'max_upload_kb' => 20_480,

    // Ranking rows per page in the API (the user's own row is always included).
    'list_limit' => 50,

    // Largest page the app may ask for.
    'max_page' => 200,
];
