import 'package:mizan_prayer/mizan_prayer.dart';

import '../l10n/l10n.dart';
import '../push/local_notifications.dart';

/// Hands the prayer package the app's texts (so the admins' texts and the
/// language picker apply), the adzan notifications, and the bundled Inter.
void setUpPrayer() => MizanPrayer.configure(
  texts: () => const AppPrayerTexts(),
  adzanNotifier: LocalNotifications.instance,
  fallbackFont: 'assets/fonts/inter/Inter-Medium.ttf',
);

/// The prayer texts from the app's own `prayer*` strings.
class AppPrayerTexts extends PrayerTexts {
  const AppPrayerTexts();

  AppLocalizations get _t => l10nNow;

  @override
  String get imsak => _t.prayerImsak;
  @override
  String get fajr => _t.prayerFajr;
  @override
  String get sunrise => _t.prayerSunrise;
  @override
  String get dhuha => _t.prayerDhuha;
  @override
  String get dhuhr => _t.prayerDhuhr;
  @override
  String get asr => _t.prayerAsr;
  @override
  String get maghrib => _t.prayerMaghrib;
  @override
  String get isha => _t.prayerIsha;
  @override
  String itsTime(String prayer, String city) => _t.prayerItsTime(prayer, city);
  @override
  String get timesLabel => _t.prayerTimesLabel;
  @override
  String get nextLabel => _t.prayerNextLabel;
  @override
  String get now => _t.prayerNow;
  @override
  String inHours(int h, int m) => _t.prayerInHours(h, m);
  @override
  String inMinutes(int m) => _t.prayerInMinutes(m);
  @override
  String inSeconds(int m, String s) => _t.prayerInSeconds(m, s);
  @override
  String get findingLocation => _t.prayerFindingLocation;
  @override
  String get tapChooseCity => _t.prayerTapChooseCity;
  @override
  String get loading => _t.prayerLoading;
  @override
  String get notLoaded => _t.prayerNotLoaded;
  @override
  String get chooseYourCity => _t.prayerChooseYourCity;
  @override
  String get searchCity => _t.prayerSearchCity;
  @override
  String get chooseCity => _t.prayerChooseCity;
  @override
  String semantics(String location, String next, String countdown) =>
      _t.prayerSemantics(location, next, countdown);
  @override
  String get listNotLoaded => _t.listNotLoaded;
  @override
  String get tryAgain => _t.commonTryAgain;
  @override
  String get noMatches => _t.listNoMatches;
  @override
  String get animationUnavailable => _t.animationUnavailable;
  @override
  String get yourLocation => _t.prayerYourLocation;
  @override
  String get sourceTitle => _t.prayerSourceTitle;
  @override
  String get sourceKemenag => _t.prayerSourceKemenag;
  @override
  String sourceKemenagBody(String city) => _t.prayerSourceKemenagBody(city);
  @override
  String sourceManualBody(String city) => _t.prayerSourceManualBody(city);
  @override
  String get sourceCalculated => _t.prayerSourceCalculated;
  @override
  String sourceCalculatedBody(String place) =>
      _t.prayerSourceCalculatedBody(place);
  @override
  String get changeCity => _t.prayerChangeCity;
  @override
  String get chooseKemenagCity => _t.prayerChooseKemenagCity;
  @override
  String get followLocation => _t.prayerFollowLocation;
  @override
  String get locationUnavailable => _t.prayerLocationUnavailable;
}
