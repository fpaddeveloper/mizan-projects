# mizan_prayer

Jadwal salat Kemenag (api.myquran.com) atau hitungan sendiri dari koordinat, kartu Rive "Prayer Card", kota yang mengikuti lokasi, dan alarm adzan.

## Pakai

```yaml
dependencies:
  mizan_prayer:
    path: packages/mizan_prayer
```

```dart
import 'package:mizan_prayer/mizan_prayer.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await RiveNative.init();
  MizanPrayer.configure(
    texts: () => const PrayerTextsId(), // atau teks dari l10n app
    adzanNotifier: myNotifications,      // implements AdzanNotifier; tanpa ini adzan tidak dibooking
    fallbackFont: 'assets/fonts/inter/Inter-Medium.ttf',
  );
  runApp(const MyApp());
}

// di layar
PrayerCard(repository: PrayerRepository())
```

- **Teks**: `PrayerTextsEn`, `PrayerTextsId`, atau `PrayerTexts.forDevice`. App dengan l10n sendiri meng-extend `PrayerTexts` (contoh: `AppPrayerTexts` di mizan_go_mobile, `lib/core/prayer/prayer_setup.dart`).
- **Adzan**: suara adzan ada di resource native app (Android `res/raw/adzan.mp3`, iOS `adzan.caf`), jadi app yang menjadwalkan notifikasinya lewat `AdzanNotifier`. Adzan hanya berbunyi setelah `repository.setAdzanAllowed(true)`, dan bisa dimatikan user dengan `setAdzanEnabled(false)`.
- **Lokasi**: default GPS + geocoder (geolocator, geocoding). App perlu izin lokasi (Android `ACCESS_COARSE_LOCATION`, iOS `NSLocationWhenInUseUsageDescription`). Bisa diganti dengan `PrayerRepository(position: ..., placeNames: ...)`.
- **Kota ikut pindah**: kartu mengecek lokasi saat dimulai dan setiap app kembali ke depan (tanpa minta izin lagi). Setelah HP pindah lebih dari 30 km (`moveKm`), tempatnya dicari lagi. Kota yang dipilih manual bertahan sampai HP pindah sejauh itu dari tempat memilihnya. Saat app tertutup tidak ada yang dicek: adzan memakai jadwal 7 hari yang sudah dibooking sampai app dibuka lagi.
- **Kemenag atau hitungan**: tempat yang cocok dengan daftar kota Kemenag memakai jadwal myquran.com. Kalau tidak cocok (atau pencarian gagal), jadwal dihitung dari koordinat dengan kriteria Kemenag (`calculatePrayerTimes`: Subuh 20°, Isya 18°, Dhuha 4,5°, ihtiyat 2 menit dan Dzuhur 3 menit, koreksi elevasi untuk terbit/maghrib). Diuji terhadap myquran.com untuk 6 kota di 3 musim: sama atau beda 1 menit. Tombol info di kartu menunjukkan sumbernya dan menawarkan pilih kota Kemenag.
- **Warna**: `MizanPrayer.configure(style: PrayerStyle(...))`. Default-nya warna Mizan.
- **Test widget**: set `MizanPrayer.riveEnabled = false`, karena test berjalan tanpa library native Rive.

Data yang disimpan di SharedPreferences: `prayer.choice` (kota, manual atau tidak, posisi saat dipilih; menggantikan `prayer.city` dari 0.1), `adzan.enabled`, `adzan.allowed`, `adzan.asked`, `adzan.booked`.
