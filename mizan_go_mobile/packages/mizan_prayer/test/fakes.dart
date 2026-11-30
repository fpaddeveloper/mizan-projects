import 'package:mizan_prayer/mizan_prayer.dart';

const jakarta = PrayerCity(id: '1301', name: 'KOTA JAKARTA');

/// Jakarta's times on [date], without the network.
PrayerSchedule jakartaSchedule(DateTime date) {
  final day = DateTime(date.year, date.month, date.day);
  DateTime at(int h, int m) => day.add(Duration(hours: h, minutes: m));
  return PrayerSchedule(
    city: jakarta,
    day: day,
    times: {
      PrayerTime.imsak: at(4, 1),
      PrayerTime.fajr: at(4, 11),
      PrayerTime.sunrise: at(5, 30),
      PrayerTime.dhuha: at(5, 58),
      PrayerTime.dhuhr: at(11, 44),
      PrayerTime.asr: at(15, 8),
      PrayerTime.maghrib: at(17, 57),
      PrayerTime.isha: at(19, 10),
    },
  );
}

class FakeMyQuran extends MyQuranApi {
  /// The Kemenag list; only Jakarta unless given.
  FakeMyQuran({this.cities = const [jakarta]});

  final List<PrayerCity> cities;

  /// Number of city searches so far.
  var searches = 0;

  @override
  Future<List<PrayerCity>> searchCities(String keyword) async {
    searches++;
    return [
      for (final city in cities)
        if (city.name.toLowerCase().contains(keyword.toLowerCase())) city,
    ];
  }

  @override
  Future<List<PrayerCity>> allCities() async => cities;

  @override
  Future<PrayerSchedule> schedule(PrayerCity city, DateTime date) async =>
      jakartaSchedule(date);
}

class FakeNotifier implements AdzanNotifier {
  final booked = <int, ({DateTime at, String title, String body})>{};

  @override
  Future<bool> init() async => true;

  @override
  Future<bool> requestPermissions() async => true;

  @override
  Future<bool> canRingExactly() async => true;

  @override
  Future<void> scheduleAdzan({
    required int id,
    required DateTime at,
    required String title,
    required String body,
    required bool exact,
  }) async => booked[id] = (at: at, title: title, body: body);

  @override
  Future<void> cancelWhere(bool Function(int id) test) async =>
      booked.removeWhere((id, _) => test(id));
}
