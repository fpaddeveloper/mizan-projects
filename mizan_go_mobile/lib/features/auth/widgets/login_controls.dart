import 'package:flutter/material.dart';

import '../../../core/l10n/l10n.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';

const _fieldFill = Color(0xFFF1F4F9);
const _radius = 14.0;

/// Light grey field with its label inside, from `design/login/v3`.
class LoginField extends StatefulWidget {
  const LoginField({
    super.key,
    required this.label,
    required this.controller,
    required this.placeholder,
    this.password = false,
    this.error,
    this.enabled = true,
    this.textInputAction = TextInputAction.next,
    this.onSubmitted,
    this.autofillHints,
    this.keyboardType,
  });

  final String label;
  final TextEditingController controller;
  final String placeholder;
  final bool password;
  final String? error;
  final bool enabled;
  final TextInputAction textInputAction;
  final ValueChanged<String>? onSubmitted;
  final Iterable<String>? autofillHints;
  final TextInputType? keyboardType;

  @override
  State<LoginField> createState() => _LoginFieldState();
}

class _LoginFieldState extends State<LoginField> {
  final _focus = FocusNode();
  // Kept out of focus order so "next" on the keyboard skips it
  final _eyeFocus = FocusNode(skipTraversal: true);
  bool _visible = false;

  static const _inputStyle = TextStyle(
    fontFamily: AppText.fontFamily,
    fontSize: 16,
    fontWeight: FontWeight.w400,
    color: AppColors.navy,
  );

  @override
  void initState() {
    super.initState();
    _focus.addListener(() => setState(() {}));
  }

  @override
  void dispose() {
    _focus.dispose();
    _eyeFocus.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final error = widget.error;
    final border = error != null
        ? AppColors.danger
        : (_focus.hasFocus ? AppColors.navy : _fieldFill);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        GestureDetector(
          onTap: widget.enabled ? _focus.requestFocus : null,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 150),
            constraints: const BoxConstraints(minHeight: 58),
            padding: EdgeInsets.fromLTRB(16, 9, widget.password ? 6 : 16, 9),
            decoration: BoxDecoration(
              color: _fieldFill,
              borderRadius: BorderRadius.circular(_radius),
              border: Border.all(color: border, width: 1.5),
            ),
            child: Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        widget.label,
                        style: const TextStyle(
                          fontFamily: AppText.fontFamily,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: AppColors.inkMuted,
                        ),
                      ),
                      const SizedBox(height: 2),
                      TextField(
                        controller: widget.controller,
                        focusNode: _focus,
                        enabled: widget.enabled,
                        obscureText: widget.password && !_visible,
                        keyboardType:
                            widget.keyboardType ??
                            (widget.password
                                ? TextInputType.visiblePassword
                                : TextInputType.text),
                        textInputAction: widget.textInputAction,
                        onSubmitted: widget.onSubmitted,
                        autofillHints: widget.autofillHints,
                        autocorrect: false,
                        enableSuggestions: false,
                        style: _inputStyle,
                        cursorColor: AppColors.navy,
                        decoration: InputDecoration.collapsed(
                          hintText: widget.placeholder,
                          hintStyle: _inputStyle.copyWith(
                            color: AppColors.inkFaint,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                if (widget.password)
                  IconButton(
                    focusNode: _eyeFocus,
                    tooltip: _visible
                        ? context.l10n.loginHidePassword
                        : context.l10n.loginShowPassword,
                    onPressed: () => setState(() => _visible = !_visible),
                    icon: Icon(
                      _visible
                          ? Icons.visibility_off_outlined
                          : Icons.visibility_outlined,
                      color: AppColors.navy.withValues(alpha: 0.75),
                    ),
                  ),
              ],
            ),
          ),
        ),
        if (error != null) ...[
          const SizedBox(height: 6),
          Text(
            error,
            style: const TextStyle(
              fontFamily: AppText.fontFamily,
              fontSize: 13,
              color: AppColors.dangerText,
            ),
          ),
        ],
      ],
    );
  }
}

/// Navy button with its text on the left and an arrow (or [icon]) in the
/// theme's accent on the right.
class LoginButton extends StatelessWidget {
  const LoginButton({
    super.key,
    required this.text,
    required this.accent,
    required this.onPressed,
    this.icon = Icons.arrow_forward_rounded,
    this.busy = false,
  });

  final String text;
  final Color accent;
  final VoidCallback onPressed;
  final IconData icon;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.navy,
      borderRadius: BorderRadius.circular(_radius),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: busy ? null : onPressed,
        child: ConstrainedBox(
          constraints: const BoxConstraints(minHeight: 56),
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 22, vertical: 12),
            child: Row(
              children: [
                Expanded(
                  child: Text(
                    text,
                    style: const TextStyle(
                      fontFamily: AppText.fontFamily,
                      fontSize: 17,
                      fontWeight: FontWeight.w700,
                      color: AppColors.onDark,
                    ),
                  ),
                ),
                if (busy)
                  SizedBox.square(
                    dimension: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.5,
                      color: accent,
                    ),
                  )
                else
                  Icon(icon, color: accent, size: 24),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// The white bottom of the login and lock screens, over the illustration
/// that fills the rest.
class LoginPanel extends StatelessWidget {
  const LoginPanel({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        borderRadius: BorderRadius.vertical(top: Radius.circular(28)),
      ),
      child: child,
    );
  }
}

/// A failed sign-in, above the button.
class LoginNotice extends StatelessWidget {
  const LoginNotice(this.message, {super.key});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: AppColors.dangerSoft,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        message,
        style: const TextStyle(
          fontFamily: AppText.fontFamily,
          fontSize: 14,
          color: AppColors.dangerText,
        ),
      ),
    );
  }
}
