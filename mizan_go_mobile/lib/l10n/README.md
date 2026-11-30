# App texts

Every text the app shows lives in the `app_<language>.arb` files here.
`app_en.arb` is the template: a text is added there first, then in every
other file. Flutter generates `generated/` from them on `flutter pub get`,
`flutter run` and `flutter build`, or by hand with `flutter gen-l10n`.

In code: `context.l10n.someText` in widgets, `l10nNow.someText` where there
is no `BuildContext` (models, services, notifications).

## Adding a language

1. Copy `app_en.arb` to `app_<code>.arb` (e.g. `app_ms.arb`), set
   `"@@locale"`, translate every value and drop the `@` description entries.
2. Add the code to `CFBundleLocalizations` in `ios/Runner/Info.plist`.
3. Run `flutter test test/l10n`: it fails on a missing text, a lost
   placeholder, or a translated glossary word.

The language then shows up in the language picker (login and My Profile)
under its own `languageName`.

## Words that stay as they are

`glossary.txt` lists feature names, menu names and banking terms that are
never translated (Dashboard, Race, RM Workstation, CASA, …).
Add new ones there.

## Texts changed in the admin

The admin's App Texts page can change any text and add languages without a
new app version. The app still compiles these `.arb` files and ships them;
at start and when it comes back to the front it asks `/api/app/texts` for the
texts set in the admin, keeps them on the phone, and shows them in place of
its own (`lib/core/l10n/app_texts.dart`). A language added there can be
picked in the app once Flutter's own widgets speak it, and shows in English
where nothing is set.

`lib/core/l10n/app_texts_overlay.g.dart` puts the admin's texts over every
text. After changing the `.arb` files, run

    dart run tool/gen_app_texts.dart

(`flutter test test/l10n` fails until you do), and upload the new `.arb` files
as the app's own texts in the admin, or on the server:

    php artisan mizan:import-app-texts app_en.arb app_id.arb
