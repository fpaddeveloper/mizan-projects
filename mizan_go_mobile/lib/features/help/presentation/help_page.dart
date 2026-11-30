import 'dart:async';

import 'package:flutter/material.dart';

import '../../../core/layout/responsive.dart';
import '../../../core/net/external_link.dart';
import '../../../core/rive/mizan_rive.dart';
import '../../../core/rive/rive_artboard.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_dimens.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/rich_text_view.dart';
import '../../chat/application/chat_controller.dart';
import '../../chat/domain/chat_models.dart';
import '../../chat/presentation/chat_page.dart';
import '../../chat/presentation/widgets/chat_widgets.dart';
import '../../dashboard/presentation/category_style.dart';
import '../application/help_bot.dart';
import '../data/help_api.dart';
import '../domain/help_models.dart';
import '../../../core/l10n/l10n.dart';
import '../../../core/l10n/language_picker.dart';

/// Opens the help bot.
Future<void> openHelp(BuildContext context, ChatController chat) =>
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => HelpPage(
          chat: chat,
          bot: HelpBot(api: HelpApi(chat.api.session)),
        ),
      ),
    );

/// The help bot with the mascot: topics, answers, and the way to a call center
/// when an answer didn't help. Chats already started are listed on top.
class HelpPage extends StatefulWidget {
  const HelpPage({super.key, required this.chat, required this.bot});

  final ChatController chat;

  /// Owned by this page, disposed with it.
  final HelpBot bot;

  @override
  State<HelpPage> createState() => _HelpPageState();
}

class _HelpPageState extends State<HelpPage> {
  HelpBot get _bot => widget.bot;
  final _scroll = ScrollController();
  final _input = TextEditingController();

  @override
  void initState() {
    super.initState();
    _bot.addListener(_toBottom);
    unawaited(_bot.start());
    unawaited(widget.chat.loadMine());
  }

  @override
  void dispose() {
    _bot.removeListener(_toBottom);
    _bot.dispose();
    _scroll.dispose();
    _input.dispose();
    super.dispose();
  }

  // The newest line stays in view
  void _toBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scroll.hasClients) {
        _scroll.jumpTo(_scroll.position.maxScrollExtent);
      }
    });
  }

  AppLocalizations get t => context.l10n;

  void _submit() {
    final text = _input.text;
    if (text.trim().isEmpty) return;
    _input.clear();
    _bot.search(text);
  }

  Future<void> _writeTo(HelpArticle article, String desk) async {
    await openChatRoom(
      context,
      widget.chat,
      newHelp: HelpEscalation(
        articleId: article.id,
        deskName: desk,
        question: article.question.of(_bot.language),
      ),
    );
    unawaited(widget.chat.loadMine());
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: Listenable.merge([_bot, widget.chat]),
      // Back always leaves Help for the screen it was opened from
      builder: (context, _) => Scaffold(
        backgroundColor: AppColors.background,
        body: SafeArea(
          bottom: false,
          child: MaxWidth(
            maxWidth: ContentWidth.medium,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _header(),
                ..._openChats(),
                Expanded(child: _conversation()),
                _inputBar(),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _header() {
    final name = _bot.data?.botName.of(_bot.language) ?? t.helpBotName;
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.sm,
        AppSpacing.sm,
        AppSpacing.page,
        AppSpacing.md,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              const BackButton(),
              Expanded(child: Text(t.homeHelp, style: AppText.title)),
              IconButton(
                tooltip: t.languageTitle,
                onPressed: () => askLanguage(context),
                icon: const Icon(Icons.translate_rounded),
              ),
              IconButton(
                tooltip: t.helpStartOver,
                onPressed: _bot.data == null ? null : _bot.restart,
                icon: const Icon(Icons.refresh_rounded),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Padding(
            padding: const EdgeInsets.only(left: AppSpacing.md),
            child: Container(
              height: 104,
              clipBehavior: Clip.antiAlias,
              decoration: BoxDecoration(
                color: AppColors.navy,
                borderRadius: BorderRadius.circular(AppRadius.xl),
              ),
              child: Stack(
                children: [
                  const Positioned(
                    right: AppSpacing.md,
                    bottom: -8,
                    width: 92,
                    child: ExcludeSemantics(
                      child: RiveArtboard(
                        asset: RiveAssets.categoryMascot,
                        aspectRatio: 130 / 150,
                      ),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(
                      AppSpacing.lg,
                      AppSpacing.md,
                      116,
                      AppSpacing.md,
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(
                          name,
                          style: AppText.subtitle.copyWith(
                            color: AppColors.onDark,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          t.helpIntro,
                          style: AppText.caption.copyWith(
                            color: AppColors.onDarkMuted,
                          ),
                          maxLines: 3,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  /// Chats with a call center that are still going, one tap away.
  List<Widget> _openChats() {
    final open = [
      for (final c in widget.chat.myConversations ?? const <ChatConversation>[])
        if (c.status != ConversationStatus.closed) c,
    ];
    if (open.isEmpty) return const [];
    return [
      Padding(
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.page,
          0,
          AppSpacing.page,
          AppSpacing.sm,
        ),
        child: Text(t.helpYourChats, style: AppText.label),
      ),
      for (final c in open.take(3))
        Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.page,
            0,
            AppSpacing.page,
            AppSpacing.sm,
          ),
          child: Material(
            color: AppColors.surface,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(AppRadius.lg),
              side: const BorderSide(color: AppColors.line),
            ),
            clipBehavior: Clip.antiAlias,
            child: ListTile(
              dense: true,
              leading: const Icon(
                Icons.support_agent_rounded,
                color: AppColors.primary,
              ),
              title: Text(c.desk.name, style: AppText.subtitle),
              subtitle: Text(
                [
                  c.status.label,
                  if (c.assignee != null) c.assignee!.name,
                ].join(' · '),
                style: AppText.caption,
              ),
              trailing: c.unread > 0
                  ? UnreadBadge(c.unread)
                  : const Icon(
                      Icons.chevron_right_rounded,
                      color: AppColors.inkFaint,
                    ),
              onTap: () =>
                  openChatRoom(context, widget.chat, conversationId: c.id),
            ),
          ),
        ),
    ];
  }

  Widget _conversation() {
    final data = _bot.data;
    if (data == null) {
      if (_bot.error != null) {
        return Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(t.helpNotLoaded, style: AppText.caption),
              TextButton(onPressed: _bot.reload, child: Text(t.commonTryAgain)),
            ],
          ),
        );
      }
      return const Center(child: CircularProgressIndicator());
    }

    final entries = _bot.entries;
    return ListView(
      controller: _scroll,
      padding: const EdgeInsets.fromLTRB(
        AppSpacing.page,
        AppSpacing.sm,
        AppSpacing.page,
        AppSpacing.lg,
      ),
      children: [
        for (final entry in entries) _entry(entry, data),
        if (_bot.typing)
          const _BotRow(child: _TypingDots())
        else
          _choices(data),
      ],
    );
  }

  Widget _entry(HelpEntry entry, HelpData data) {
    final lang = _bot.language;
    final first = widget.chat.api.session.profile?.name.trim().split(' ').first;
    final name = first == null || first.isEmpty ? t.helpThere : first;
    return switch (entry) {
      UserSaid(:final text) => _UserBubble(text.of(lang)),
      BotGreeting(:final again) => _BotRow(
        child: _BotText(
          again
              ? t.helpWhatElse
              : data.topics.isEmpty
              ? t.helpNoTopics(name)
              : t.helpGreeting(name),
        ),
      ),
      BotTopic(:final topic) => _BotRow(
        child: _BotText(t.helpCommonQuestions(topic.name.of(lang))),
      ),
      BotResults(:final query, :final results) => _BotRow(
        child: _BotText(
          results.isEmpty
              ? t.helpNotFound
              : query.isEmpty
              ? t.helpAnswersAgain
              : t.helpMightBe,
        ),
      ),
      BotAnswer(:final article) => Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          _BotRow(
            child: RichTextView(
              html: article.answer.of(lang),
              onLink: (url) => openExternalLink(context, url),
            ),
          ),
          _BotRow(showAvatar: false, child: _BotText(t.helpDidItAnswer)),
        ],
      ),
      BotThanks() => _BotRow(child: _BotText(t.helpGlad)),
      BotEscalate(:final desk) => _BotRow(
        child: _BotText(t.helpEscalate(desk)),
      ),
    };
  }

  /// Buttons under the last message; they depend on where the bot is.
  Widget _choices(HelpData data) {
    final lang = _bot.language;
    final menu = _Choice(t.helpMainMenu, _bot.mainMenu);
    final choices = switch (_bot.step) {
      AtMenu() => [
        for (final t in data.topics)
          _Choice(t.name.of(lang), () => _bot.pickTopic(t), icon: t.icon),
      ],
      AtTopic(:final topic) => [
        for (final a in topic.articles)
          _Choice(a.question.of(lang), () => _bot.pickArticle(a), wide: true),
        _Choice(t.helpOtherTopic, _bot.mainMenu),
      ],
      AtResults(:final results) => [
        for (final a in results)
          _Choice(a.question.of(lang), () => _bot.pickArticle(a), wide: true),
        if (results.isEmpty)
          for (final t in data.topics)
            _Choice(t.name.of(lang), () => _bot.pickTopic(t), icon: t.icon)
        else
          menu,
      ],
      AtAnswer() => [
        _Choice(t.helpYesThanks, _bot.helpful, primary: true),
        _Choice(t.helpNo, _bot.notHelpful),
        _Choice(t.helpAnotherQuestion, _bot.otherQuestion),
        menu,
      ],
      AtThanks() => [
        menu,
        _Choice(t.helpDone, () => Navigator.of(context).pop()),
      ],
      AtEscalate(:final article, :final desk) => [
        _Choice(
          t.helpWriteTo(desk),
          () => _writeTo(article, desk),
          primary: true,
          wide: true,
        ),
        _Choice(t.helpBackToAnswers, _bot.otherQuestion),
        menu,
      ],
    };
    if (choices.isEmpty) return const SizedBox.shrink();
    return Padding(
      padding: const EdgeInsets.only(left: 40, top: AppSpacing.xs),
      child: Wrap(
        spacing: AppSpacing.sm,
        runSpacing: AppSpacing.sm,
        children: [for (final c in choices) _ChoiceButton(c)],
      ),
    );
  }

  Widget _inputBar() {
    return Container(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.page,
        AppSpacing.sm,
        AppSpacing.sm,
        AppSpacing.sm + MediaQuery.paddingOf(context).bottom,
      ),
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(top: BorderSide(color: AppColors.line)),
      ),
      child: Row(
        children: [
          Expanded(
            child: TextField(
              controller: _input,
              enabled: _bot.data != null,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _submit(),
              decoration: InputDecoration(
                hintText: t.helpTypeQuestion,
                border: InputBorder.none,
                isDense: true,
              ),
            ),
          ),
          IconButton(
            tooltip: t.helpSearch,
            onPressed: _bot.data == null ? null : _submit,
            icon: const Icon(Icons.search_rounded, color: AppColors.primary),
          ),
        ],
      ),
    );
  }
}

class _Choice {
  const _Choice(
    this.label,
    this.onTap, {
    this.icon,
    this.primary = false,
    this.wide = false,
  });

  final String label;
  final VoidCallback onTap;

  /// Category icon key, for topics.
  final String? icon;
  final bool primary;

  /// Questions take the full width, so long ones stay readable.
  final bool wide;
}

class _ChoiceButton extends StatelessWidget {
  const _ChoiceButton(this.choice);

  final _Choice choice;

  @override
  Widget build(BuildContext context) {
    final icon = choice.icon;
    final button = Material(
      color: choice.primary ? AppColors.primary : AppColors.surface,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(AppRadius.lg),
        side: choice.primary
            ? BorderSide.none
            : const BorderSide(color: AppColors.primaryLight),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: choice.onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          child: Row(
            mainAxisSize: choice.wide ? MainAxisSize.max : MainAxisSize.min,
            children: [
              if (icon != null) ...[
                Icon(categoryIcon(icon), size: 18, color: AppColors.primary),
                const SizedBox(width: AppSpacing.sm),
              ],
              Flexible(
                child: Text(
                  choice.label,
                  style: AppText.body.copyWith(
                    fontWeight: FontWeight.w600,
                    color: choice.primary
                        ? AppColors.onDark
                        : AppColors.primaryDeep,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
    return choice.wide
        ? SizedBox(width: double.infinity, child: button)
        : button;
  }
}

/// A bot line with the mascot's face beside it.
class _BotRow extends StatelessWidget {
  const _BotRow({required this.child, this.showAvatar = true});

  final Widget child;
  final bool showAvatar;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.sm, right: 32),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          SizedBox(
            width: 32,
            child: showAvatar ? const MascotAvatar(size: 32) : null,
          ),
          const SizedBox(width: AppSpacing.sm),
          Flexible(
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
              decoration: BoxDecoration(
                color: AppColors.surface,
                borderRadius: BorderRadius.circular(AppRadius.lg),
                border: Border.all(color: AppColors.line),
              ),
              child: child,
            ),
          ),
        ],
      ),
    );
  }
}

class _BotText extends StatelessWidget {
  const _BotText(this.text);

  final String text;

  @override
  Widget build(BuildContext context) =>
      Text(text, style: AppText.body.copyWith(height: 1.45));
}

class _UserBubble extends StatelessWidget {
  const _UserBubble(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.sm, left: 64),
      child: Align(
        alignment: Alignment.centerRight,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            color: AppColors.primary,
            borderRadius: BorderRadius.circular(AppRadius.lg),
          ),
          child: Text(
            text,
            style: AppText.body.copyWith(color: AppColors.onDark),
          ),
        ),
      ),
    );
  }
}

/// Three dots while the bot "types"; the only motion in the conversation.
class _TypingDots extends StatefulWidget {
  const _TypingDots();

  @override
  State<_TypingDots> createState() => _TypingDotsState();
}

class _TypingDotsState extends State<_TypingDots>
    with SingleTickerProviderStateMixin {
  late final _controller = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 900),
  )..repeat();

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Semantics(
      label: context.l10n.helpTyping,
      child: SizedBox(
        height: 20,
        child: AnimatedBuilder(
          animation: _controller,
          builder: (context, _) => Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              for (var i = 0; i < 3; i++)
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 2),
                  child: Opacity(
                    opacity: ((_controller.value * 3 - i) % 3) < 1 ? 1 : 0.3,
                    child: Container(
                      width: 7,
                      height: 7,
                      decoration: const BoxDecoration(
                        color: AppColors.inkMuted,
                        shape: BoxShape.circle,
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

/// The mascot's face, a still image cut from the "Mascot Muslimah" artboard.
class MascotAvatar extends StatelessWidget {
  const MascotAvatar({super.key, this.size = 40});

  final double size;

  @override
  Widget build(BuildContext context) {
    return ClipOval(
      child: Container(
        width: size,
        height: size,
        color: AppColors.primarySoft,
        child: Image.asset(
          'assets/images/mascot_avatar.png',
          fit: BoxFit.cover,
          errorBuilder: (_, _, _) => Icon(
            Icons.support_agent_rounded,
            size: size * 0.6,
            color: AppColors.primary,
          ),
        ),
      ),
    );
  }
}
