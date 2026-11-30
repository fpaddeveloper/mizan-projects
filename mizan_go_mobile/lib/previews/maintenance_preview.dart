import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../features/dashboard/data/dashboard_repository.dart';
import '../features/maintenance/application/maintenance_controller.dart';
import '../features/maintenance/presentation/maintenance_page.dart';
import 'preview_kit.dart';

@Preview(
  name: 'Maintenance',
  group: 'Dashboard',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget maintenancePreview() => Fresh(() {
  final session = PreviewSession(server: maintenanceServer);
  return MaintenancePage(
    controller: fakeMaintenance(),
    dashboardRepository: DashboardRepository(session),
  );
});

/// The dashboards this user brings back every morning. `available: false`
/// means taken down at 06:00 WIB and waiting for Finish; `checks` lists who
/// has to tap it (Funding Overview is shared with Sari).
List<Map<String, Object?>> get maintainedDashboards => [
  {
    'id': 1,
    'title': 'CASA Lock Overview',
    'category': 'CASA Lock',
    'url': 'https://example.com',
    'available': false,
    'downSince': '2026-11-19T23:00:00Z',
  },
  {
    'id': 3,
    'title': 'Funding Overview',
    'category': 'Funding',
    'url': 'https://example.com',
    'available': false,
    'downSince': '2026-11-19T23:00:00Z',
    'checks': [
      {'name': 'Ira', 'checked': false, 'me': true},
      {'name': 'Sari', 'checked': false, 'me': false},
    ],
  },
  {
    'id': 5,
    'title': 'Financing Bulanan',
    'category': 'Financing',
    'url': 'https://example.com',
    'available': true,
  },
];

/// Reports users sent about them, with Sari's first follow-up.
List<Map<String, Object?>> get maintenanceReports => [
  {
    'id': 41,
    'dashboardId': 5,
    'dashboardTitle': 'Financing Bulanan',
    'category': 'Financing',
    'reason': 'data_wrong',
    'note': 'Bogor shows zero for November.',
    'reporter': 'Ani Rahma',
    'createdAt': '2026-11-20T03:12:00Z',
    'canTakedown': true,
    'replies': [
      {
        'name': 'Sari',
        'body': 'Checking with the data team.',
        'me': false,
        'createdAt': '2026-11-20T03:30:00Z',
      },
    ],
  },
];

Map<String, Object?> _state(
  List<Map<String, Object?>> dashboards, {
  List<Map<String, Object?>>? reports,
  String? result,
}) => {
  'dashboards': dashboards,
  'reports': reports ?? maintenanceReports,
  'nextTakedown': '2026-11-20T23:00:00Z',
  'result': ?result,
};

/// Finish brings a dashboard back (the shared one waits for Sari), Take
/// down hides it again.
Map<String, Object?> get maintenanceServer => {
  '/api/maintenance/dashboards': _state(maintainedDashboards),
  for (final d in maintainedDashboards) ...{
    'POST /api/maintenance/dashboards/${d['id']}/finish': d['checks'] != null
        ? _state(result: 'checked', [
            for (final o in maintainedDashboards)
              o['id'] == d['id']
                  ? {
                      ...o,
                      'checks': [
                        {'name': 'Ira', 'checked': true, 'me': true},
                        {'name': 'Sari', 'checked': false, 'me': false},
                      ],
                    }
                  : o,
          ])
        : _state(result: 'opened', [
            for (final o in maintainedDashboards)
              o['id'] == d['id'] ? {...o, 'available': true} : o,
          ]),
    'POST /api/maintenance/dashboards/${d['id']}/takedown': _state([
      for (final o in maintainedDashboards)
        o['id'] == d['id'] ? {...o, 'available': false} : o,
    ]),
  },
  'POST /api/maintenance/dashboards/finish-all': _state([
    for (final o in maintainedDashboards) {...o, 'available': true},
  ]),
  'POST /api/maintenance/reports/41/finish': _state(
    maintainedDashboards,
    reports: const [],
  ),
  'POST /api/maintenance/reports/41/replies': _state(
    maintainedDashboards,
    reports: [
      {
        ...maintenanceReports.first,
        'replies': [
          ...maintenanceReports.first['replies']! as List,
          {
            'name': 'Ira',
            'body': 'The source was late, it is fixed tomorrow.',
            'me': true,
            'createdAt': '2026-11-20T04:00:00Z',
          },
        ],
      },
    ],
  ),
  'POST /api/maintenance/reports/41/takedown': _state(
    [
      for (final o in maintainedDashboards)
        o['id'] == 5 ? {...o, 'available': false} : o,
    ],
    reports: [
      {...maintenanceReports.first, 'waiting': true},
    ],
  ),
};

MaintenanceController fakeMaintenance() =>
    MaintenanceController(PreviewSession(server: maintenanceServer))..load();
