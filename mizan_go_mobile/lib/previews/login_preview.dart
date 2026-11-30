import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../core/auth/auth_session.dart';
import '../features/auth/login_page.dart';
import '../features/auth/login_screen/hijri_calendar.dart';
import '../features/auth/login_screen/login_look.dart';
import '../features/auth/login_screen/login_screen_repository.dart';
import 'preview_kit.dart';

@Preview(name: 'Login', group: 'Auth', size: phoneSize, wrapper: phoneFrame)
Widget loginPreview() => Fresh(
  () => LoginPage(
    session: AuthSession(apiBaseUrl: '', biometrics: NoBiometrics()),
    screen: _OfflineScreen(),
    calendar: _OfflineCalendar('29 Jumadil Awal 1448'),
  ),
);

class _OfflineScreen implements LoginScreenRepository {
  @override
  String get apiBaseUrl => '';

  @override
  Future<LoginScreenConfig> cached() async => LoginScreenConfig.empty;

  @override
  Future<LoginScreenConfig?> fetch() async => null;
}

class _OfflineCalendar implements HijriCalendar {
  _OfflineCalendar(this.date);

  final String? date;

  @override
  String get baseUrl => '';

  @override
  Future<String?> cached(DateTime day, int offset) async => date;

  @override
  Future<String?> fetch(DateTime day, int offset) async => null;
}
