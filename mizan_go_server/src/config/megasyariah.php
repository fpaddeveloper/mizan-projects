<?php

// Auth-service Bank Mega Syariah (API Specification Auth-Service v1.5): pegawai masuk di form aplikasi
// dengan NIP LDAP; server Mizan memeriksanya ke auth-service lalu membuka sesi Mizan untuk pegawai itu.
return [
    'auth' => [
        // Base URL, mis. https://apimanager.megasyariah.co.id/auth-service (prod) atau
        // https://cb-dev.megasyariah.co.id/auth-service (dev). Kosong = login bank tidak aktif.
        'url' => rtrim((string) env('MEGASYARIAH_AUTH_URL', ''), '/'),

        // Dari API manager (WSO2); diberikan bank dalam file terpisah
        'api_key' => env('MEGASYARIAH_AUTH_API_KEY'),

        // Client Mizan yang didaftarkan di auth-service
        'client_id' => env('MEGASYARIAH_AUTH_CLIENT_ID'),
        'client_secret' => env('MEGASYARIAH_AUTH_CLIENT_SECRET'),

        // v1: NIP + password LDAP. v2: NIP + password + kode TOTP. v3: NIP + kode TOTP (tanpa password).
        'version' => in_array(env('MEGASYARIAH_AUTH_VERSION'), ['v1', 'v2', 'v3'], true) ? env('MEGASYARIAH_AUTH_VERSION') : 'v1',

        // true = pegawai harus punya role client Mizan di auth-service (header check-role)
        'check_role' => filter_var(env('MEGASYARIAH_AUTH_CHECK_ROLE', false), FILTER_VALIDATE_BOOL),

        'timeout' => (int) env('MEGASYARIAH_AUTH_TIMEOUT', 10),

        // Hanya untuk APP_ENV=local/testing: auth-service tiruan di dalam Mizan. Password = NIP tanpa
        // titik (seperti user testing di dokumen bank), kode TOTP 123456. Tidak pernah aktif di server.
        'mock' => filter_var(env('MEGASYARIAH_AUTH_MOCK', false), FILTER_VALIDATE_BOOL),
    ],
];
