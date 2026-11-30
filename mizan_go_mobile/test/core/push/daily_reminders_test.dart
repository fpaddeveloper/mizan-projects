import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/core/push/daily_reminders.dart';

void main() {
  final now = DateTime.utc(2026, 11, 23, 2);

  test('books every time ahead, soonest first, with its own words', () {
    final booked = DailyReminders.parse({
      'data': [
        {
          'title': 'Kamu peringkat 97, Ira',
          'body': 'Rp 100 rb lagi untuk naik satu peringkat.',
          'target': 'race',
          'at': ['2026-11-23T06:00:00Z', '2026-11-24T06:00:00Z'],
        },
        {
          'title': 'Selamat pagi, Ira',
          'body': 'Cek dashboard hari ini.',
          'target': 'dashboard',
          // Today's 08:00 WIB has passed
          'at': ['2026-11-23T01:00:00Z', '2026-11-24T01:00:00Z'],
        },
      ],
    }, now);

    expect(booked.map((r) => r.at.toIso8601String()), [
      '2026-11-23T06:00:00.000Z',
      '2026-11-24T01:00:00.000Z',
      '2026-11-24T06:00:00.000Z',
    ]);
    expect(booked.map((r) => r.id), [2000, 2001, 2002]);
    expect(booked[1].title, 'Selamat pagi, Ira');
    expect(booked[1].target, 'dashboard');
  });

  test('nothing to book from an empty or odd reply', () {
    expect(DailyReminders.parse({'data': []}, now), isEmpty);
    expect(DailyReminders.parse(null, now), isEmpty);
    expect(
      DailyReminders.parse({
        'data': [
          {
            'title': 'x',
            'at': ['not a date'],
          },
        ],
      }, now),
      isEmpty,
    );
  });

  test('stays off where pushes already carry the reminders', () async {
    var asked = false;
    final reminders = DailyReminders(
      fetch: () async {
        asked = true;
        return null;
      },
      enabled: false,
    );

    await reminders.sync();

    expect(asked, isFalse);
  });
}
