import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../domain/prayer_models.dart';
import 'adzan_alarms.dart';
import 'city_matcher.dart';
import 'device_place.dart';
import 'myquran_api.dart';
import 'prayer_calculator.dart';

/// Picks the city for the prayer times and loads its schedule.
///
/// The city follows the phone: each time the app opens or comes back to the
/// front, [followLocation] checks where the phone is, and once it is more
/// than [moveKm] from where the city was chosen, looks the place up again.
/// A place in the Kemenag list gets Kemenag's times (myquran.com); any
/// other place gets times calculated from its coordinates
/// ([calculatePrayerTimes]). A city picked by hand stays until the phone
/// moves that far from where it was picked.
///
/// [position] and [placeNames] default to GPS and the phone's geocoder.
class PrayerRepository {
  PrayerRepository({
    MyQuranApi? api,
    AdzanAlarms? adzan,
    Future<PrayerPosition?> Function({required bool ask})? position,
    Future<List<String>> Function(PrayerPosition)? placeNames,
    this.moveKm = 30,
  }) : api = api ?? MyQuranApi(),
       adzan = adzan ?? AdzanAlarms(),
       _position = position ?? currentPosition,
       _placeNames = placeNames ?? placeNamesAt;

  /// Prayer times and the city list.
  final MyQuranApi api;

  /// The adzan alarms booked from the loaded schedule.
  final AdzanAlarms adzan;

  /// How far the phone moves before the city is looked up again.
  final double moveKm;

  final Future<PrayerPosition?> Function({required bool ask}) _position;
  final Future<List<String>> Function(PrayerPosition) _placeNames;

  /// Where the phone was last seen, for a city picked by hand.
  PrayerPosition? _lastPosition;

  static const _choiceKey = 'prayer.choice';

  /// Before 0.2.0: the city alone.
  static const _oldCityKey = 'prayer.city';

  /// The city chosen last time, by hand or from the location.
  Future<PrayerChoice?> savedChoice() async {
    final prefs = await SharedPreferences.getInstance();
    try {
      final raw = prefs.getString(_choiceKey);
      if (raw != null) {
        return PrayerChoice.fromJson((jsonDecode(raw) as Map).cast());
      }
      final old = prefs.getString(_oldCityKey);
      if (old != null) {
        // Not known where it was chosen, so it's looked up again.
        return PrayerChoice(
          city: PrayerCity.fromJson((jsonDecode(old) as Map).cast()),
          manual: false,
        );
      }
    } catch (error) {
      debugPrint('Saved prayer city unreadable: $error');
    }
    return null;
  }

  Future<PrayerChoice> _save(PrayerChoice choice) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_choiceKey, jsonEncode(choice.toJson()));
    await prefs.remove(_oldCityKey);
    return choice;
  }

  /// The city for where the phone is now.
  ///
  /// Keeps the saved city while the phone is within [moveKm] of where it
  /// was chosen, or when the location isn't available. Otherwise (or always
  /// with [force]) looks the place up and saves what it finds. `null` only
  /// when nothing is saved and the location isn't available: the user has
  /// to pick a city.
  ///
  /// Asks for location permission only with [ask].
  Future<PrayerChoice?> followLocation({
    required bool ask,
    bool force = false,
  }) async {
    final saved = await savedChoice();
    final here = await _position(ask: ask);
    if (here == null) return saved;
    _lastPosition = here;
    if (saved != null && !force) {
      final from = saved.at;
      // Picked by hand with no location then: it was picked for here.
      if (from == null && saved.manual) {
        return _save(PrayerChoice(city: saved.city, manual: true, at: here));
      }
      if (from != null && from.kmTo(here) < moveKm) return saved;
    }
    return _save(await _locate(here));
  }

  /// The Kemenag city at [here], else a calculated spot. Saved without a
  /// position when the lookup couldn't finish, so it's tried again later.
  Future<PrayerChoice> _locate(PrayerPosition here) async {
    final names = await _placeNames(here);
    var finished = names.isNotEmpty;
    for (final place in names) {
      for (final keyword in cityKeywords(place)) {
        try {
          final match = bestCityMatch(place, await api.searchCities(keyword));
          if (match != null) {
            return PrayerChoice(city: match, manual: false, at: here);
          }
        } catch (error) {
          finished = false;
          debugPrint('City search "$keyword" failed: $error');
        }
      }
    }
    return PrayerChoice(
      city: PrayerCity.calculated(here, name: names.firstOrNull ?? ''),
      manual: false,
      at: finished ? here : null,
    );
  }

  /// Saves [city], picked by hand from the Kemenag list.
  Future<PrayerChoice> choose(PrayerCity city) =>
      _save(PrayerChoice(city: city, manual: true, at: _lastPosition));

  /// [city]'s prayer times on the calendar day of [date].
  Future<PrayerSchedule> schedule(PrayerCity city, DateTime date) async =>
      city.isCalculated
      ? calculatePrayerTimes(city, date)
      : api.schedule(city, date);

  /// Today's schedule for [city].
  Future<PrayerSchedule> today(PrayerCity city, DateTime now) =>
      schedule(city, now);

  /// Books the adzan for [today] and the days after it. Days that fail to
  /// load are left out; the next load tries again.
  Future<void> bookAdzan(PrayerSchedule today) async {
    final days = [today];
    for (var i = 1; i < adzan.daysAhead; i++) {
      try {
        days.add(
          await schedule(today.city, today.day.add(Duration(days: i))),
        );
      } catch (error) {
        debugPrint('Prayer times for day +$i failed: $error');
        break;
      }
    }
    try {
      await adzan.book(days, DateTime.now());
    } catch (error) {
      debugPrint('Adzan not booked: $error');
    }
  }

  /// Turns the adzan on or off; turning it on books it right away for the
  /// saved city.
  Future<void> setAdzanEnabled(bool on) async {
    await adzan.setEnabled(on);
    if (on) await _bookSavedCity();
  }

  /// Follows whether the user's religion has the adzan, booking or
  /// cancelling it when that changes.
  Future<void> setAdzanAllowed(bool allowed) async {
    if (await adzan.setAllowed(allowed) && allowed) await _bookSavedCity();
  }

  Future<void> _bookSavedCity() async {
    final city = (await savedChoice())?.city;
    if (city == null) return;
    await bookAdzan(await today(city, DateTime.now()));
  }
}
