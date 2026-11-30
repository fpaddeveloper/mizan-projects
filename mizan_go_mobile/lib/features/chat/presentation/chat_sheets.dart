import 'package:flutter/material.dart';

import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../data/chat_api.dart';
import '../domain/chat_models.dart';
import '../../../core/l10n/l10n.dart';

Future<bool> confirm(
  BuildContext context, {
  required String title,
  required String body,
  required String action,
}) async {
  final ok = await showDialog<bool>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(title, style: AppText.title),
      content: Text(body, style: AppText.body),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(context, false),
          child: Text(context.l10n.commonCancel),
        ),
        FilledButton(
          onPressed: () => Navigator.pop(context, true),
          child: Text(action),
        ),
      ],
    ),
  );
  return ok ?? false;
}

/// Who did what, in order.
Future<void> showHistorySheet({
  required BuildContext context,
  required ChatApi api,
  required String conversationId,
}) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (context) => FractionallySizedBox(
      heightFactor: 0.75,
      child: _Loader<List<ChatHistoryEntry>>(
        title: context.l10n.chatHistory,
        load: () => api.history(conversationId),
        empty: context.l10n.chatNoHistory,
        isEmpty: (e) => e.isEmpty,
        builder: (context, entries) => ListView.builder(
          padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
          itemCount: entries.length,
          itemBuilder: (context, i) {
            final e = entries[i];
            return Padding(
              padding: const EdgeInsets.only(bottom: AppSpacing.lg),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: 64,
                    child: Text(
                      '${formatTime(e.createdAt)}\n${e.createdAt.day} ${monthShort(e.createdAt.month)}',
                      style: AppText.label,
                    ),
                  ),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(e.description, style: AppText.body),
                        if (e.note != null)
                          Padding(
                            padding: const EdgeInsets.only(top: 2),
                            child: Text('"${e.note}"', style: AppText.caption),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
            );
          },
        ),
      ),
    ),
  );
}

class _Loader<T> extends StatefulWidget {
  const _Loader({
    required this.title,
    required this.load,
    required this.builder,
    required this.empty,
    required this.isEmpty,
  });

  final String title;
  final Future<T> Function() load;
  final Widget Function(BuildContext, T) builder;
  final String empty;
  final bool Function(T) isEmpty;

  @override
  State<_Loader<T>> createState() => _LoaderState<T>();
}

class _LoaderState<T> extends State<_Loader<T>> {
  late Future<T> _future = widget.load();

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.page,
            0,
            AppSpacing.page,
            AppSpacing.md,
          ),
          child: Text(widget.title, style: AppText.title),
        ),
        Expanded(
          child: FutureBuilder<T>(
            future: _future,
            builder: (context, snap) {
              if (snap.hasError) {
                return Center(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        '${snap.error}',
                        style: AppText.caption,
                        textAlign: TextAlign.center,
                      ),
                      TextButton(
                        onPressed: () =>
                            setState(() => _future = widget.load()),
                        child: Text(context.l10n.commonTryAgain),
                      ),
                    ],
                  ),
                );
              }
              if (!snap.hasData) {
                return const Center(child: CircularProgressIndicator());
              }
              final data = snap.data as T;
              if (widget.isEmpty(data)) return _Empty(widget.empty);
              return widget.builder(context, data);
            },
          ),
        ),
      ],
    );
  }
}

class _Empty extends StatelessWidget {
  const _Empty(this.text);

  final String text;

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(AppSpacing.page),
      child: Text(text, style: AppText.caption, textAlign: TextAlign.center),
    ),
  );
}
