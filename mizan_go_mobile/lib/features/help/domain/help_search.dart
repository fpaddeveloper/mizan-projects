import 'help_models.dart';

/// Answers matching [query], best first. Every word of the query must appear
/// in the question (either language) or the admin's search words; words in
/// the question count more.
List<HelpArticle> searchHelp(List<HelpTopic> topics, String query) {
  final words = _words(query);
  if (words.isEmpty) return const [];
  final scored = <(HelpArticle, int)>[];
  for (final topic in topics) {
    for (final article in topic.articles) {
      final question = _norm(article.question.texts.values.join(' '));
      final extra = _norm(
        '${article.keywords} ${topic.name.texts.values.join(' ')}',
      );
      var score = 0;
      var all = true;
      for (final word in words) {
        if (question.contains(word)) {
          score += 3;
        } else if (extra.contains(word)) {
          score += 1;
        } else {
          all = false;
          break;
        }
      }
      if (all) scored.add((article, score));
    }
  }
  scored.sort((a, b) => b.$2.compareTo(a.$2));
  return [for (final (article, _) in scored) article];
}

String _norm(String text) =>
    text.toLowerCase().replaceAll(RegExp(r'[^a-z0-9\s]'), ' ');

List<String> _words(String text) => [
  for (final w in _norm(text).split(RegExp(r'\s+')))
    if (w.length >= 2) w,
];
