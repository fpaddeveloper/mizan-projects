/// A date in the Islamic (Hijri) calendar.
class HijriDate {
  const HijriDate(this.year, this.month, this.day);

  /// The tabular (arithmetic) Hijri date of [date]'s calendar day.
  ///
  /// It can be a day off from the moon sighting announced by the
  /// government; [offsetDays] lets the server correct that.
  factory HijriDate.from(DateTime date, {int offsetDays = 0}) {
    final day = DateTime.utc(
      date.year,
      date.month,
      date.day,
    ).add(Duration(days: offsetDays));
    final julian = day.difference(DateTime.utc(1970)).inDays + 2440588;
    final l0 = julian - 1948440 + 10632;
    final n = (l0 - 1) ~/ 10631;
    var l = l0 - 10631 * n + 354;
    final j =
        ((10985 - l) ~/ 5316) * ((50 * l) ~/ 17719) +
        (l ~/ 5670) * ((43 * l) ~/ 15238);
    l =
        l -
        ((30 - j) ~/ 15) * ((17719 * j) ~/ 50) -
        (j ~/ 16) * ((15238 * j) ~/ 43) +
        29;
    final month = (24 * l) ~/ 709;
    return HijriDate(30 * n + j - 30, month, l - (709 * month) ~/ 24);
  }

  final int year;
  final int month;
  final int day;

  static const _months = [
    'Muharram',
    'Safar',
    'Rabiul Awal',
    'Rabiul Akhir',
    'Jumadil Awal',
    'Jumadil Akhir',
    'Rajab',
    "Sya'ban",
    'Ramadan',
    'Syawal',
    "Dzulqa'dah",
    'Dzulhijjah',
  ];

  String get monthName => _months[month - 1];

  @override
  String toString() => '$day $monthName $year';
}
