import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/utils/formatters.dart';

void main() {
  test('formatRupiahCompact picks the right unit', () {
    expect(formatRupiahCompact(98.7e6), 'Rp 98.7M');
    expect(formatRupiahCompact(48e9), 'Rp 48B');
    expect(formatRupiahCompact(130e9), 'Rp 130B');
    expect(formatRupiahCompact(1.25e12), 'Rp 1.3T');
    expect(formatRupiahCompact(950), 'Rp 950');
  });

  test('formatShortDate and formatTime', () {
    final date = DateTime(2026, 11, 5, 13, 0);
    expect(formatShortDate(date), 'Thu, 5 Nov');
    expect(formatTime(date), '13:00');
  });

  test('formatWib shows WIB whatever the phone time zone', () {
    // 23:00 UTC on 11 Nov is 06:00 WIB on 12 Nov
    final takedown = DateTime.utc(2026, 11, 11, 23);
    expect(formatWib(takedown), '06:00 WIB');
    expect(formatWib(takedown, withDay: true), 'Thu, 12 Nov 06:00 WIB');
    expect(formatWib(takedown.toLocal()), '06:00 WIB');
  });
}
