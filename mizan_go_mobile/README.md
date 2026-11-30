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
