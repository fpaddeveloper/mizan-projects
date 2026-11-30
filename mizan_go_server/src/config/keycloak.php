<?php

return [
    // Alamat Keycloak yang dibuka browser / aplikasi mobile (juga dipakai sebagai issuer token)
    'public_url' => rtrim(env('KEYCLOAK_PUBLIC_URL', 'http://localhost:8180'), '/'),

    // Alamat Keycloak untuk panggilan server-ke-server. Di Docker dev: http://keycloak:8080
    'internal_url' => rtrim(env('KEYCLOAK_INTERNAL_URL', env('KEYCLOAK_PUBLIC_URL', 'http://localhost:8180')), '/'),

    'realm' => env('KEYCLOAK_REALM', 'mizan'),

    // Client untuk login admin web + Admin API (service account)
    'admin_client_id' => env('KEYCLOAK_ADMIN_CLIENT_ID', 'mizan-admin'),
    'admin_client_secret' => env('KEYCLOAK_ADMIN_CLIENT_SECRET'),

    // Client yang menyimpan role Mizan dan menjadi audience token API
    'app_client_id' => env('KEYCLOAK_APP_CLIENT_ID', 'mizan'),

    // Client yang boleh memanggil API dengan access token (azp)
    'api_allowed_clients' => array_filter(explode(',', env('KEYCLOAK_API_ALLOWED_CLIENTS', 'mizan-mobile'))),

    // Tombol login yang ditampilkan. Harus sama dengan IdP yang aktif di Keycloak.
    'identity_providers' => array_values(array_filter([
        env('MEGASYARIAH_CLIENT_ID') ? ['alias' => 'megasyariah', 'name' => 'Mega Syariah'] : null,
        filter_var(env('GOOGLE_ENABLED', false), FILTER_VALIDATE_BOOL) && env('GOOGLE_CLIENT_ID')
            ? ['alias' => 'google', 'name' => 'Google'] : null,
    ])),

    // Cara login yang ditawarkan aplikasi mobile, diatur saat deploy (boleh dua-duanya)
    'login' => [
        // Form username + password di aplikasi (Keycloak direct grant). setup.sh menyalakan direct grant
        // di Keycloak dari variabel yang sama, jadi tombol dan izinnya selalu sejalan.
        'password' => filter_var(env('MOBILE_PASSWORD_LOGIN', false), FILTER_VALIDATE_BOOL),
        // Tombol yang membuka portal SSO Mega Syariah di browser, seperti login Google.
        // Perlu MEGASYARIAH_* terisi supaya IdP-nya aktif di Keycloak.
        'portal' => filter_var(env('MEGASYARIAH_PORTAL_LOGIN', true), FILTER_VALIDATE_BOOL) && filled(env('MEGASYARIAH_CLIENT_ID')),
    ],

    // Host yang diizinkan untuk mengunduh foto profil dari SSO
    'avatar_allowed_hosts' => array_filter(explode(',', env('AVATAR_ALLOWED_HOSTS', '*.googleusercontent.com'))),

    'super_admin' => [
        'email' => env('SUPER_ADMIN_EMAIL'),
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
    ],
];
