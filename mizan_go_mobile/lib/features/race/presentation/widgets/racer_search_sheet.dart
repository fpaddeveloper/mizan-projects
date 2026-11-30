import 'dart:async';

import 'package:flutter/material.dart';

import '../../../../core/theme/app_colors.dart';
import '../../../../core/theme/app_dimens.dart';
import '../../../../core/theme/app_theme.dart';
import '../../../../core/widgets/tag_chip.dart';
import '../../domain/race_models.dart';
import '../../../../core/l10n/l10n.dart';

/// Tall bottom sheet to find a sales person in the current ranking by name or
/// sales code. Returns the tapped person, or `null` when dismissed.
Future<RaceStanding?> showRacerSearchSheet({
  required BuildContext context,
  required String scopeLabel,
  required RaceMetric metric,
  required Future<List<RaceStanding>> Function(String term) search,
  String? meId,
}) {
  return showModalBottomSheet<RaceStanding>(
    context: context,
    isScrollControlled: true,
    builder: (context) => FractionallySizedBox(
      heightFactor: 0.85,
      child: _RacerSearch(
        scopeLabel: scopeLabel,
        metric: metric,
        search: search,
        meId: meId,
      ),
    ),
  );
}

class _RacerSearch extends StatefulWidget {
  const _RacerSearch({
    required this.scopeLabel,
    required this.metric,
    required this.search,
    required this.meId,
  });

  final String scopeLabel;
  final RaceMetric metric;
  final Future<List<RaceStanding>> Function(String term) search;
  final String? meId;

  @override
  State<_RacerSearch> createState() => _RacerSearchState();
}

class _RacerSearchState extends State<_RacerSearch> {
  Timer? _debounce;
  String _term = '';
  List<RaceStanding>? _results = const [];
  bool _failed = false;

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    final term = value.trim();
    if (term.isEmpty) {
      setState(() {
        _term = '';
        _results = const [];
        _failed = false;
      });
      return;
    }
    _debounce = Timer(const Duration(milliseconds: 300), () => _run(term));
  }

  Future<void> _run(String term) async {
    setState(() {
      _term = term;
      _results = null;
      _failed = false;
    });
    try {
      final results = await widget.search(term);
      // A slower, older search must not replace a newer one
      if (mounted && term == _term) setState(() => _results = results);
    } catch (error) {
      debugPrint('Race search failed: $error');
      if (mounted && term == _term) setState(() => _failed = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.page,
              0,
              AppSpacing.page,
              AppSpacing.xs,
            ),
            child: Text(context.l10n.raceFindSales, style: AppText.title),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.page,
              0,
              AppSpacing.page,
              AppSpacing.md,
            ),
            child: Text(
              'In ${widget.scopeLabel} · ${widget.metric.label}',
              style: AppText.caption,
            ),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
            child: TextField(
              autofocus: true,
              textInputAction: TextInputAction.search,
              onChanged: _onChanged,
              onSubmitted: (value) {
                _debounce?.cancel();
                if (value.trim().isNotEmpty) _run(value.trim());
              },
              style: AppText.body,
              decoration: InputDecoration(
                hintText: context.l10n.raceSearchHint,
                hintStyle: AppText.body.copyWith(color: AppColors.inkFaint),
                prefixIcon: const Icon(Icons.search_rounded),
                filled: true,
                fillColor: AppColors.background,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(AppRadius.md),
                  borderSide: BorderSide.none,
                ),
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.sm),
          Expanded(child: _body()),
        ],
      ),
    );
  }

  Widget _body() {
    if (_failed) {
      return _Message(
        text: context.l10n.raceSearchFailed,
        action: context.l10n.commonTryAgain,
        onAction: () => _run(_term),
      );
    }
    final results = _results;
    if (results == null) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_term.isEmpty) {
      return _Message(text: context.l10n.raceSearchPrompt);
    }
    if (results.isEmpty) {
      return _Message(text: context.l10n.raceSearchNone);
    }
    return ListView.builder(
      itemCount: results.length,
      itemBuilder: (context, index) {
        final standing = results[index];
        final isMe = standing.racer.id == widget.meId;
        return InkWell(
          onTap: () => Navigator.of(context).pop(standing),
          child: Padding(
            padding: const EdgeInsets.symmetric(
              horizontal: AppSpacing.page,
              vertical: 14,
            ),
            child: Row(
              children: [
                SizedBox(
                  width: 48,
                  child: Text(
                    '#${standing.rank}',
                    style: AppText.subtitle.copyWith(
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        isMe
                            ? context.l10n.raceYouName(standing.racer.name)
                            : standing.racer.name,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppText.body.copyWith(
                          color: isMe ? AppColors.primary : AppColors.ink,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(standing.racer.id, style: AppText.caption),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                TagChip(standing.racer.role),
                const SizedBox(width: 12),
                Text(
                  widget.metric.format(standing.value),
                  style: AppText.body.copyWith(
                    fontWeight: FontWeight.w700,
                    fontFeatures: const [FontFeature.tabularFigures()],
                  ),
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

class _Message extends StatelessWidget {
  const _Message({required this.text, this.action, this.onAction});

  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final action = this.action;
    return Center(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(text, style: AppText.caption),
          if (action != null)
            TextButton(onPressed: onAction, child: Text(action)),
        ],
      ),
    );
  }
}
