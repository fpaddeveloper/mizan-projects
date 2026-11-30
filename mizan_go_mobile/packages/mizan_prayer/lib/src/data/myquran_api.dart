import 'fetch.dart';
import '../domain/prayer_models.dart';

/// Client for https://api.myquran.com/v3 (Kemenag prayer times).
class MyQuranApi {
  MyQuranApi({this.baseUrl = 'https://api.myquran.com/v3'});

  final String baseUrl;
  List<PrayerCity>? _allCities;

  /// Cities whose name contains [keyword], e.g. "bandung".
  Future<List<PrayerCity>> searchCities(String keyword) async {
    final data = await _get(
      '/sholat/kabkota/cari/${Uri.encodeComponent(keyword)}',
    );
    return _cities(data);
  }

  /// All 500+ regencies and cities. Cached after the first call.
  Future<List<PrayerCity>> allCities() async =>
      _allCities ??= _cities(await _get('/sholat/kabkota/semua'));

  /// Prayer times of [city] on the calendar day of [date].
  Future<PrayerSchedule> schedule(PrayerCity city, DateTime date) async {
    final key = _isoDate(date);
    final data = await _get('/sholat/jadwal/${city.id}/$key');
    final jadwal = ((data! as Map)['jadwal']! as Map)[key]! as Map;
    final day = DateTime(date.year, date.month, date.day);
    return PrayerSchedule(
      city: city,
      day: day,
      times: {
        for (final time in PrayerTime.values)
          time: _at(day, jadwal[time.apiKey]! as String),
      },
    );
  }

  Future<Object?> _get(String path) async {
    final uri = Uri.parse('$baseUrl$path');
    final json = await fetchJson(uri);
    if (json is! Map || json['status'] != true) {
      throw FetchException(uri, '${json is Map ? json['message'] : json}');
    }
    return json['data'];
  }

  static List<PrayerCity> _cities(Object? data) => [
    for (final item in (data as List? ?? const []))
      PrayerCity.fromJson((item as Map).cast<String, Object?>()),
  ];

  static DateTime _at(DateTime day, String hhmm) {
    final parts = hhmm.split(':');
    return DateTime(
      day.year,
      day.month,
      day.day,
      int.parse(parts[0]),
      int.parse(parts[1]),
    );
  }

  static String _isoDate(DateTime date) =>
      '${date.year.toString().padLeft(4, '0')}-'
      '${date.month.toString().padLeft(2, '0')}-'
      '${date.day.toString().padLeft(2, '0')}';
}
