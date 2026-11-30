import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../data/campaign_api.dart';
import '../domain/campaign_models.dart';

/// The campaigns for this user: banners on Home and the one popup to show
/// when the app opens.
class CampaignController extends ChangeNotifier {
  CampaignController({
    required this.api,
    required this.userId,
    DateTime Function()? clock,
  }) : _clock = clock ?? DateTime.now;

  final CampaignApi api;

  /// Popups seen are remembered per user, since a phone can be shared.
  final int userId;
  final DateTime Function() _clock;

  List<Campaign>? _all;

  /// Running campaigns, highest priority first; Home slides through all of
  /// them. `null` until the first load.
  List<Campaign>? get banners =>
      _all?.where((c) => c.isLiveAt(_clock())).toList();

  Future<void> load() async {
    try {
      final list = await api.active();
      list.sort((a, b) => b.priority.compareTo(a.priority));
      _all = list;
    } catch (error) {
      debugPrint('Campaigns failed: $error');
      _all ??= const [];
    }
    notifyListeners();
  }

  /// The running campaign with a popup this user hasn't seen yet (in its
  /// current version), highest priority first.
  Future<Campaign?> nextPopup() async {
    final live = _all?.where((c) => c.isLiveAt(_clock()) && c.popupUrl != null);
    if (live == null || live.isEmpty) return null;
    final prefs = await SharedPreferences.getInstance();
    return live
        .where((c) => !(prefs.getBool(_seenKey(c)) ?? false))
        .firstOrNull;
  }

  Future<void> markSeen(Campaign campaign) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setBool(_seenKey(campaign), true);
  }

  String _seenKey(Campaign c) =>
      'campaign_seen_${userId}_${c.id}_v${c.version}';
}
