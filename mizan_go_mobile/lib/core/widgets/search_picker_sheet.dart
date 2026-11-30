import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_dimens.dart';
import '../theme/app_theme.dart';
import '../l10n/l10n.dart';

/// Tall bottom sheet with a search field over a list loaded by [load].
/// Returns the tapped item, or `null` when dismissed.
Future<T?> showSearchPickerSheet<T>({
  required BuildContext context,
  required String title,
  required String hint,
  required Future<List<T>> Function() load,
  required String Function(T) labelOf,
  T? selected,
  bool isDismissible = true,
}) {
  return showModalBottomSheet<T>(
    context: context,
    isScrollControlled: true,
    isDismissible: isDismissible,
    enableDrag: isDismissible,
    builder: (context) => FractionallySizedBox(
      heightFactor: 0.85,
      child: _SearchPicker<T>(
        title: title,
        hint: hint,
        load: load,
        labelOf: labelOf,
        selected: selected,
      ),
    ),
  );
}

class _SearchPicker<T> extends StatefulWidget {
  const _SearchPicker({
    required this.title,
    required this.hint,
    required this.load,
    required this.labelOf,
    required this.selected,
  });

  final String title;
  final String hint;
  final Future<List<T>> Function() load;
  final String Function(T) labelOf;
  final T? selected;

  @override
  State<_SearchPicker<T>> createState() => _SearchPickerState<T>();
}

class _SearchPickerState<T> extends State<_SearchPicker<T>> {
  late Future<List<T>> _items = widget.load();
  String _query = '';

  void _retry() => setState(() => _items = widget.load());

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
              AppSpacing.md,
            ),
            child: Text(widget.title, style: AppText.title),
          ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
            child: TextField(
              autofocus: false,
              textInputAction: TextInputAction.search,
              onChanged: (value) => setState(() => _query = value.trim()),
              style: AppText.body,
              decoration: InputDecoration(
                hintText: widget.hint,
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
          Expanded(
            child: FutureBuilder<List<T>>(
              future: _items,
              builder: (context, snapshot) {
                if (snapshot.hasError) {
                  return _Message(
                    text: context.l10n.listNotLoaded,
                    action: context.l10n.commonTryAgain,
                    onAction: _retry,
                  );
                }
                final items = snapshot.data;
                if (items == null) {
                  return const Center(child: CircularProgressIndicator());
                }
                final query = _query.toLowerCase();
                final filtered = query.isEmpty
                    ? items
                    : items
                          .where(
                            (item) => widget
                                .labelOf(item)
                                .toLowerCase()
                                .contains(query),
                          )
                          .toList();
                if (filtered.isEmpty) {
                  return _Message(text: context.l10n.listNoMatches);
                }
                return ListView.builder(
                  itemCount: filtered.length,
                  itemBuilder: (context, index) {
                    final item = filtered[index];
                    final isSelected = item == widget.selected;
                    // The tint sits on the row's own Material: ListTile's
                    // tileColor paints on the sheet behind the list, so it
                    // isn't clipped and slides over the title when scrolled.
                    return Material(
                      color: isSelected
                          ? AppColors.primarySoft
                          : Colors.transparent,
                      child: ListTile(
                        contentPadding: const EdgeInsets.symmetric(
                          horizontal: AppSpacing.page,
                        ),
                        title: Text(
                          widget.labelOf(item),
                          style: AppText.body.copyWith(
                            color: isSelected
                                ? AppColors.primary
                                : AppColors.ink,
                          ),
                        ),
                        trailing: isSelected
                            ? const Icon(
                                Icons.check_rounded,
                                color: AppColors.primary,
                              )
                            : null,
                        onTap: () => Navigator.of(context).pop(item),
                      ),
                    );
                  },
                );
              },
            ),
          ),
        ],
      ),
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
