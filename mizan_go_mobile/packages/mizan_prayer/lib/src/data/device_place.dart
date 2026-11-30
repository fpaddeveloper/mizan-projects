import 'package:flutter/widgets.dart';
import 'package:geocoding/geocoding.dart';
import 'package:geolocator/geolocator.dart';

import '../domain/prayer_models.dart';

/// The phone's position, or `null` when location is off, permission isn't
/// given, or no fix comes in time.
///
/// Asks for permission only when [ask] is set. Asking while the app comes
/// back to the front would loop, as the permission dialog itself sends the
/// app to the back and front again.
Future<PrayerPosition?> currentPosition({required bool ask}) async {
  try {
    if (!await Geolocator.isLocationServiceEnabled()) return null;
    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied && ask) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.denied ||
        permission == LocationPermission.deniedForever) {
      return null;
    }
    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.low,
        timeLimit: Duration(seconds: 15),
      ),
    );
    return PrayerPosition(
      position.latitude,
      position.longitude,
      // Network fixes report 0 or nonsense; sunrise only needs it roughly.
      altitude: position.altitude.clamp(0, 4000).toDouble(),
    );
  } catch (error) {
    debugPrint('currentPosition failed: $error');
    return null;
  }
}

/// Region names at [position], from most to least specific, e.g.
/// `["Kota Bandung", "Bandung", "Jawa Barat"]`. Empty when the lookup fails.
Future<List<String>> placeNamesAt(PrayerPosition position) async {
  try {
    final places = await Geocoding(
      locale: const Locale('id', 'ID'),
    ).placemarkFromCoordinates(position.latitude, position.longitude);
    final names = <String>[];
    for (final place in places) {
      for (final name in [
        place.subAdministrativeArea,
        place.locality,
        place.administrativeArea,
      ]) {
        if (name != null && name.trim().isNotEmpty && !names.contains(name)) {
          names.add(name.trim());
        }
      }
    }
    return names;
  } catch (error) {
    debugPrint('placeNamesAt failed: $error');
    return const [];
  }
}
