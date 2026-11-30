import 'package:rive/rive.dart';

import '../mizan_prayer_config.dart';
import 'prayer_card_data.dart';

/// Fills the "PrayerCard" view model of the "Prayer Card" artboard.
void bindPrayerCard(ViewModelInstance vm, PrayerCardData data) {
  final style = MizanPrayer.style;
  vm.string('location')?.value = data.location;
  vm.string('nextLabel')?.value = data.nextLabel;
  vm.string('nextName')?.value = data.nextName;
  vm.string('nextTime')?.value = data.nextTime;
  vm.string('countdown')?.value = data.countdown;
  vm.number('phase')?.value = data.phase.index.toDouble();

  for (var i = 0; i < data.slots.length; i++) {
    final slot = data.slots[i];
    final path = 'slot${i + 1}';
    vm.string('$path/name')?.value = slot.name;
    vm.string('$path/time')?.value = slot.time;
    vm.number('$path/active')?.value = slot.active ? 100 : 0;
    vm.number('$path/pulse')?.value = slot.pulse ? 100 : 0;
    vm.color('$path/ink')?.value = slot.active
        ? style.activeSlotInk
        : style.slotInk;
  }
}
