import 'package:flutter/foundation.dart';

import '../../../core/utils/localized_text.dart';

/// Everything the help bot shows, from `GET /api/help`.
@immutable
class HelpData {
  const HelpData({required this.botName, required this.topics});

  factory HelpData.fromJson(Map<String, Object?> json) {
    final bot = (json['bot'] as Map?)?.cast<String, Object?>() ?? const {};
    return HelpData(
      botName: LocalizedText.fromJson(bot['name']),
      topics: [
        for (final t in json['topics'] as List? ?? const [])
          HelpTopic.fromJson((t as Map).cast()),
      ],
    );
  }

  final LocalizedText botName;
  final List<HelpTopic> topics;
}

@immutable
class HelpTopic {
  const HelpTopic({
    required this.id,
    required this.name,
    required this.icon,
    required this.desk,
    required this.articles,
  });

  factory HelpTopic.fromJson(Map<String, Object?> json) {
    final id = (json['id']! as num).toInt();
    final name = LocalizedText.fromJson(json['name']);
    return HelpTopic(
      id: id,
      name: name,
      icon: json['icon'] as String? ?? '',
      desk: json['desk'] as String? ?? 'the call center',
      articles: [
        for (final a in json['articles'] as List? ?? const [])
          HelpArticle.fromJson((a as Map).cast(), topicId: id),
      ],
    );
  }

  final int id;
  final LocalizedText name;

  /// Key of a category icon, e.g. "lock".
  final String icon;

  /// Name of the call center this topic leads to.
  final String desk;
  final List<HelpArticle> articles;
}

@immutable
class HelpArticle {
  const HelpArticle({
    required this.id,
    required this.topicId,
    required this.question,
    required this.answer,
    this.keywords = '',
  });

  factory HelpArticle.fromJson(
    Map<String, Object?> json, {
    required int topicId,
  }) => HelpArticle(
    id: (json['id']! as num).toInt(),
    topicId: topicId,
    question: LocalizedText.fromJson(json['question']),
    answer: LocalizedText.fromJson(json['answer']),
    keywords: json['keywords'] as String? ?? '',
  );

  final int id;
  final int topicId;
  final LocalizedText question;

  /// Cleaned HTML from the admin's editor.
  final LocalizedText answer;
  final String keywords;
}
