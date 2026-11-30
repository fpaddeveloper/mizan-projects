import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';
import 'package:html/dom.dart' as dom;
import 'package:html/parser.dart' as html;

import '../theme/app_colors.dart';
import '../theme/app_dimens.dart';
import '../theme/app_theme.dart';

/// Shows rich text written in the admin's editor with the app's own type:
/// headings, paragraphs, bold, italic, underline, strikethrough, lists,
/// quotes, code blocks, stat boxes and links. Other tags show their text only.
///
/// The server already strips everything else; this never runs scripts or
/// loads anything.
class RichTextView extends StatefulWidget {
  const RichTextView({super.key, required this.html, required this.onLink});

  final String html;

  /// A link was tapped (http or https only).
  final ValueChanged<Uri> onLink;

  @override
  State<RichTextView> createState() => _RichTextViewState();
}

class _RichTextViewState extends State<RichTextView> {
  final _recognizers = <TapGestureRecognizer>[];

  static final _base = AppText.body.copyWith(fontSize: 15, height: 1.55);

  @override
  void dispose() {
    _disposeRecognizers();
    super.dispose();
  }

  void _disposeRecognizers() {
    for (final r in _recognizers) {
      r.dispose();
    }
    _recognizers.clear();
  }

  @override
  Widget build(BuildContext context) {
    _disposeRecognizers();
    final body = html.parseFragment(widget.html);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: _spaced(_blocks(body.nodes)),
    );
  }

  /// Gap between blocks.
  List<Widget> _spaced(List<Widget> blocks) => [
    for (var i = 0; i < blocks.length; i++) ...[
      if (i > 0) const SizedBox(height: AppSpacing.md),
      blocks[i],
    ],
  ];

  List<Widget> _blocks(List<dom.Node> nodes) {
    final out = <Widget>[];
    var spans = <InlineSpan>[];

    void flush() {
      // A paragraph ends with its last line, not an empty one
      while (spans.isNotEmpty &&
          spans.last is TextSpan &&
          (spans.last as TextSpan).text == '\n') {
        spans.removeLast();
      }
      final text = spans.whereType<TextSpan>().map((s) => s.toPlainText());
      if (text.join().trim().isNotEmpty) {
        out.add(Text.rich(TextSpan(style: _base, children: spans)));
      }
      spans = [];
    }

    for (final node in nodes) {
      final tag = node is dom.Element ? node.localName : null;
      if (tag == null || !_blockTags.contains(tag)) {
        spans.addAll(_inline(node, _base));
        continue;
      }
      flush();
      final el = node as dom.Element;
      switch (tag) {
        case 'h1' || 'h2' || 'h3':
          final style = switch (tag) {
            'h1' => AppText.title.copyWith(fontSize: 20, height: 1.3),
            'h2' => AppText.title.copyWith(fontSize: 18, height: 1.3),
            _ => AppText.subtitle.copyWith(height: 1.35),
          };
          out.add(
            Text.rich(
              TextSpan(style: style, children: _inlineAll(el.nodes, style)),
            ),
          );
        case 'ul' || 'ol':
          final items = el.children.where((c) => c.localName == 'li');
          var n = 0;
          out.add(
            Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                for (final li in items)
                  Padding(
                    padding: const EdgeInsets.only(bottom: AppSpacing.xs),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        SizedBox(
                          width: 24,
                          child: Text(
                            tag == 'ol' ? '${++n}.' : '•',
                            style: _base.copyWith(color: AppColors.inkMuted),
                          ),
                        ),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: _spaced(_blocks(li.nodes)),
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          );
        case 'blockquote':
          out.add(
            Container(
              padding: const EdgeInsets.only(left: AppSpacing.md),
              decoration: const BoxDecoration(
                border: Border(
                  left: BorderSide(color: AppColors.primaryLight, width: 3),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: _spaced(_blocks(el.nodes)),
              ),
            ),
          );
        case 'dl':
          final stats = _stats(el);
          if (stats.isNotEmpty) out.add(StatBoxes(stats: stats));
        case 'pre':
          out.add(
            Container(
              padding: const EdgeInsets.all(AppSpacing.md),
              decoration: BoxDecoration(
                color: AppColors.background,
                borderRadius: BorderRadius.circular(AppRadius.sm),
              ),
              child: SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Text(
                  el.text,
                  style: _base.copyWith(fontFamily: 'monospace', fontSize: 13),
                ),
              ),
            ),
          );
        default:
          // p, div, li and the like hold paragraphs of their own
          out.addAll(_blocks(el.nodes));
      }
    }
    flush();
    return out;
  }

  /// One stat per line of a stat box block: "Aset: 18 M" → ("Aset", "18 M").
  /// A line without a colon is all value.
  static List<(String, String)> _stats(dom.Element el) {
    final lines = <String>[];
    var line = StringBuffer();
    void end() {
      final text = line.toString().replaceAll(RegExp(r'\s+'), ' ').trim();
      if (text.isNotEmpty) lines.add(text);
      line = StringBuffer();
    }

    void walk(List<dom.Node> nodes) {
      for (final n in nodes) {
        if (n is dom.Text) {
          line.write(n.text);
        } else if (n is dom.Element && n.localName == 'br') {
          end();
        } else if (n is dom.Element && _blockTags.contains(n.localName)) {
          end();
          walk(n.nodes);
          end();
        } else if (n is dom.Element) {
          walk(n.nodes);
        }
      }
    }

    walk(el.nodes);
    end();
    return [
      for (final l in lines)
        switch (l.indexOf(':')) {
          final i when i > 0 && i < l.length - 1 => (
            l.substring(0, i).trim(),
            l.substring(i + 1).trim(),
          ),
          _ => ('', l.endsWith(':') ? l.substring(0, l.length - 1) : l),
        },
    ];
  }

  List<InlineSpan> _inlineAll(List<dom.Node> nodes, TextStyle style) => [
    for (final n in nodes) ..._inline(n, style),
  ];

  List<InlineSpan> _inline(dom.Node node, TextStyle style) {
    if (node is dom.Text) {
      final text = node.text.replaceAll(RegExp(r'\s+'), ' ');
      return text.isEmpty ? const [] : [TextSpan(text: text, style: style)];
    }
    if (node is! dom.Element) return const [];
    switch (node.localName) {
      case 'br':
        return [TextSpan(text: '\n', style: style)];
      case 'strong' || 'b':
        return _inlineAll(
          node.nodes,
          style.copyWith(fontWeight: FontWeight.w700),
        );
      case 'em' || 'i':
        return _inlineAll(
          node.nodes,
          style.copyWith(fontStyle: FontStyle.italic),
        );
      case 'u':
        return _inlineAll(
          node.nodes,
          style.copyWith(decoration: TextDecoration.underline),
        );
      case 'del' || 's':
        return _inlineAll(
          node.nodes,
          style.copyWith(decoration: TextDecoration.lineThrough),
        );
      case 'a':
        final uri = Uri.tryParse(node.attributes['href'] ?? '');
        final isWeb =
            uri != null &&
            uri.hasAuthority &&
            (uri.scheme == 'http' || uri.scheme == 'https');
        if (!isWeb) return _inlineAll(node.nodes, style);
        final recognizer = TapGestureRecognizer()
          ..onTap = () => widget.onLink(uri);
        _recognizers.add(recognizer);
        final linkStyle = style.copyWith(
          color: AppColors.primary,
          decoration: TextDecoration.underline,
          decorationColor: AppColors.primary,
        );
        // Taps are only caught on the span that holds the text itself
        return [
          for (final span in _inlineAll(node.nodes, linkStyle))
            if (span is TextSpan)
              TextSpan(
                text: span.text,
                style: span.style,
                recognizer: recognizer,
              ),
        ];
      default:
        return _inlineAll(node.nodes, style);
    }
  }

  static const _blockTags = {
    'p',
    'div',
    'h1',
    'h2',
    'h3',
    'ul',
    'ol',
    'li',
    'blockquote',
    'pre',
    'dl',
  };
}

/// Key figures as a grid of tinted cards: label on top, big value below.
/// Two per row on a phone, three when there is room; a lone last card takes
/// the whole row so the grid never ends with a gap.
class StatBoxes extends StatelessWidget {
  const StatBoxes({super.key, required this.stats});

  /// (label, value) pairs; the label may be empty.
  final List<(String, String)> stats;

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        final perRow = constraints.maxWidth >= 520 ? 3 : 2;
        final rows = <List<int>>[];
        for (var i = 0; i < stats.length; i += perRow) {
          rows.add([
            for (var j = i; j < i + perRow && j < stats.length; j++) j,
          ]);
        }
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            for (var r = 0; r < rows.length; r++) ...[
              if (r > 0) const SizedBox(height: AppSpacing.sm),
              IntrinsicHeight(
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    for (var k = 0; k < rows[r].length; k++) ...[
                      if (k > 0) const SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: _StatCard(
                          label: stats[rows[r][k]].$1,
                          value: stats[rows[r][k]].$2,
                          accent:
                              AppColors.statAccents[rows[r][k] %
                                  AppColors.statAccents.length],
                          wide: rows[r].length == 1 && stats.length > 1,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ],
        );
      },
    );
  }
}

class _StatCard extends StatelessWidget {
  const _StatCard({
    required this.label,
    required this.value,
    required this.accent,
    required this.wide,
  });

  final String label;
  final String value;
  final (Color, Color) accent;
  final bool wide;

  @override
  Widget build(BuildContext context) {
    final (color, deep) = accent;
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            color.withValues(alpha: 0.16),
            color.withValues(alpha: 0.05),
          ],
        ),
        border: Border.all(color: color.withValues(alpha: 0.22)),
      ),
      child: Stack(
        children: [
          // Soft rings in the corner give the card some depth
          Positioned(
            right: -28,
            top: -28,
            child: Container(
              width: 84,
              height: 84,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: color.withValues(alpha: 0.10),
              ),
            ),
          ),
          Positioned(
            right: -6,
            top: -6,
            child: Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                shape: BoxShape.circle,
                color: color.withValues(alpha: 0.14),
              ),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.lg - 2),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                if (label.isNotEmpty)
                  Row(
                    children: [
                      Container(
                        width: 4,
                        height: 14,
                        decoration: BoxDecoration(
                          color: color,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.xs + 2),
                      Expanded(
                        child: Text(
                          label,
                          style: AppText.body.copyWith(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                            color: deep,
                            height: 1.3,
                          ),
                        ),
                      ),
                    ],
                  ),
                if (label.isNotEmpty) const SizedBox(height: AppSpacing.sm),
                FittedBox(
                  fit: BoxFit.scaleDown,
                  alignment: Alignment.centerLeft,
                  child: Text(
                    value,
                    maxLines: 1,
                    style: AppText.title.copyWith(
                      fontSize: wide ? 26 : 22,
                      fontWeight: FontWeight.w800,
                      color: AppColors.ink,
                      height: 1.15,
                      letterSpacing: -0.3,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
