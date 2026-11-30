/// Where Back goes between the tabs of the main screen: to the tab opened
/// before, then the one before that, and finally Home. Each tab appears at
/// most once, so going back never loops between two tabs.
class TabHistory {
  TabHistory({required this.home});

  final int home;
  final _visited = <int>[];

  /// The user moved from tab [from] to tab [to]. Opening Home starts over, so
  /// Back from Home leaves the app.
  void moved(int from, int to) {
    _visited
      ..remove(to)
      ..remove(from);
    if (to == home) {
      _visited.clear();
    } else {
      _visited.add(from);
    }
  }

  /// The tab Back leads to, skipping tabs that are no longer [shown] (such
  /// as Call Center after the desks were taken away).
  int back({required bool Function(int tab) shown}) {
    while (_visited.isNotEmpty) {
      final tab = _visited.removeLast();
      if (shown(tab)) return tab;
    }
    return home;
  }
}
