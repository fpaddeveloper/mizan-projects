/// Kemenag prayer times (myquran.com), the Rive prayer card, and the adzan.
///
/// Setup once in `main`, after `RiveNative.init()`:
///
/// ```dart
/// MizanPrayer.configure(adzanNotifier: myNotifications);
/// ```
///
/// Then show `PrayerCard(repository: PrayerRepository())`.
library;

export 'src/data/adzan_alarms.dart' show AdzanAlarms;
export 'src/data/adzan_notifier.dart' show AdzanNotifier;
export 'src/data/fetch.dart' show FetchException;
export 'src/data/myquran_api.dart' show MyQuranApi;
export 'src/data/prayer_calculator.dart' show calculatePrayerTimes;
export 'src/data/prayer_repository.dart' show PrayerRepository;
export 'src/domain/prayer_models.dart'
    show PrayerChoice, PrayerCity, PrayerPosition, PrayerSchedule, PrayerTime;
export 'src/l10n/prayer_texts.dart'
    show PrayerTexts, PrayerTextsEn, PrayerTextsId;
export 'src/mizan_prayer_config.dart' show MizanPrayer, PrayerStyle;
export 'src/presentation/prayer_card.dart' show PrayerCard;
