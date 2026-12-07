# Mizan Server

Backend + halaman admin Mizan (Laravel 13, Livewire 4, Tailwind 4), dengan login terpusat lewat Keycloak.

```
          SSO / auth-service Mega Syariah
                     |
         Keycloak (realm "mizan")    <- satu akun untuk semua layanan
          /         |          \
   Admin web     Mobile      Moodle / layanan lain (nanti)
   (Laravel)    (Flutter)
```

- Hanya user yang **didaftarkan admin** yang bisa login. Email yang belum terdaftar ditolak oleh Keycloak.
- Keycloak adalah sumber data utama user (nama, email, NIP, job title, marketing name/sales code, branch, role, foto). Laravel menyimpan salinannya.
- Role Mizan: `super_admin`, `admin`, `user` (client role `mizan` di Keycloak).

Instalasi di server baru: [../docs/README.md](../docs/README.md) bagian A
Menjalankan di laptop (development): [../docs/README.md](../docs/README.md) bagian A9

## Push notification

Server mengirim push lewat Firebase Cloud Messaging (`app/Chat/Push/FcmClient.php`, service account di
`secrets/firebase-service-account.json`) ke **semua HP yang punya token**, Android maupun iPhone:

- notifikasi dari admin dan dari fitur (`app/Jobs/SendPushNotification.php`);
- chat (`app/Jobs/SendChatPush.php`);
- reminder harian (`app/Jobs/SendReminderPush.php`). Reminder hanya berlaku sampai 30 menit setelah jamnya, jadi HP
  yang mati tidak berbunyi untuk reminder yang sudah lewat.

**Untuk iPhone, server sudah siap untuk APNs.** iPhone baru punya token setelah APNs diaktifkan di aplikasi
([../docs/README.md](../docs/README.md) bagian B4b). Sampai saat itu, iPhone memakai `GET /api/notifications/missed`
dan `GET /api/reminders`. Kedua endpoint itu tetap dibiarkan untuk versi aplikasi yang belum punya APNs.

## Versi

| Komponen | Versi | Catatan |
|---|---|---|
| PHP | 8.5.13 | Minimal 8.5.12 (patch PHP2Shell, CVE-2026-109618/109619). `session.upload_progress` dimatikan (CVE-2026-115560) |
| Laravel Octane | 2.26 | Prod/STD: FrankenPHP 1.14.0, 16 worker (`OCTANE_WORKERS`). Dev tetap PHP-FPM (20 worker) |
| Laravel | 13.40 | |
| Livewire | 4.4.8 | |
| Keycloak | 26.8.1 | |
| PostgreSQL | 18.6 | |
| Redis | 8.10.3 | Cache (termasuk rate limiter) dan queue. phpredis 6.3.0. Session tetap di PostgreSQL |
| Nginx | 1.30.6 | Hanya dev |

Cek kerentanan dependensi: `docker compose exec app composer audit` dan `docker compose run --rm node npm audit`.
