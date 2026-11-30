import 'dart:ui' show PlatformDispatcher;

import '../mizan_prayer_config.dart' show MizanPrayer;

/// Every text the prayer feature shows.
///
/// The package ships English and Indonesian. An app with its own
/// translations (or texts set by its admins) implements this class and hands
/// it to [MizanPrayer.configure].
abstract class PrayerTexts {
  /// Const constructor for subclasses.
  const PrayerTexts();

  /// Indonesian when the phone is set to Indonesian, else English.
  static PrayerTexts forDevice() =>
      PlatformDispatcher.instance.locale.languageCode == 'id'
      ? const PrayerTextsId()
      : const PrayerTextsEn();

  String get imsak;
  String get fajr;
  String get sunrise;
  String get dhuha;
  String get dhuhr;
  String get asr;
  String get maghrib;
  String get isha;

  /// Adzan notification body: "It's time for Asr · Kota Bandung".
  String itsTime(String prayer, String city);

  /// Card heading before a schedule is loaded.
  String get timesLabel;

  /// Card heading above the next prayer.
  String get nextLabel;
  String get now;
  String inHours(int h, int m);
  String inMinutes(int m);
  String inSeconds(int m, String s);
  String get findingLocation;
  String get tapChooseCity;
  String get loading;
  String get notLoaded;
  String get chooseYourCity;
  String get searchCity;
  String get chooseCity;

  /// Screen reader label of the card.
  String semantics(String location, String next, String countdown);
  String get listNotLoaded;
  String get tryAgain;
  String get noMatches;
  String get animationUnavailable;

  /// Spot with no name from the phone's geocoder.
  String get yourLocation;

  /// Title of the sheet saying where the times come from, and label of the
  /// card's info button that opens it.
  String get sourceTitle;

  /// Heading when the times are Kemenag's own.
  String get sourceKemenag;

  /// The city was found from the location.
  String sourceKemenagBody(String city);

  /// The city was picked by hand.
  String sourceManualBody(String city);

  /// Heading when the times are calculated from the coordinates.
  String get sourceCalculated;

  /// Why they are calculated, and how close they are.
  String sourceCalculatedBody(String place);
  String get changeCity;

  /// Button for exact Kemenag times: pick the nearest city in the list.
  String get chooseKemenagCity;

  /// Button to go back from a hand-picked city to the location.
  String get followLocation;
  String get locationUnavailable;
}

/// English texts.
class PrayerTextsEn extends PrayerTexts {
  /// English texts.
  const PrayerTextsEn();

  @override
  String get imsak => 'Imsak';
  @override
  String get fajr => 'Fajr';
  @override
  String get sunrise => 'Sunrise';
  @override
  String get dhuha => 'Dhuha';
  @override
  String get dhuhr => 'Dhuhr';
  @override
  String get asr => 'Asr';
  @override
  String get maghrib => 'Maghrib';
  @override
  String get isha => 'Isha';
  @override
  String itsTime(String prayer, String city) => "It's time for $prayer · $city";
  @override
  String get timesLabel => 'PRAYER TIMES';
  @override
  String get nextLabel => 'NEXT PRAYER';
  @override
  String get now => 'now';
  @override
  String inHours(int h, int m) => 'in ${h}h ${m}m';
  @override
  String inMinutes(int m) => 'in ${m}m';
  @override
  String inSeconds(int m, String s) => 'in ${m}m ${s}s';
  @override
  String get findingLocation => 'Finding your location…';
  @override
  String get tapChooseCity => 'Tap to choose your city';
  @override
  String get loading => 'Loading prayer times…';
  @override
  String get notLoaded => "Couldn't load times. Tap to retry.";
  @override
  String get chooseYourCity => 'Choose your city';
  @override
  String get searchCity => 'Search city or regency';
  @override
  String get chooseCity => 'Choose city';
  @override
  String semantics(String location, String next, String countdown) =>
      'Prayer times, $location. $next, $countdown. Tap to change city.';
  @override
  String get listNotLoaded => "Couldn't load the list.";
  @override
  String get tryAgain => 'Try again';
  @override
  String get noMatches => 'No matches.';
  @override
  String get animationUnavailable => 'Animation unavailable';
  @override
  String get yourLocation => 'Your location';
  @override
  String get sourceTitle => 'Where the times come from';
  @override
  String get sourceKemenag => 'Official Kemenag RI times';
  @override
  String sourceKemenagBody(String city) =>
      'For $city, from the Kemenag list of cities (via myquran.com). The '
      'city follows your location and changes when you move more than 30 km.';
  @override
  String sourceManualBody(String city) =>
      'For $city, the city you picked. When you move more than 30 km away, '
      'the times follow your location again.';
  @override
  String get sourceCalculated => 'Calculated from your location';
  @override
  String sourceCalculatedBody(String place) =>
      "$place didn't match a city in the Kemenag list, so the times are "
      'calculated from your GPS coordinates with Kemenag\'s criteria (Fajr at '
      '20°, Isha at 18°). They can be about a minute off the official times.';
  @override
  String get changeCity => 'Change city';
  @override
  String get chooseKemenagCity => 'Pick a Kemenag city';
  @override
  String get followLocation => 'Follow my location';
  @override
  String get locationUnavailable =>
      'Location unavailable. Turn on location and allow Mizan to use it.';
}

/// Indonesian texts.
class PrayerTextsId extends PrayerTexts {
  /// Indonesian texts.
  const PrayerTextsId();

  @override
  String get imsak => 'Imsak';
  @override
  String get fajr => 'Subuh';
  @override
  String get sunrise => 'Terbit';
  @override
  String get dhuha => 'Dhuha';
  @override
  String get dhuhr => 'Dzuhur';
  @override
  String get asr => 'Ashar';
  @override
  String get maghrib => 'Maghrib';
  @override
  String get isha => 'Isya';
  @override
  String itsTime(String prayer, String city) => 'Waktunya $prayer · $city';
  @override
  String get timesLabel => 'JADWAL SALAT';
  @override
  String get nextLabel => 'SALAT BERIKUTNYA';
  @override
  String get now => 'sekarang';
  @override
  String inHours(int h, int m) => '${h}j ${m}m lagi';
  @override
  String inMinutes(int m) => '${m}m lagi';
  @override
  String inSeconds(int m, String s) => '${m}m ${s}d lagi';
  @override
  String get findingLocation => 'Mencari lokasi kamu…';
  @override
  String get tapChooseCity => 'Ketuk untuk memilih kota';
  @override
  String get loading => 'Memuat jadwal salat…';
  @override
  String get notLoaded => 'Jadwal tidak bisa dimuat. Ketuk untuk coba lagi.';
  @override
  String get chooseYourCity => 'Pilih kota kamu';
  @override
  String get searchCity => 'Cari kota atau kabupaten';
  @override
  String get chooseCity => 'Pilih kota';
  @override
  String semantics(String location, String next, String countdown) =>
      'Jadwal salat, $location. $next, $countdown. Ketuk untuk ganti kota.';
  @override
  String get listNotLoaded => 'Daftar tidak bisa dimuat.';
  @override
  String get tryAgain => 'Coba lagi';
  @override
  String get noMatches => 'Tidak ada yang cocok.';
  @override
  String get animationUnavailable => 'Animasi tidak tersedia';
  @override
  String get yourLocation => 'Lokasi kamu';
  @override
  String get sourceTitle => 'Sumber jadwal';
  @override
  String get sourceKemenag => 'Jadwal resmi Kemenag RI';
  @override
  String sourceKemenagBody(String city) =>
      'Untuk $city, dari daftar kota Kemenag (lewat myquran.com). Kota '
      'mengikuti lokasi kamu dan berganti saat kamu pindah lebih dari 30 km.';
  @override
  String sourceManualBody(String city) =>
      'Untuk $city, kota yang kamu pilih sendiri. Kalau kamu pindah lebih '
      'dari 30 km, jadwal kembali mengikuti lokasi kamu.';
  @override
  String get sourceCalculated => 'Dihitung dari lokasi kamu';
  @override
  String sourceCalculatedBody(String place) =>
      '$place belum cocok dengan daftar kota Kemenag, jadi jadwal dihitung '
      'dari koordinat GPS dengan kriteria Kemenag (Subuh 20°, Isya 18°). Bisa '
      'beda sekitar 1 menit dari jadwal resmi.';
  @override
  String get changeCity => 'Ganti kota';
  @override
  String get chooseKemenagCity => 'Pilih kota Kemenag';
  @override
  String get followLocation => 'Ikuti lokasi saya';
  @override
  String get locationUnavailable =>
      'Lokasi tidak tersedia. Nyalakan lokasi dan izinkan Mizan memakainya.';
}
