import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../features/home/home_page.dart';
import '../features/race/data/dummy_race_repository.dart';
import 'campaign_preview.dart';
import 'chat_preview.dart';
import 'dashboard_preview.dart';
import 'inbox_preview.dart';
import 'maintenance_preview.dart';
import 'prayer_preview.dart';
import 'preview_kit.dart';

/// Home with the fake data of every other preview: change the race in
/// `dummy_race_repository.dart`, the notifications in `inbox_preview.dart`,
/// and so on.
@Preview(name: 'Home', group: 'Home', size: phoneSize, wrapper: phoneFrame)
Widget homePreview() => Fresh(
  () => HomePage(
    session: PreviewSession(),
    prayerRepository: fakePrayers(),
    raceRepository: DummyRaceRepository(),
    dashboardRepository: fakeDashboards(),
    chat: requesterChat(),
    inbox: fakeInbox(),
    maintenance: fakeMaintenance(),
    campaigns: fakeCampaigns(),
    onCampaign: (_) {},
    onInbox: () {},
    onMaintenance: () {},
    onOpen: (_) {},
    active: true,
  ),
);
