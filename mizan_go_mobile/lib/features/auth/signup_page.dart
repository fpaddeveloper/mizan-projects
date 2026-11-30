import 'package:flutter/material.dart';

import '../../core/auth/auth_session.dart';
import '../../core/l10n/l10n.dart';
import '../../core/net/http_json.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_dimens.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/search_picker_sheet.dart';

/// For someone who signed in with Google before an admin registered them:
/// fill in the profile, then wait until an admin approves it. Nothing else
/// of the app opens until then.
class SignupPage extends StatefulWidget {
  const SignupPage({super.key, required this.session});

  final AuthSession session;

  @override
  State<SignupPage> createState() => _SignupPageState();
}

class _SignupPageState extends State<SignupPage> with WidgetsBindingObserver {
  AuthSession get _s => widget.session;

  /// Editing the profile while it waits, to fix something.
  bool _editing = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    super.dispose();
  }

  /// Back in the app: maybe an admin decided meanwhile.
  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) _check();
  }

  Future<void> _check() async {
    try {
      await _s.reloadProfile();
    } catch (_) {}
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _s,
      builder: (context, _) {
        final status = _s.profile?.signupStatus;
        final waiting = status == 'waiting' && !_editing;
        return Scaffold(
          appBar: AppBar(
            title: Text(
              waiting
                  ? context.l10n.signupWaitingTitle
                  : context.l10n.signupTitle,
            ),
            automaticallyImplyLeading: false,
            actions: [
              TextButton(
                onPressed: _s.signOut,
                child: Text(context.l10n.commonSignOut),
              ),
            ],
          ),
          body: waiting
              ? _Waiting(
                  name: _s.profile?.name ?? '',
                  matched: _s.profile?.signupMatched ?? false,
                  onCheck: _check,
                  onEdit: () => setState(() => _editing = true),
                )
              : _ProfileForm(
                  session: _s,
                  rejectedBecause: status == 'rejected'
                      ? _s.profile?.signupNote
                      : null,
                  onSent: () => setState(() => _editing = false),
                ),
        );
      },
    );
  }
}

class _Waiting extends StatelessWidget {
  const _Waiting({
    required this.name,
    required this.matched,
    required this.onCheck,
    required this.onEdit,
  });

  final String name;
  final bool matched;
  final Future<void> Function() onCheck;
  final VoidCallback onEdit;

  @override
  Widget build(BuildContext context) => RefreshIndicator(
    onRefresh: onCheck,
    child: ListView(
      padding: const EdgeInsets.all(AppSpacing.page),
      children: [
        const SizedBox(height: 48),
        const Icon(
          Icons.hourglass_top_rounded,
          size: 56,
          color: AppColors.gold,
        ),
        const SizedBox(height: AppSpacing.lg),
        Text(
          name.isEmpty
              ? context.l10n.signupThanks
              : context.l10n.signupThanksName(name.split(' ').first),
          style: AppText.title,
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: AppSpacing.sm),
        Text(
          matched
              ? context.l10n.signupWaitingMatched
              : context.l10n.signupWaitingSent,
          style: AppText.body,
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: AppSpacing.xxl),
        FilledButton(
          style: FilledButton.styleFrom(
            minimumSize: const Size.fromHeight(48),
            backgroundColor: AppColors.navy,
          ),
          onPressed: onCheck,
          child: Text(context.l10n.signupCheckAgain),
        ),
        const SizedBox(height: AppSpacing.sm),
        TextButton(onPressed: onEdit, child: Text(context.l10n.signupEdit)),
      ],
    ),
  );
}

class _ProfileForm extends StatefulWidget {
  const _ProfileForm({
    required this.session,
    required this.onSent,
    this.rejectedBecause,
  });

  final AuthSession session;
  final VoidCallback onSent;
  final String? rejectedBecause;

  @override
  State<_ProfileForm> createState() => _ProfileFormState();
}

class _ProfileFormState extends State<_ProfileForm> {
  final _name = TextEditingController();
  final _nip = TextEditingController();
  final _job = TextEditingController();
  final _code = TextEditingController();
  SignupForm? _form;
  ({int id, String code, String name})? _branch;
  String? _loadError;
  bool _saving = false;
  final _errors = <String, String>{};

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    for (final c in [_name, _nip, _job, _code]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _load() async {
    setState(() => _loadError = null);
    try {
      final form = await widget.session.signupForm();
      if (!mounted) return;
      setState(() {
        _form = form;
        _name.text = form.name;
        _nip.text = form.nip ?? '';
        _job.text = form.jobTitle ?? '';
        _code.text = form.marketingName ?? '';
        _branch = form.branches.where((b) => b.id == form.branchId).firstOrNull;
      });
    } catch (_) {
      if (mounted) {
        setState(() => _loadError = context.l10n.signupFormNotLoaded);
      }
    }
  }

  Future<void> _pickBranch() async {
    final form = _form;
    if (form == null) return;
    final picked =
        await showSearchPickerSheet<({int id, String code, String name})>(
          context: context,
          title: context.l10n.signupBranch,
          hint: context.l10n.signupBranchSearch,
          load: () async => form.branches,
          labelOf: (b) => '${b.name} · ${b.code}',
          selected: _branch,
        );
    if (picked != null) {
      setState(() {
        _branch = picked;
        _errors.remove('branch_id');
      });
    }
  }

  Future<void> _send() async {
    setState(() {
      _errors.clear();
      if (_name.text.trim().isEmpty) {
        _errors['name'] = context.l10n.signupNameMissing;
      }
      // Without a NIP the name and branch find them in the employee data
      if (_nip.text.trim().isEmpty && _branch == null) {
        _errors['branch_id'] = context.l10n.signupBranchMissing;
      }
    });
    if (_errors.isNotEmpty) return;
    setState(() => _saving = true);
    try {
      await widget.session.submitSignup(
        name: _name.text,
        nip: _nip.text,
        branchId: _branch?.id,
        jobTitle: _job.text,
        marketingName: _code.text,
      );
      widget.onSent();
    } on HttpJsonException catch (error) {
      final body = error.body;
      setState(() {
        if (body is Map && body['errors'] is Map) {
          (body['errors'] as Map).forEach(
            (k, v) =>
                _errors['$k'] = v is List && v.isNotEmpty ? '${v.first}' : '$v',
          );
        } else {
          final status = error.status;
          _errors['form'] = status == null
              ? context.l10n.signupOffline
              : context.l10n.signupNotSent(status);
        }
      });
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final form = _form;
    if (_loadError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(AppSpacing.page),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                _loadError!,
                style: AppText.body,
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: AppSpacing.md),
              FilledButton(
                onPressed: _load,
                child: Text(context.l10n.commonTryAgain),
              ),
            ],
          ),
        ),
      );
    }
    if (form == null) return const Center(child: CircularProgressIndicator());
    return ListView(
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.page,
        AppSpacing.md,
        AppSpacing.page,
        AppSpacing.xxl,
      ),
      children: [
        if (widget.rejectedBecause case final note?)
          Container(
            margin: const EdgeInsets.only(bottom: AppSpacing.lg),
            padding: const EdgeInsets.all(AppSpacing.md),
            decoration: BoxDecoration(
              color: AppColors.dangerSoft,
              borderRadius: BorderRadius.circular(AppRadius.md),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  context.l10n.signupRejected,
                  style: AppText.subtitle.copyWith(color: AppColors.dangerText),
                ),
                const SizedBox(height: 4),
                Text(note, style: AppText.body),
                const SizedBox(height: 4),
                Text(context.l10n.signupRejectedFix, style: AppText.caption),
              ],
            ),
          )
        else
          Padding(
            padding: const EdgeInsets.only(bottom: AppSpacing.lg),
            child: Text(context.l10n.signupIntro, style: AppText.body),
          ),
        Text(form.email, style: AppText.caption),
        const SizedBox(height: AppSpacing.md),
        TextField(
          controller: _nip,
          decoration: InputDecoration(
            labelText: context.l10n.signupNip,
            helperText: context.l10n.signupNipHelp,
            errorText: _errors['nip'],
            errorMaxLines: 3,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        TextField(
          controller: _name,
          textCapitalization: TextCapitalization.words,
          decoration: InputDecoration(
            labelText: context.l10n.signupFullName,
            errorText: _errors['name'],
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        InkWell(
          onTap: _pickBranch,
          borderRadius: BorderRadius.circular(AppRadius.md),
          child: InputDecorator(
            decoration: InputDecoration(
              labelText: context.l10n.signupBranch,
              helperText: context.l10n.signupBranchHelp,
              errorText: _errors['branch_id'],
              suffixIcon: const Icon(Icons.keyboard_arrow_down_rounded),
            ),
            child: Text(
              _branch == null
                  ? context.l10n.signupChoose
                  : '${_branch!.name} · ${_branch!.code}',
              style: AppText.body.copyWith(
                color: _branch == null ? AppColors.placeholder : AppColors.ink,
              ),
            ),
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        TextField(
          controller: _job,
          textCapitalization: TextCapitalization.words,
          decoration: InputDecoration(
            labelText: context.l10n.signupJobTitle,
            helperText: context.l10n.signupJobTitleHelp,
            errorText: _errors['job_title'],
            errorMaxLines: 3,
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        TextField(
          controller: _code,
          textCapitalization: TextCapitalization.characters,
          decoration: InputDecoration(
            labelText: context.l10n.signupSalesCode,
            helperText: context.l10n.signupSalesCodeHelp,
            errorText: _errors['marketing_name'],
          ),
        ),
        if (_errors['form'] case final e?) ...[
          const SizedBox(height: AppSpacing.md),
          Text(e, style: AppText.caption.copyWith(color: AppColors.dangerText)),
        ],
        const SizedBox(height: AppSpacing.xl),
        FilledButton(
          style: FilledButton.styleFrom(
            minimumSize: const Size.fromHeight(52),
            backgroundColor: AppColors.navy,
          ),
          onPressed: _saving ? null : _send,
          child: _saving
              ? const SizedBox.square(
                  dimension: 22,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.5,
                    color: Colors.white,
                  ),
                )
              : Text(context.l10n.signupSend),
        ),
      ],
    );
  }
}
