import 'package:intl/intl.dart';

/// Fills an ICU message as the .arb files write them: `{name}`, and
/// `{count, plural, =1{…} other{… {count} …}}` or `{x, select, a{…} other{…}}`
/// with `#` for the number inside a plural. Throws [FormatException] when the
/// message is broken or names an argument that isn't given.
String formatMessage(String message, Map<String, Object> args, String locale) =>
    _Message(message, args, locale).format(message, null);

class _Message {
  _Message(this.source, this.args, this.locale);

  final String source;
  final Map<String, Object> args;
  final String locale;

  String format(String text, num? number) {
    final out = StringBuffer();
    var i = 0;
    while (i < text.length) {
      final c = text[i];
      if (c == '{') {
        final end = _closing(text, i);
        out.write(_argument(text.substring(i + 1, end)));
        i = end + 1;
      } else if (c == '}') {
        throw FormatException('Unexpected }', source);
      } else if (c == '#' && number != null) {
        out.write(number);
        i++;
      } else {
        out.write(c);
        i++;
      }
    }
    return out.toString();
  }

  String _argument(String inside) {
    final comma = inside.indexOf(',');
    final name = (comma < 0 ? inside : inside.substring(0, comma)).trim();
    final value = args[name];
    if (value == null) throw FormatException('No argument $name', source);
    if (comma < 0) return '$value';

    final rest = inside.substring(comma + 1);
    final second = rest.indexOf(',');
    if (second < 0) throw FormatException('No options for $name', source);
    final kind = rest.substring(0, second).trim();
    final options = _options(rest.substring(second + 1));

    switch (kind) {
      case 'plural':
        if (value is! num) throw FormatException('$name is no number', source);
        final exact = options['=${value is int ? value : value.toInt()}'];
        final category = Intl.pluralLogic<String>(
          value,
          locale: locale,
          zero: 'zero',
          one: 'one',
          two: 'two',
          few: 'few',
          many: 'many',
          other: 'other',
        );
        final body = exact ?? options[category] ?? options['other'];
        if (body == null) throw FormatException('No other for $name', source);
        return format(body, value);
      case 'select':
        final body = options['$value'] ?? options['other'];
        if (body == null) throw FormatException('No other for $name', source);
        return format(body, null);
      default:
        throw FormatException('Unknown $kind', source);
    }
  }

  /// `=1{…} other{…}` → {'=1': '…', 'other': '…'}.
  Map<String, String> _options(String text) {
    final options = <String, String>{};
    var i = 0;
    while (i < text.length) {
      if (text[i].trim().isEmpty) {
        i++;
        continue;
      }
      final open = text.indexOf('{', i);
      if (open < 0) throw FormatException('Option without {', source);
      final end = _closing(text, open);
      options[text.substring(i, open).trim()] = text.substring(open + 1, end);
      i = end + 1;
    }
    return options;
  }

  int _closing(String text, int open) {
    var depth = 0;
    for (var i = open; i < text.length; i++) {
      if (text[i] == '{') depth++;
      if (text[i] == '}' && --depth == 0) return i;
    }
    throw FormatException('A { has no }', source);
  }
}
