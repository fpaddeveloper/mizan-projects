import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';

import '../data/prayer_repository.dart';
import '../domain/prayer_models.dart';
import '../mizan_prayer_config.dart';
import 'city_picker_sheet.dart';
import 'prayer_artboard.dart';
import 'prayer_card_data.dart';
import 'prayer_source_sheet.dart';
import 'prayer_time_travel_sheet.dart';

/// Today's prayer times for the user's city, drawn by the Rive
/// "Prayer Card" artboard.
///
/// The city follows the phone's location (see [PrayerRepository]): it's
/// checked when the card starts and whenever the app comes back to the
/// front. When there is no saved city and no location, the city list opens
/// so the user can pick one. Tapping the card opens the list again to
/// change city; the info button says whether the times are Kemenag's or
/// calculated from the coordinates.
///
/// In debug builds, long-press the card to preview another time of day.
class PrayerCard extends StatefulWidget {
  /// Today's prayer times from [repository].
  const PrayerCard({super.key, required this.repository, this.clock});

  /// Where the city and the schedule come from.
  final PrayerRepository repository;

  /// Current time; defaults to [DateTime.now]. Handy for previews and tests.
  final DateTime Function()? clock;

  @override
  State<PrayerCard> createState() => _PrayerCardState();
}

class _PrayerCardState extends State<PrayerCard> with WidgetsBindingObserver {
  DateTime _realNow() => (widget.clock ?? DateTime.now)();

  /// Debug time travel: shift from the real clock.
  Duration _offset = Duration.zero;

  DateTime _now() => _realNow().add(_offset);

  PrayerChoice? _choice;
  PrayerCity? get _city => _choice?.city;
  PrayerSchedule? _schedule;
  String _status = MizanPrayer.texts.findingLocation;
  Timer? _ticker;
  bool _pickerOpen = false;

  /// A location lookup is running; another one would race it.
  bool _locating = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _start();
    _ticker = Timer.periodic(const Duration(seconds: 1), (_) => _tick());
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _ticker?.cancel();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _follow();
  }

  Future<PrayerChoice?> _locate({required bool ask, bool force = false}) async {
    _locating = true;
    try {
      return await widget.repository.followLocation(ask: ask, force: force);
    } finally {
      _locating = false;
    }
  }

  Future<void> _start() async {
    final choice = await _locate(ask: true);
    if (!mounted) return;
    if (choice == null) {
      setState(() => _status = MizanPrayer.texts.tapChooseCity);
      WidgetsBinding.instance.addPostFrameCallback((_) => _pickCity());
      return;
    }
    await _show(choice);
  }

  /// Back in front: the phone may have moved since.
  Future<void> _follow() async {
    if (_locating || _pickerOpen || !mounted) return;
    final choice = await _locate(ask: false);
    if (!mounted || choice == null) return;
    if (choice.city == _city && _schedule != null) {
      setState(() => _choice = choice);
      return;
    }
    await _show(choice);
  }

  Future<void> _show(PrayerChoice choice) async {
    setState(() => _choice = choice);
    await _load(choice.city);
  }

  Future<void> _load(PrayerCity city) async {
    setState(() => _status = MizanPrayer.texts.loading);
    try {
      final schedule = await widget.repository.today(city, _now());
      if (!mounted || city != _city) return;
      setState(() => _schedule = schedule);
      // Debug time travel shows other days but never books them
      if (_offset == Duration.zero) {
        unawaited(widget.repository.bookAdzan(schedule));
      }
    } catch (error) {
      debugPrint('Prayer times failed: $error');
      if (mounted && city == _city) {
        setState(() {
          _schedule = null;
          _status = MizanPrayer.texts.notLoaded;
        });
      }
    }
  }

  void _tick() {
    final schedule = _schedule;
    final city = _city;
    if (!mounted) return;
    if (schedule != null && city != null && !_isSameDay(schedule.day, _now())) {
      _load(city);
      return;
    }
    setState(() {});
  }

  Future<void> _pickCity() async {
    if (_pickerOpen || !mounted) return;
    _pickerOpen = true;
    final picked = await showCityPickerSheet<PrayerCity>(
      context: context,
      title: MizanPrayer.texts.chooseYourCity,
      hint: MizanPrayer.texts.searchCity,
      load: widget.repository.api.allCities,
      labelOf: (city) => city.displayName,
      selected: _city,
    );
    _pickerOpen = false;
    if (!mounted) return;
    if (picked != null) {
      await _show(await widget.repository.choose(picked));
    } else if (_schedule == null && _city != null) {
      await _load(_city!);
    }
  }

  Future<void> _showSource() async {
    final choice = _choice;
    if (choice == null) return;
    final action = await showPrayerSourceSheet(
      context: context,
      choice: choice,
    );
    if (!mounted) return;
    switch (action) {
      case PrayerSourceAction.changeCity:
        await _pickCity();
      case PrayerSourceAction.followLocation:
        await _followHere();
      case null:
        break;
    }
  }

  /// Drops the hand-picked city for the one where the phone is.
  Future<void> _followHere() async {
    if (_locating) return;
    final messenger = ScaffoldMessenger.maybeOf(context);
    final choice = await _locate(ask: true, force: true);
    if (!mounted) return;
    // Without a location the saved, hand-picked city comes back.
    if (choice == null || choice.manual) {
      messenger?.showSnackBar(
        SnackBar(content: Text(MizanPrayer.texts.locationUnavailable)),
      );
      return;
    }
    await _show(choice);
  }

  Future<void> _timeTravel() async {
    final choice = await showTimeTravelSheet(
      context: context,
      now: _now(),
      schedule: _schedule,
    );
    if (choice == null || !mounted) return;
    final time = choice.time;
    setState(() {
      _offset = time == null ? Duration.zero : time.difference(_realNow());
    });
  }

  @override
  Widget build(BuildContext context) {
    final texts = MizanPrayer.texts;
    final schedule = _schedule;
    final now = _now();
    final data = schedule == null
        ? PrayerCardData.placeholder(
            now: now,
            location: _city?.displayName ?? texts.chooseCity,
            message: _status,
          )
        : PrayerCardData.at(now, schedule);
    return Semantics(
      button: true,
      label: texts.semantics(
        data.location,
        '${data.nextLabel.toLowerCase()} ${data.nextName} ${data.nextTime}',
        data.countdown,
      ),
      child: GestureDetector(
        behavior: HitTestBehavior.opaque,
        onTap: _pickCity,
        onLongPress: kDebugMode ? _timeTravel : null,
        child: Column(
          children: [
            Stack(
              children: [
                ExcludeSemantics(
                  child: IgnorePointer(child: PrayerArtboard(data: data)),
                ),
                if (_choice != null)
                  Positioned.fill(child: _SourceButton(onTap: _showSource)),
              ],
            ),
            if (_offset != Duration.zero)
              Text(
                'Preview ${formatTime(now)} · long-press to change',
                style: Theme.of(context).textTheme.bodySmall,
              ),
          ],
        ),
      ),
    );
  }
}

/// The info button in the card's top right, drawn like the city pill,
/// centered on the pill's height and as far in from the card's right edge
/// as the pill is from its left.
///
/// The Rive card lays out at fixed sizes (it reflows rather than scales),
/// and draws the blue card inside its artboard with a margin (16 at the
/// sides, 8 at the top), so these are plain logical pixels from the
/// artboard's corner.
class _SourceButton extends StatelessWidget {
  const _SourceButton({required this.onTap});

  final VoidCallback onTap;

  static const _size = 28.0;
  static const _top = 21.0;
  static const _side = 16.0 + 18.0;

  /// A finger-sized target around the small circle.
  static const _reach = 8.0;

  @override
  Widget build(BuildContext context) {
    final label = MizanPrayer.texts.sourceTitle;
    return Align(
      alignment: Alignment.topRight,
      child: Padding(
        padding: const EdgeInsets.only(
          top: _top - _reach,
          right: _side - _reach,
        ),
        child: Tooltip(
          message: label,
          child: Semantics(
            button: true,
            label: label,
            child: GestureDetector(
              behavior: HitTestBehavior.opaque,
              onTap: onTap,
              child: Padding(
                padding: const EdgeInsets.all(_reach),
                child: Container(
                  width: _size,
                  height: _size,
                  decoration: const BoxDecoration(
                    color: Color(0x33FFFFFF),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    Icons.info_outline_rounded,
                    size: 17,
                    color: MizanPrayer.style.slotInk,
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

bool _isSameDay(DateTime a, DateTime b) =>
    a.year == b.year && a.month == b.month && a.day == b.day;
