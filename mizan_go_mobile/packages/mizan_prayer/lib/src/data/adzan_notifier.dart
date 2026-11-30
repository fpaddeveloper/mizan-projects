import '../mizan_prayer_config.dart' show MizanPrayer;

/// What the adzan needs from the app's local notifications.
///
/// The app owns the notification channel and the adzan sound files (they
/// live in its Android `res/raw` and iOS bundle), so it implements this and
/// hands it to [MizanPrayer.configure].
abstract interface class AdzanNotifier {
  /// Sets up the plugin; `false` when notifications can't work here.
  Future<bool> init();

  /// Asks for permission to notify and, on Android, to ring on the minute.
  Future<bool> requestPermissions();

  /// Whether the phone lets the app ring at the exact minute.
  Future<bool> canRingExactly();

  /// Plays the adzan with a notification at [at].
  Future<void> scheduleAdzan({
    required int id,
    required DateTime at,
    required String title,
    required String body,
    required bool exact,
  });

  /// Cancels every scheduled notification whose id passes [test].
  Future<void> cancelWhere(bool Function(int id) test);
}
