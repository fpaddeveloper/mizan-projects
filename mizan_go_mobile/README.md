# Mizan Go Mobile

Aplikasi Android dan iOS Mizan Go (Flutter). Backend-nya `mizan_go_server`.

- Build, signing dan rilis: [../docs/README.md](../docs/README.md) bagian B

```bash
flutter pub get
flutter test
flutter run --dart-define-from-file=config/dev.json   # server di laptop (http://localhost:8080)
flutter run --dart-define-from-file=config/std.json   # server production, isi domainnya dulu
```

| Folder | Isi |
|---|---|
| `lib/` | Kode aplikasi, per fitur di `lib/features/` |
| `lib/l10n/` | Teks Indonesia dan Inggris (`app_id.arb`, `app_en.arb`); `flutter gen-l10n` lalu `dart run tool/gen_app_texts.dart` setelah mengubahnya |
| `packages/mizan_prayer/` | Fitur jadwal salat dan adzan, dipakai lewat `path:` di `pubspec.yaml` |
| `config/` | Alamat server untuk `--dart-define-from-file` |
| `test/` | Tes widget dan unit |

## Push notification

Android dan iPhone memakai Firebase Cloud Messaging. **Untuk iPhone, kode sudah siap untuk APNs**; yang belum
hanya aktivasinya (akun Apple Developer, APNs key di Firebase, capability *Push Notifications* di Xcode). Langkahnya
ada di [../docs/README.md](../docs/README.md) bagian B4b. Tidak ada kode yang perlu diubah.

| File | Peran |
|---|---|
| `lib/core/push/push_service.dart` | Meminta izin, menunggu token APNs di iPhone, lalu mendaftarkan token ke server (`POST /api/devices`) |
| `lib/core/push/missed_notifications.dart` | Sementara iPhone belum punya token: menanyakan notifikasi yang terlewat. Berhenti sendiri setelah token terdaftar |
| `lib/core/push/daily_reminders.dart` | Sementara iPhone belum punya token: memasang reminder harian di HP. Setelah token terdaftar, reminder di HP dibatalkan dan server yang mengirimnya |

Peralihan ini otomatis: token iPhone baru ada setelah APNs aktif, jadi build sebelum itu tetap memakai cara
sementara, dan tidak ada notifikasi yang berbunyi dua kali.

`ios/Runner/Runner.entitlements` sengaja belum berisi `aps-environment`. Dengan Apple ID pribadi (personal team),
build yang memakai entitlement itu gagal ditandatangani; Xcode menambahkannya saat capability *Push Notifications*
diaktifkan dengan Team perusahaan.
