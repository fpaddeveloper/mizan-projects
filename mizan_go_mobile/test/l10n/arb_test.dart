import 'dart:convert';
import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// Every language file must have every English text, with the same
/// placeholders, and keep the glossary words (lib/l10n/glossary.txt).
void main() {
  Map<String, String> texts(File file) {
    final json = jsonDecode(file.readAsStringSync()) as Map<String, Object?>;
    return {
      for (final e in json.entries)
        if (!e.key.startsWith('@')) e.key: e.value! as String,
    };
  }

  final dir = Directory('lib/l10n');
  final english = texts(File('lib/l10n/app_en.arb'));
  final others = {
    for (final f in dir.listSync().whereType<File>())
      if (f.path.endsWith('.arb') && !f.path.endsWith('app_en.arb'))
        f.uri.pathSegments.last: texts(f),
  };
  final glossary = File('lib/l10n/glossary.txt')
      .readAsLinesSync()
      .map((l) => l.trim())
      .where((l) => l.isNotEmpty && !l.startsWith('#'))
      .toList();

  Set<String> placeholders(String text) =>
      RegExp(r'\{(\w+)[},]').allMatches(text).map((m) => m[1]!).toSet();
  // Whole word, exact case except the first letter: "dashboard" and
  // "Dashboard" match, the plain words "my profile" don't match "My Profile".
  bool uses(String text, String term) {
    final first = term[0];
    final head =
        '[${RegExp.escape(first.toLowerCase())}'
        '${RegExp.escape(first.toUpperCase())}]';
    final rest = RegExp.escape(term.substring(1));
    return RegExp('(?<![\\w])$head$rest(?![\\w])').hasMatch(text);
  }

  test('there is at least one other language', () {
    expect(others, isNotEmpty);
  });

  for (final MapEntry(key: file, value: lang) in others.entries) {
    group(file, () {
      test('has every English text and nothing else', () {
        expect(
          english.keys.toSet().difference(lang.keys.toSet()),
          isEmpty,
          reason: 'missing',
        );
        expect(
          lang.keys.toSet().difference(english.keys.toSet()),
          isEmpty,
          reason: 'not in app_en.arb',
        );
      });

      test('keeps the placeholders', () {
        for (final MapEntry(:key, :value) in english.entries) {
          final other = lang[key];
          if (other == null) continue;
          expect(placeholders(other), placeholders(value), reason: key);
        }
      });

      test('keeps the glossary words', () {
        final broken = <String>[];
        for (final MapEntry(:key, :value) in english.entries) {
          final other = lang[key];
          if (other == null) continue;
          for (final term in glossary) {
            if (uses(value, term) && !uses(other, term)) {
              broken.add('$key: "$term"');
            }
          }
        }
        expect(broken, isEmpty);
      });
    });
  }
}
