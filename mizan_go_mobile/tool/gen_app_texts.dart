// Writes lib/core/l10n/app_texts_overlay.g.dart from the AppLocalizations
// that `flutter gen-l10n` made: one override per text, taking the text set in
// the admin when there is one and the app's own otherwise.
//
// Run after changing the .arb files: dart run tool/gen_app_texts.dart
// (test/l10n/app_texts_test.dart fails while it is out of date).
import 'dart:io';

const source = 'lib/l10n/generated/app_localizations.dart';
const target = 'lib/core/l10n/app_texts_overlay.g.dart';

void main() {
  File(target).writeAsStringSync(generate(File(source).readAsStringSync()));
  Process.runSync('dart', ['format', target]);
  stdout.writeln('Wrote $target');
}

String generate(String localizations) {
  final getter = RegExp(r'^  String get (\w+);$', multiLine: true);
  final method = RegExp(r'^  String (\w+)\(([^)]*)\);$', multiLine: true);
  final members = <(int, String)>[
    for (final m in getter.allMatches(localizations))
      (
        m.start,
        '  @override\n'
            '  String get ${m[1]} => _texts[\'${m[1]}\'] ?? _base.${m[1]};\n',
      ),
    for (final m in method.allMatches(localizations))
      (m.start, _method(m[1]!, m[2]!)),
  ]..sort((a, b) => a.$1.compareTo(b.$1));

  return '''
// Made by tool/gen_app_texts.dart from AppLocalizations. Do not edit.
// ignore_for_file: type=lint

import '../../l10n/generated/app_localizations.dart';
import 'message_format.dart';

/// The app's texts with the ones set in the admin over them.
class AppTextsOverlay extends AppLocalizations {
  AppTextsOverlay(this._base, this._texts, super.locale);

  final AppLocalizations _base;
  final Map<String, String> _texts;

  /// The admin's text of [key] filled with [args]; null without one, or when
  /// it can't be read, so the app's own is used.
  String? _fill(String key, Map<String, Object> args) {
    final text = _texts[key];
    if (text == null) return null;
    try {
      return formatMessage(text, args, localeName);
    } on FormatException {
      return null;
    }
  }

${members.map((m) => m.$2).join('\n')}}
''';
}

String _method(String name, String params) {
  final names = [
    for (final p in params.split(','))
      if (p.trim().isNotEmpty) p.trim().split(RegExp(r'\s+')).last,
  ];
  final args = names.map((n) => "'$n': $n").join(', ');
  return '  @override\n'
      '  String $name($params) =>\n'
      "      _fill('$name', {$args}) ?? _base.$name(${names.join(', ')});\n";
}
