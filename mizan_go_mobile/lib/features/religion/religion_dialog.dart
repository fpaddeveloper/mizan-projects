import 'package:flutter/material.dart';

import '../../core/l10n/l10n.dart';
import '../../core/auth/auth_session.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_dimens.dart';
import '../../core/theme/app_theme.dart';

/// Asks which religion the user follows and saves it to their profile.
///
/// With [required] the dialog can't be dismissed until a religion is saved;
/// only a list that fails to load lets the user step away, and the app asks
/// again later. Returns whether a religion was saved.
Future<bool> askReligion(
  BuildContext context,
  AuthSession session, {
  bool required = false,
}) async {
  final saved = await showDialog<bool>(
    context: context,
    barrierDismissible: !required,
    builder: (_) => PopScope(
      canPop: !required,
      child: _ReligionDialog(session: session, required: required),
    ),
  );
  return saved ?? false;
}

class _ReligionDialog extends StatefulWidget {
  const _ReligionDialog({required this.session, required this.required});

  final AuthSession session;
  final bool required;

  @override
  State<_ReligionDialog> createState() => _ReligionDialogState();
}

class _ReligionDialogState extends State<_ReligionDialog> {
  List<Religion>? _religions;
  bool _loadFailed = false;
  Religion? _picked;
  bool _saving = false;
  String? _saveError;

  @override
  void initState() {
    super.initState();
    _picked = widget.session.profile?.religion;
    _load();
  }

  Future<void> _load() async {
    setState(() => _loadFailed = false);
    try {
      final religions = await widget.session.religions();
      if (mounted) setState(() => _religions = religions);
    } catch (error) {
      debugPrint('Religions failed: $error');
      if (mounted) setState(() => _loadFailed = true);
    }
  }

  Future<void> _save() async {
    final picked = _picked;
    if (picked == null) return;
    setState(() {
      _saving = true;
      _saveError = null;
    });
    try {
      await widget.session.changeReligion(picked);
      if (mounted) Navigator.of(context).pop(true);
    } catch (error) {
      debugPrint('Religion not saved: $error');
      if (mounted) {
        setState(() {
          _saving = false;
          _saveError = context.l10n.religionNotSaved;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final religions = _religions;
    final Widget body;
    if (religions != null) {
      body = Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          for (final religion in religions)
            _ReligionTile(
              name: religion.name,
              selected: religion == _picked,
              onTap: _saving ? null : () => setState(() => _picked = religion),
            ),
          if (_saveError != null) ...[
            const SizedBox(height: AppSpacing.sm),
            Text(
              _saveError!,
              style: AppText.caption.copyWith(color: AppColors.dangerText),
            ),
          ],
        ],
      );
    } else if (_loadFailed) {
      body = Text(
        context.l10n.religionNotLoaded,
        style: AppText.body.copyWith(fontSize: 14),
      );
    } else {
      body = const Padding(
        padding: EdgeInsets.symmetric(vertical: AppSpacing.xl),
        child: Center(child: CircularProgressIndicator()),
      );
    }

    // A required question can only be put off when the list won't load
    final canClose = !widget.required || _loadFailed;
    return AlertDialog(
      title: Text(context.l10n.religionTitle, style: AppText.title),
      content: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(context.l10n.religionBody, style: AppText.caption),
            const SizedBox(height: AppSpacing.lg),
            body,
          ],
        ),
      ),
      actions: [
        if (canClose)
          TextButton(
            onPressed: _saving ? null : () => Navigator.of(context).pop(false),
            child: Text(
              widget.required
                  ? context.l10n.commonLater
                  : context.l10n.commonCancel,
            ),
          ),
        if (_loadFailed)
          FilledButton(
            onPressed: _load,
            child: Text(context.l10n.commonTryAgain),
          )
        else
          FilledButton(
            onPressed: _picked == null || _saving || religions == null
                ? null
                : _save,
            child: _saving
                ? const SizedBox.square(
                    dimension: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: AppColors.onDark,
                    ),
                  )
                : Text(context.l10n.commonSave),
          ),
      ],
    );
  }
}

class _ReligionTile extends StatelessWidget {
  const _ReligionTile({
    required this.name,
    required this.selected,
    required this.onTap,
  });

  final String name;
  final bool selected;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.sm),
      child: Semantics(
        selected: selected,
        button: true,
        child: Material(
          color: selected ? AppColors.primarySoft : AppColors.surface,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(AppRadius.md),
            side: BorderSide(
              color: selected ? AppColors.primary : AppColors.line,
            ),
          ),
          child: InkWell(
            borderRadius: BorderRadius.circular(AppRadius.md),
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.lg,
                vertical: AppSpacing.md,
              ),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      name,
                      style: AppText.body.copyWith(
                        fontSize: 15,
                        fontWeight: selected
                            ? FontWeight.w600
                            : FontWeight.w400,
                      ),
                    ),
                  ),
                  Icon(
                    selected
                        ? Icons.check_circle_rounded
                        : Icons.circle_outlined,
                    size: 20,
                    color: selected ? AppColors.primary : AppColors.inkFaint,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
