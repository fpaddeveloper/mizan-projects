import 'dashboard_models.dart';

/// One search result: the dashboard, how well it matched, and where the
/// query sits in its title (for bold text), if it does.
class DashboardMatch {
  const DashboardMatch(this.dashboard, this.score, {this.titleRange});

  final Dashboard dashboard;
  final int score;

  /// Start and end of the matched part of the title.
  final (int, int)? titleRange;
}

String _norm(String text) => text.toLowerCase().trim();

List<String> _words(String text) =>
    _norm(text)
        .split(RegExp(r'[^a-z0-9]+'))
        .where((w) => w.isNotEmpty)
        .toList();

/// Dashboards that match [query], best first. Every word of the query must
/// hit the title, description or category: as a prefix, inside a word, or
/// with one typo (for words of four letters or more).
List<DashboardMatch> searchDashboards(List<Dashboard> all, String query) {
  final q = _norm(query);
  final terms = _words(query);
  if (terms.isEmpty) return const [];

  final results = <DashboardMatch>[];
  for (final d in all) {
    final title = _norm(d.title);
    final titleWords = _words(d.title);
    final otherWords = [
      ..._words(d.description ?? ''),
      ..._words(d.category ?? ''),
    ];

    var score = 0;
    var allHit = true;
    for (final term in terms) {
      final hit =
          _termScore(term, titleWords, title: true) ??
          _termScore(term, otherWords, title: false);
      if (hit == null) {
        allHit = false;
        break;
      }
      score += hit;
    }
    if (!allHit) continue;

    // The whole query in the title, and at its start, ranks highest
    final at = title.indexOf(q);
    if (at == 0) {
      score += 50;
    } else if (at > 0) {
      score += 25;
    }
    results.add(
      DashboardMatch(
        d,
        score,
        titleRange: at >= 0 ? (at, at + q.length) : null,
      ),
    );
  }

  results.sort((a, b) {
    final byScore = b.score.compareTo(a.score);
    return byScore != 0
        ? byScore
        : a.dashboard.title.compareTo(b.dashboard.title);
  });
  return results;
}

int? _termScore(String term, List<String> words, {required bool title}) {
  final weight = title ? 2 : 1;
  int? best;
  for (final w in words) {
    final s = w == term
        ? 30
        : w.startsWith(term)
        ? 20
        : w.contains(term)
        ? 10
        : term.length >= 4 &&
              _withinOneEdit(
                term,
                w.length > term.length + 1 ? w.substring(0, term.length) : w,
              )
        ? 6
        : null;
    if (s != null && (best == null || s > best)) best = s;
  }
  return best == null ? null : best * weight;
}

/// True when [a] becomes [b] with at most one insert, delete or change.
bool _withinOneEdit(String a, String b) {
  if ((a.length - b.length).abs() > 1) return false;
  var i = 0, j = 0, edits = 0;
  while (i < a.length && j < b.length) {
    if (a[i] == b[j]) {
      i++;
      j++;
      continue;
    }
    if (++edits > 1) return false;
    if (a.length > b.length) {
      i++;
    } else if (a.length < b.length) {
      j++;
    } else {
      i++;
      j++;
    }
  }
  return edits + (a.length - i) + (b.length - j) <= 1;
}

/// Categories whose name contains [query].
List<String> matchingCategories(List<Dashboard> all, String query) {
  final q = _norm(query);
  if (q.isEmpty) return const [];
  final seen = <String>{};
  return [
    for (final d in all)
      if (d.category != null &&
          _norm(d.category!).contains(q) &&
          seen.add(d.category!))
        d.category!,
  ];
}

/// For "Did you mean": the title word closest to a query word that matched
/// nothing (two typos at most).
String? closestWord(List<Dashboard> all, String query) {
  final terms = _words(query);
  if (terms.isEmpty) return null;
  final vocabulary = {
    for (final d in all) ..._words('${d.title} ${d.category ?? ''}'),
  }.where((w) => w.length >= 3);

  String? best;
  var bestDistance = 3;
  for (final word in vocabulary) {
    for (final term in terms) {
      final d = _distance(term, word);
      if (d > 0 && d < bestDistance) {
        bestDistance = d;
        best = word;
      }
    }
  }
  return best;
}

int _distance(String a, String b) {
  var prev = List<int>.generate(b.length + 1, (i) => i);
  for (var i = 1; i <= a.length; i++) {
    final cur = [i, ...List.filled(b.length, 0)];
    for (var j = 1; j <= b.length; j++) {
      final cost = a[i - 1] == b[j - 1] ? 0 : 1;
      cur[j] = [
        prev[j] + 1,
        cur[j - 1] + 1,
        prev[j - 1] + cost,
      ].reduce((x, y) => x < y ? x : y);
    }
    prev = cur;
  }
  return prev[b.length];
}
