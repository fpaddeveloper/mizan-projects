import 'package:flutter/foundation.dart';

/// Home's parts below the greeting, in the default order.
enum HomePart {
  prayer('prayer'),
  campaigns('campaigns'),
  maintenance('maintenance'),
  race('race'),
  help('help'),
  dashboards('dashboards');

  const HomePart(this.id);

  /// As the server names it.
  final String id;

  static HomePart? fromId(Object? id) =>
      values.where((p) => p.id == id).firstOrNull;
}

/// How this person arranged their Home, from `home` in `GET /api/me`:
/// every part in their order and the ones they hid. A shown part still
/// shows only when it has something for them (maintenance for maintainers,
/// banners while there are campaigns).
@immutable
class HomeParts {
  const HomeParts({required this.order, this.hidden = const {}});

  /// Every part in the default order; also when the server sends none.
  static const standard = HomeParts(order: HomePart.values);

  factory HomeParts.fromJson(Map<String, Object?>? json) {
    if (json == null) return standard;
    List<HomePart> parts(Object? ids) => [
      for (final id in ids is List ? ids : const []) ?HomePart.fromId(id),
    ];
    final order = parts(json['order']).toSet().toList();
    // Parts the server didn't send go at the end
    for (final part in HomePart.values) {
      if (!order.contains(part)) order.add(part);
    }
    return HomeParts(order: order, hidden: parts(json['hidden']).toSet());
  }

  final List<HomePart> order;
  final Set<HomePart> hidden;

  /// The parts to show, in order.
  List<HomePart> get shown => [
    for (final part in order)
      if (!hidden.contains(part)) part,
  ];

  Map<String, Object?> toJson() => {
    'order': [for (final part in order) part.id],
    'hidden': [
      for (final part in order)
        if (hidden.contains(part)) part.id,
    ],
  };

  @override
  bool operator ==(Object other) =>
      other is HomeParts &&
      listEquals(other.order, order) &&
      setEquals(other.hidden, hidden);

  @override
  int get hashCode =>
      Object.hash(Object.hashAll(order), Object.hashAllUnordered(hidden));
}
