import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_models.dart';
import 'package:mizan_go_mobile/features/dashboard/domain/dashboard_search.dart';

Dashboard _d(int id, String title, {String? category, String? description}) =>
    Dashboard(
      id: id,
      title: title,
      url: 'https://x',
      category: category,
      description: description,
    );

void main() {
  final all = [
    _d(1, 'CASA Lock Overview', category: 'CASA Lock'),
    _d(2, 'CASA Lock Booking', category: 'CASA Lock'),
    _d(3, 'Funding Overview', category: 'Funding'),
    _d(4, 'Sales Weekly', description: 'Weekly booking per branch'),
  ];

  List<int> ids(String q) => [
    for (final m in searchDashboards(all, q)) m.dashboard.id,
  ];

  test('prefix of the title ranks first, letter case does not matter', () {
    expect(ids('fund'), [3]);
    expect(ids('OVER'), [1, 3]);
    expect(ids('casa'), [2, 1]);
  });

  test('every word has to match somewhere', () {
    expect(ids('casa booking'), [2]);
    expect(ids('casa funding'), isEmpty);
  });

  test('description and category count, below the title', () {
    expect(ids('booking'), [2, 4]);
  });

  test('one typo in a longer word still finds it', () {
    expect(ids('fundng'), [3]);
    expect(ids('wekly'), [4]);
  });

  test('marks where the query sits in the title', () {
    final m = searchDashboards(all, 'lock book').first;
    expect(m.dashboard.id, 2);
    expect(m.titleRange, (5, 14));
  });

  test('suggests a close word when nothing matches', () {
    expect(ids('fndng'), isEmpty);
    expect(closestWord(all, 'fndng'), 'funding');
    expect(closestWord(all, 'zzzzzz'), isNull);
  });

  test('categories that contain the query', () {
    expect(matchingCategories(all, 'lo'), ['CASA Lock']);
  });
}
