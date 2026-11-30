import 'package:flutter/painting.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/utils/hijri.dart';
import '../../campaign/domain/campaign_models.dart' show parseHexColor;

/// The illustrations the login hero can draw. The first four follow the
/// time of day; the others are event themes an admin turns on for a date
/// range. [plain] draws only the color: it comes with an admin's template,
/// whose uploaded illustration covers it (days the app has no drawing for).
enum LoginArt {
  morning,
  noon,
  dusk,
  night,
  ramadan,
  nyepi,
  imlek,
  plain;

  static LoginArt? byName(Object? name) {
    for (final art in values) {
      if (art.name == name) return art;
    }
    return null;
  }

  bool get isTimeOfDay => index <= night.index;

  /// Morning 04–11, noon 11–15, dusk 15–18, night 18–04.
  static LoginArt forHour(int hour) => switch (hour) {
    >= 4 && < 11 => morning,
    >= 11 && < 15 => noon,
    >= 15 && < 18 => dusk,
    _ => night,
  };
}

/// Everything the login screen shows above the form, already decided for
/// one moment: colors, illustration, greeting and the date row.
class LoginLook {
  const LoginLook({
    required this.art,
    required this.background,
    required this.ink,
    required this.accent,
    required this.headline,
    required this.message,
    required this.dateLabel,
    required this.dateValue,
    required this.banners,
    this.heroImage,
  });

  final LoginArt art;
  final Color background;

  /// The admin's own illustration (a URL), drawn instead of [art].
  final String? heroImage;

  /// Text and logo color on [background].
  final Color ink;

  /// Arrow on the Log in button and other small highlights.
  final Color accent;
  final String headline;
  final String message;

  /// Right column of the date row; the left one is always today.
  final String dateLabel;
  final String dateValue;
  final List<LoginBanner> banners;

  bool get isDark => background.computeLuminance() < 0.3;
}

/// A theme entry from the admin. An entry with dates is an event; one
/// without dates only changes the text or colors of that time of day.
class LoginTheme {
  const LoginTheme({
    required this.art,
    this.startsAt,
    this.endsAt,
    this.headline,
    this.message,
    this.dateLabel,
    this.dateValue,
    this.background,
    this.accent,
    this.heroImage,
  });

  static LoginTheme? fromJson(
    Map<String, Object?> json, {
    required String baseUrl,
  }) {
    final art = LoginArt.byName(json['preset']);
    if (art == null) return null;
    return LoginTheme(
      art: art,
      startsAt: _date(json['starts_at']),
      endsAt: _date(json['ends_at']),
      headline: _text(json['headline']),
      message: _text(json['message']),
      dateLabel: _text(json['date_label']),
      dateValue: _text(json['date_value']),
      background: parseHexColor(json['background']),
      accent: parseHexColor(json['accent']),
      heroImage: _url(json['hero_image_url'], baseUrl),
    );
  }

  final LoginArt art;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final String? headline;
  final String? message;
  final String? dateLabel;
  final String? dateValue;
  final Color? background;
  final Color? accent;
  final String? heroImage;

  bool get isEvent => startsAt != null && endsAt != null;

  bool isLiveAt(DateTime now) =>
      isEvent && !now.isBefore(startsAt!) && now.isBefore(endsAt!);
}

/// A 1080 × 450 banner above the form. [image] is an asset path for the
/// built-in ones and a URL for the admin's.
class LoginBanner {
  const LoginBanner({
    required this.image,
    required this.altText,
    this.startsAt,
    this.endsAt,
    this.priority = 0,
  });

  static LoginBanner? fromJson(
    Map<String, Object?> json, {
    required String baseUrl,
  }) {
    final url = _url(json['image_url'], baseUrl);
    if (url == null) return null;
    return LoginBanner(
      image: url,
      altText: _text(json['alt_text']) ?? '',
      startsAt: _date(json['starts_at']),
      endsAt: _date(json['ends_at']),
      priority: (json['priority'] as num?)?.toInt() ?? 0,
    );
  }

  final String image;
  final String altText;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final int priority;

  bool get isAsset => image.startsWith('assets/');

  bool isLiveAt(DateTime now) =>
      (startsAt == null || !now.isBefore(startsAt!)) &&
      (endsAt == null || now.isBefore(endsAt!));
}

/// What `GET /api/login/screen` returns: the admin's themes and banners.
/// Empty when the server has none, so the built-in looks are used.
class LoginScreenConfig {
  const LoginScreenConfig({
    this.themes = const [],
    this.banners = const [],
    this.hijriOffset = 0,
  });

  factory LoginScreenConfig.fromJson(
    Map<String, Object?> json, {
    required String baseUrl,
  }) {
    final data = (json['data'] as Map?)?.cast<String, Object?>() ?? json;
    return LoginScreenConfig(
      themes: [
        for (final item in data['themes'] as List? ?? const [])
          if (item is Map)
            ?LoginTheme.fromJson(
              item.cast<String, Object?>(),
              baseUrl: baseUrl,
            ),
      ],
      banners: [
        for (final item in data['banners'] as List? ?? const [])
          if (item is Map)
            ?LoginBanner.fromJson(
              item.cast<String, Object?>(),
              baseUrl: baseUrl,
            ),
      ],
      hijriOffset: (data['hijri_offset'] as num?)?.toInt() ?? 0,
    );
  }

  static const empty = LoginScreenConfig();

  final List<LoginTheme> themes;
  final List<LoginBanner> banners;

  /// Days to add to the calculated Hijri date to match the official one.
  final int hijriOffset;

  /// The look for [now]: a live event if there is one, otherwise the time
  /// of day, with the admin's text and colors where set.
  /// [hijri] is today's date from the calendar API (see
  /// `HijriCalendar`); without it the app works it out itself.
  /// [strings] defaults to [AppLocale]'s language.
  LoginLook lookAt(
    DateTime now, {
    LoginArt? forceArt,
    String? hijri,
    AppLocalizations? strings,
  }) {
    final t = strings ?? AppLocale.instance.strings;
    final events = themes.where((t) => t.isLiveAt(now)).toList()
      ..sort((a, b) => b.startsAt!.compareTo(a.startsAt!));
    final art =
        forceArt ?? events.firstOrNull?.art ?? LoginArt.forHour(now.hour);
    final theme =
        events.where((t) => t.art == art).firstOrNull ??
        themes.where((t) => !t.isEvent && t.art == art).firstOrNull;
    final preset = _Preset.of(art, now, hijriOffset, hijri, t);

    final live = banners.where((b) => b.isLiveAt(now)).toList()
      ..sort((a, b) => b.priority.compareTo(a.priority));

    final background = theme?.background ?? preset.background;
    return LoginLook(
      art: art,
      background: background,
      heroImage: theme?.heroImage,
      ink: theme?.background == null ? preset.ink : _inkOn(background),
      accent: theme?.accent ?? preset.accent,
      headline: theme?.headline ?? preset.headline,
      message: theme?.message ?? preset.message,
      dateLabel: theme?.dateLabel ?? preset.dateLabel,
      dateValue: theme?.dateValue ?? preset.dateValue,
      banners: live.isNotEmpty ? live : _defaultBanners(art, t),
    );
  }

  static List<LoginBanner> _defaultBanners(LoginArt art, AppLocalizations t) =>
      [
        if (art == LoginArt.ramadan)
          LoginBanner(
            image: 'assets/images/login/banner_ramadan.png',
            altText: t.loginBannerRamadan,
          ),
        LoginBanner(
          image: 'assets/images/login/banner_race.png',
          altText: t.loginBannerRace,
        ),
        LoginBanner(
          image: 'assets/images/login/banner_dashboard.png',
          altText: t.loginBannerDashboard,
        ),
        LoginBanner(
          image: 'assets/images/login/banner_chat.png',
          altText: t.loginBannerChat,
        ),
      ];
}

/// Built-in colors and text of each illustration, from
/// `design/login/v3`.
class _Preset {
  const _Preset({
    required this.background,
    required this.ink,
    required this.accent,
    required this.headline,
    required this.message,
    required this.dateLabel,
    required this.dateValue,
  });

  factory _Preset.of(
    LoginArt art,
    DateTime now,
    int hijriOffset,
    String? fromApi,
    AppLocalizations t,
  ) {
    const navy = Color(0xFF0B1F44);
    const white = Color(0xFFFFFFFF);
    final hijri =
        fromApi ?? HijriDate.from(now, offsetDays: hijriOffset).toString();
    _Preset day(Color bg, Color accent, String headline, String message) =>
        _Preset(
          background: bg,
          ink: _inkOn(bg),
          accent: accent,
          headline: headline,
          message: message,
          dateLabel: t.loginHijri,
          dateValue: hijri,
        );
    return switch (art) {
      LoginArt.morning => day(
        const Color(0xFFF6C65B),
        const Color(0xFFE9B44C),
        t.loginMorning,
        now.weekday == DateTime.monday
            ? t.loginMorningMonday
            : t.loginMorningMessage,
      ),
      LoginArt.noon => day(
        const Color(0xFF14B8BF),
        const Color(0xFF6BD6DA),
        t.loginAfternoon,
        t.loginNoonMessage,
      ),
      LoginArt.dusk => day(
        const Color(0xFFF08A5D),
        const Color(0xFFF6AA86),
        t.loginDusk,
        t.loginDuskMessage,
      ),
      LoginArt.night => day(
        navy,
        const Color(0xFF7FE3E2),
        t.loginNight,
        t.loginNightMessage,
      ),
      LoginArt.ramadan => day(
        const Color(0xFF0E3B43),
        const Color(0xFFE9B44C),
        t.loginRamadan,
        t.loginRamadanMessage,
      ),
      LoginArt.nyepi => _Preset(
        background: const Color(0xFF23264F),
        ink: white,
        accent: const Color(0xFFF6C65B),
        headline: t.loginNyepi,
        message: t.loginNyepiMessage(now.year - 78),
        dateLabel: 'SAKA',
        dateValue: '${now.year - 78}',
      ),
      LoginArt.plain => day(
        navy,
        const Color(0xFFE9B44C),
        t.loginHello,
        t.loginPlainMessage,
      ),
      LoginArt.imlek => _Preset(
        background: const Color(0xFFB8282B),
        ink: white,
        accent: const Color(0xFFE9B44C),
        headline: t.loginImlek,
        message: t.loginImlekMessage,
        dateLabel: t.loginImlekLabel,
        dateValue: '${now.year + 551} · ${_chineseYear(t, now.year)}',
      ),
    };
  }

  final Color background;
  final Color ink;
  final Color accent;
  final String headline;
  final String message;
  final String dateLabel;
  final String dateValue;

  /// Animal and element of the Chinese year that starts in [year].
  static String _chineseYear(AppLocalizations t, int year) {
    final animals = [
      t.zodiacRat,
      t.zodiacOx,
      t.zodiacTiger,
      t.zodiacRabbit,
      t.zodiacDragon,
      t.zodiacSnake,
      t.zodiacHorse,
      t.zodiacGoat,
      t.zodiacMonkey,
      t.zodiacRooster,
      t.zodiacDog,
      t.zodiacPig,
    ];
    final elements = [
      t.elementWood,
      t.elementFire,
      t.elementEarth,
      t.elementMetal,
      t.elementWater,
    ];
    final cycle = year - 4;
    return t.loginChineseYear(animals[cycle % 12], elements[(cycle % 10) ~/ 2]);
  }
}

/// Navy on light backgrounds, white on dark ones.
Color _inkOn(Color background) => background.computeLuminance() < 0.3
    ? const Color(0xFFFFFFFF)
    : const Color(0xFF0B1F44);

/// Paths starting with `/` are on [baseUrl]; only http(s) otherwise.
String? _url(Object? value, String baseUrl) {
  final s = _text(value);
  if (s == null) return null;
  if (s.startsWith('/')) return '$baseUrl$s';
  final uri = Uri.tryParse(s);
  return uri != null && (uri.scheme == 'https' || uri.scheme == 'http')
      ? s
      : null;
}

String? _text(Object? value) {
  final s = (value as String?)?.trim();
  return s == null || s.isEmpty ? null : s;
}

DateTime? _date(Object? value) =>
    value is String ? DateTime.tryParse(value)?.toLocal() : null;
