import 'dart:async';

import 'package:flutter/foundation.dart';

import '../../../core/utils/localized_text.dart';
import '../data/help_api.dart';
import '../domain/help_models.dart';
import '../domain/help_search.dart';
import '../../../core/l10n/l10n.dart';

/// One line in the bot's conversation. Lines keep data, not text, so the
/// whole conversation switches when the language does.
sealed class HelpEntry {
  const HelpEntry();
}

class BotGreeting extends HelpEntry {
  const BotGreeting({this.again = false});

  /// Back at the menu after something else.
  final bool again;
}

class BotTopic extends HelpEntry {
  const BotTopic(this.topic);
  final HelpTopic topic;
}

class BotResults extends HelpEntry {
  const BotResults(this.query, this.results);
  final String query;
  final List<HelpArticle> results;
}

class BotAnswer extends HelpEntry {
  const BotAnswer(this.article);
  final HelpArticle article;
}

class BotThanks extends HelpEntry {
  const BotThanks();
}

class BotEscalate extends HelpEntry {
  const BotEscalate(this.article, this.desk);
  final HelpArticle article;
  final String desk;
}

/// What the person tapped or typed.
class UserSaid extends HelpEntry {
  const UserSaid(this.text);
  final LocalizedText text;
}

/// Where the bot is, which decides the buttons under the last message.
sealed class HelpStep {
  const HelpStep();
}

class AtMenu extends HelpStep {
  const AtMenu();
}

class AtTopic extends HelpStep {
  const AtTopic(this.topic);
  final HelpTopic topic;
}

class AtResults extends HelpStep {
  const AtResults(this.results);
  final List<HelpArticle> results;
}

class AtAnswer extends HelpStep {
  const AtAnswer(this.article);
  final HelpArticle article;
}

class AtThanks extends HelpStep {
  const AtThanks();
}

class AtEscalate extends HelpStep {
  const AtEscalate(this.article, this.desk);
  final HelpArticle article;
  final String desk;
}

/// The help bot: answers set by admins, a call center only after "No" on an
/// answer. Nothing here is saved; opening Help again starts at the menu.
class HelpBot extends ChangeNotifier {
  HelpBot({
    required this.api,
    this.typingDelay = const Duration(milliseconds: 450),
  });

  final HelpApi api;

  /// How long the bot "types" before a reply.
  final Duration typingDelay;

  HelpData? _data;
  String? _error;
  final List<HelpEntry> _entries = [];
  final List<HelpStep> _history = [];
  HelpStep _step = const AtMenu();
  bool _typing = false;
  Timer? _typingTimer;
  bool _disposed = false;

  HelpData? get data => _data;
  String? get error => _error;

  /// The app's language: Help speaks it too.
  String get language => AppLocale.instance.current.languageCode;
  List<HelpEntry> get entries => List.unmodifiable(_entries);
  HelpStep get step => _step;
  bool get typing => _typing;
  bool get canGoBack => _history.isNotEmpty;

  Future<void> start() => reload();

  Future<void> reload() async {
    _error = null;
    _notify();
    try {
      _data = await api.load();
      restart();
    } catch (error) {
      debugPrint('Help not loaded: $error');
      _error = 'load';
      _notify();
    }
  }

  /// Clears the conversation and greets again.
  void restart() {
    _typingTimer?.cancel();
    _typing = false;
    _entries
      ..clear()
      ..add(const BotGreeting());
    _history.clear();
    _step = const AtMenu();
    _notify();
  }

  void mainMenu() {
    _say(UserSaid(LocalizedText.app((t) => t.helpMainMenu)));
    _go(const AtMenu(), const BotGreeting(again: true));
  }

  void pickTopic(HelpTopic topic) {
    _say(UserSaid(topic.name));
    _go(AtTopic(topic), BotTopic(topic));
  }

  void search(String query) {
    final text = query.trim();
    if (text.isEmpty || _data == null) return;
    _say(UserSaid(LocalizedText.same(text)));
    final results = searchHelp(_data!.topics, text).take(6).toList();
    _go(AtResults(results), BotResults(text, results));
  }

  void pickArticle(HelpArticle article) {
    _say(UserSaid(article.question));
    _go(AtAnswer(article), BotAnswer(article));
    unawaited(_quietly(() => api.viewed(article.id)));
  }

  void helpful() {
    final step = _step;
    if (step is! AtAnswer) return;
    _say(UserSaid(LocalizedText.app((t) => t.helpYesThanks)));
    _go(const AtThanks(), const BotThanks());
    unawaited(_quietly(() => api.feedback(step.article.id, helpful: true)));
  }

  void notHelpful() {
    final step = _step;
    if (step is! AtAnswer) return;
    final desk = topicOf(step.article)?.desk ?? l10nNow.helpTheCallCenter;
    _say(UserSaid(LocalizedText.app((t) => t.helpNo)));
    _go(AtEscalate(step.article, desk), BotEscalate(step.article, desk));
    unawaited(_quietly(() => api.feedback(step.article.id, helpful: false)));
  }

  /// Another question in the same topic as the answer on screen.
  void otherQuestion() {
    final step = _step;
    final topic = switch (step) {
      AtAnswer(:final article) => topicOf(article),
      AtEscalate(:final article) => topicOf(article),
      _ => null,
    };
    if (topic == null) {
      mainMenu();
      return;
    }
    _say(UserSaid(LocalizedText.app((t) => t.helpAnotherQuestion)));
    _go(AtTopic(topic), BotTopic(topic));
  }

  /// One step back: answer → its list → topics. Returns false at the menu,
  /// so the page can close.
  bool back() {
    if (_history.isEmpty) return false;
    _typingTimer?.cancel();
    _typing = false;
    final previous = _history.removeLast();
    _step = previous;
    _entries.add(switch (previous) {
      AtMenu() => const BotGreeting(again: true),
      AtTopic(:final topic) => BotTopic(topic),
      AtResults(:final results) => BotResults('', results),
      AtAnswer(:final article) => BotAnswer(article),
      AtThanks() => const BotThanks(),
      AtEscalate(:final article, :final desk) => BotEscalate(article, desk),
    });
    _notify();
    return true;
  }

  HelpTopic? topicOf(HelpArticle article) {
    for (final t in _data?.topics ?? const <HelpTopic>[]) {
      if (t.id == article.topicId) return t;
    }
    return null;
  }

  void _say(HelpEntry entry) => _entries.add(entry);

  /// Moves to [next]; the bot's [reply] shows after a short "typing" pause.
  void _go(HelpStep next, HelpEntry reply) {
    _typingTimer?.cancel();
    _history.add(_step);
    _step = next;
    if (typingDelay == Duration.zero) {
      _entries.add(reply);
      _notify();
      return;
    }
    _typing = true;
    _notify();
    _typingTimer = Timer(typingDelay, () {
      _typing = false;
      _entries.add(reply);
      _notify();
    });
  }

  Future<void> _quietly(Future<void> Function() call) async {
    try {
      await call();
    } catch (error) {
      debugPrint('Help event not sent: $error');
    }
  }

  void _notify() {
    if (!_disposed) notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    _typingTimer?.cancel();
    super.dispose();
  }
}
