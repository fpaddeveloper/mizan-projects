import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../features/race/data/dummy_race_repository.dart';
import '../features/race/presentation/race_page.dart';
import 'preview_kit.dart';

/// The race uses the sample data in
/// `features/race/data/dummy_race_repository.dart`; change the people and
/// numbers there.
@Preview(name: 'Race', group: 'Race', size: phoneSize, wrapper: phoneFrame)
Widget racePreview() =>
    Fresh(() => RacePage(repository: DummyRaceRepository()));
