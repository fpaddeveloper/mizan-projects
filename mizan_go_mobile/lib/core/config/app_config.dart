/// Build-time settings. Override with
/// `flutter run --dart-define=MIZAN_API=http://192.168.1.10:8080`.
abstract final class AppConfig {
  /// Base URL of mizan_go_server (Laravel). The iOS simulator reaches the
  /// Mac's Docker on localhost.
  static const apiBaseUrl = String.fromEnvironment(
    'MIZAN_API',
    defaultValue: 'http://localhost:8080',
  );

  /// The app's own URL scheme, where the browser sign-in comes back to. Must
  /// match `MOBILE_REDIRECT_SCHEME` of the server (Keycloak's mizan-mobile
  /// client) and the Android manifest.
  static const authRedirectScheme = String.fromEnvironment(
    'MIZAN_AUTH_SCHEME',
    defaultValue: 'id.mizango.app',
  );
}
