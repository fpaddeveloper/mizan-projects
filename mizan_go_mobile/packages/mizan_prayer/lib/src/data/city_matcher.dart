import '../domain/prayer_models.dart';

/// Search words to try for a place name from the phone's geocoder, best
/// first. "Kota Administrasi Jakarta Selatan" → ["Jakarta Selatan", "Jakarta"].
List<String> cityKeywords(String placeName) {
  final core = _stripPrefix(placeName);
  if (core.isEmpty) return const [];
  final words = core.split(' ');
  return {core, if (words.length > 1) words.first}.toList();
}

/// Picks the API city that best matches [placeName] from [results].
///
/// Prefers an exact name match, then the same kind of area (Kota vs Kab.),
/// then the first result.
PrayerCity? bestCityMatch(String placeName, List<PrayerCity> results) {
  if (results.isEmpty) return null;
  final wantsKab = RegExp(
    r'^\s*(kab\.?|kabupaten)\b',
    caseSensitive: false,
  ).hasMatch(placeName);
  final wantsKota = RegExp(
    r'^\s*kota\b',
    caseSensitive: false,
  ).hasMatch(placeName);
  final core = _stripPrefix(placeName).toUpperCase();

  for (final city in results) {
    if (_stripPrefix(city.name).toUpperCase() == core &&
        (!wantsKab || _isKab(city)) &&
        (!wantsKota || !_isKab(city))) {
      return city;
    }
  }
  for (final city in results) {
    if (_stripPrefix(city.name).toUpperCase() == core) return city;
  }
  if (wantsKab || wantsKota) {
    for (final city in results) {
      if (_isKab(city) == wantsKab) return city;
    }
  }
  return results.first;
}

bool _isKab(PrayerCity city) => city.name.toUpperCase().startsWith('KAB');

String _stripPrefix(String name) => name
    .replaceFirst(
      RegExp(
        r'^\s*(kota\s+administrasi|kabupaten\s+administrasi|kabupaten|kab\.?|kota)\s+',
        caseSensitive: false,
      ),
      '',
    )
    .replaceAll(RegExp(r'\s+'), ' ')
    .trim();
