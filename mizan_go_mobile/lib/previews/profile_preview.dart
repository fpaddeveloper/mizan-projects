import 'package:flutter/widget_previews.dart';
import 'package:flutter/widgets.dart';

import '../core/auth/auth_session.dart';
import '../features/profile/data/portfolio_repository.dart';
import '../features/profile/domain/portfolio_models.dart';
import '../features/profile/presentation/profile_page.dart';
import 'preview_kit.dart';

@Preview(
  name: 'My Profile',
  group: 'Profile',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget profilePreview() => Fresh(
  () => ProfilePage(
    session: PreviewSession(),
    repository: _FakePortfolioRepository(portfolio),
    onHelp: () {},
  ),
);

@Preview(
  name: 'No sales code',
  group: 'Profile',
  size: phoneSize,
  wrapper: phoneFrame,
)
Widget profileNoSalesCodePreview() => Fresh(
  () => ProfilePage(
    session: PreviewSession(
      user: const UserProfile(
        id: 8,
        name: 'Dewi Lestari',
        email: 'dewi.lestari@megasyariah.co.id',
        jobTitle: 'Branch Operations',
        branchName: 'KC Bandung Dago',
      ),
    ),
    repository: _FakePortfolioRepository(const {
      'marketing_name': null,
      'role': null,
      'metrics': [],
    }),
  ),
);

/// One race metric of `GET /api/race/portfolio`: `position`, `acquisition`,
/// `averageBalance` or `reward`. [values] are the last months in Rupiah,
/// oldest first, ending in October 2026.
Map<String, Object?> metric(
  String name,
  List<num?> values, {
  num? season,
  int rank = 4,
}) => {
  'metric': name,
  'cumulative': name == 'acquisition',
  'as_of': '2026-10-31',
  'season_year': 2026,
  'current': values.last,
  'previous': values[values.length - 2],
  'season': season ?? values.last,
  'rank_role': {'rank': rank, 'of': 101, 'label': 'GBRM'},
  'rank_all': {'rank': rank + 2, 'of': 410},
  'months': [
    for (var i = 0; i < values.length; i++)
      {
        'month':
            '2026-${(10 - values.length + 1 + i).toString().padLeft(2, '0')}',
        'value': values[i],
      },
  ],
};

Map<String, Object?> get portfolio => {
  'marketing_name': '2316',
  'role': 'GBRM',
  'metrics': [
    metric('position', [
      2.81e10,
      2.95e10,
      3.02e10,
      2.98e10,
      3.10e10,
      3.24e10,
      3.16e10,
      3.19e10,
    ]),
    metric('acquisition', [
      8e8,
      1.2e9,
      6e8,
      2.1e9,
      9e8,
      1.5e9,
      4e8,
      1e9,
    ], season: 8.5e9),
  ],
  'rm_workstation': {
    'as_of': '2026-11-27',
    'sheets': [
      {
        'name': 'A.RMWFI',
        'facts': [
          {'label': 'Business Category', 'value': 'Financing'},
        ],
        'columns': [
          {'label': 'Currency Type', 'kind': 'text'},
          {'label': 'Product Type', 'kind': 'text'},
          {'label': 'NoA', 'kind': 'number'},
          {'label': 'Vol (IDR)', 'kind': 'rupiah'},
        ],
        'rows': [
          {
            'kind': 'line',
            'cells': ['IDR', 'CorpBank', 3, 1.5e10],
          },
          {
            'kind': 'line',
            'cells': ['IDR', 'PTA', 22, 6.4e8],
          },
          {
            'kind': 'subtotal',
            'cells': ['IDR', null, 25, 1.564e10],
          },
          {
            'kind': 'line',
            'cells': ['FCY', 'BuzBank', 1, 9e8],
          },
          {
            'kind': 'total',
            'cells': [null, null, 26, 1.654e10],
          },
        ],
      },
      {
        'name': 'A.RMWRKSD',
        'columns': [
          {'label': 'Product Type', 'kind': 'text'},
          {'label': 'NoA', 'kind': 'number'},
          {'label': 'Vol (IDR)', 'kind': 'rupiah'},
        ],
        'rows': [
          {
            'kind': 'line',
            'cells': ['CorpBank', 4, 3.2e9],
          },
          {
            'kind': 'line',
            'cells': ['BuzBank', 9, 1.1e9],
          },
          {
            'kind': 'total',
            'cells': [null, 13, 4.3e9],
          },
        ],
      },
      {
        'name': 'A.RMWCIF',
        'columns': [
          {'label': 'CIFNO', 'kind': 'number'},
          {'label': 'NOA Funding', 'kind': 'number'},
          {'label': 'NOA Financing', 'kind': 'number'},
        ],
        'rows': [
          {
            'kind': 'line',
            'cells': [84, 131, 14],
          },
        ],
      },
    ],
  },
};

class _FakePortfolioRepository extends PortfolioRepository {
  _FakePortfolioRepository(this.json) : super(PreviewSession());

  final Map<String, Object?> json;

  @override
  Future<Portfolio> fetch() async => Portfolio.fromJson(json);
}
