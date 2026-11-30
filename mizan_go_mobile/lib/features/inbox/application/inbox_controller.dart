import 'package:flutter/foundation.dart';

import '../data/inbox_api.dart';
import '../domain/inbox_models.dart';
import '../../../core/l10n/l10n.dart';

/// The inbox list and the unread count shown on the bell.
class InboxController extends ChangeNotifier {
  InboxController(this.api);

  final InboxApi api;

  List<InboxItem>? _items;
  bool _hasMore = false;
  bool _loadingMore = false;
  int _unread = 0;
  String? _error;

  /// `null` until the first page has loaded.
  List<InboxItem>? get items => _items;
  bool get hasMore => _hasMore;
  bool get loadingMore => _loadingMore;
  int get unread => _unread;
  String? get error => _error;

  Future<void> refreshUnread() async {
    try {
      _set(unread: await api.unread());
    } catch (error) {
      debugPrint('Inbox count failed: $error');
    }
  }

  Future<void> load() async {
    try {
      final page = await api.fetch();
      _items = page.items;
      _hasMore = page.hasMore;
      _error = null;
      _set(unread: page.unread);
    } catch (error) {
      debugPrint('Inbox failed: $error');
      if (_items == null) {
        _error = l10nNow.inboxNotLoaded;
        notifyListeners();
      }
    }
  }

  Future<void> loadMore() async {
    final items = _items;
    if (items == null || items.isEmpty || !_hasMore || _loadingMore) return;
    _loadingMore = true;
    notifyListeners();
    try {
      final page = await api.fetch(before: items.last.id);
      _items = [...items, ...page.items];
      _hasMore = page.hasMore;
    } catch (error) {
      debugPrint('Inbox page failed: $error');
    } finally {
      _loadingMore = false;
      notifyListeners();
    }
  }

  Future<void> markRead(InboxItem item) async {
    if (item.read) return;
    _items = [
      for (final i in _items ?? const <InboxItem>[])
        i.id == item.id ? i.markedRead() : i,
    ];
    _set(unread: (_unread - 1).clamp(0, 1 << 30));
    try {
      _set(unread: await api.markRead(item.id));
    } catch (error) {
      debugPrint('Mark read failed: $error');
    }
  }

  Future<void> markAllRead() async {
    _items = [for (final i in _items ?? const <InboxItem>[]) i.markedRead()];
    _set(unread: 0);
    try {
      await api.markAllRead();
    } catch (error) {
      debugPrint('Mark all read failed: $error');
    }
  }

  void _set({required int unread}) {
    _unread = unread;
    notifyListeners();
  }
}
