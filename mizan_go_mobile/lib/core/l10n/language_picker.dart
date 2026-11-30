import 'package:flutter/widgets.dart';

import '../widgets/option_picker.dart';
import 'l10n.dart';

/// [locale]'s own name, or "Same as phone" for null (no language picked).
String languageLabel(BuildContext context, Locale? locale) => locale == null
    ? context.l10n.languageFollowDevice
    : AppLocale.instance.stringsFor(locale).languageName;

/// Lets the user pick one of the app's languages, or follow the phone.
/// Each language is listed in its own name, so it can be found whatever
/// language the app is in.
Future<void> askLanguage(BuildContext context) async {
  const device = '';
  final picked = await showOptionSheet<String>(
    context: context,
    title: context.l10n.languageTitle,
    options: [device, for (final l in AppLocale.supported) l.languageCode],
    selected: AppLocale.instance.chosen?.languageCode ?? device,
    labelOf: (code) =>
        languageLabel(context, code.isEmpty ? null : Locale(code)),
  );
  if (picked == null) return;
  await AppLocale.instance.choose(picked.isEmpty ? null : Locale(picked));
}
