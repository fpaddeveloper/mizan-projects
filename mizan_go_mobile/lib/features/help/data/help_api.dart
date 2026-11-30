import '../../../core/auth/auth_session.dart';
import '../domain/help_models.dart';

/// The help bot's calls to mizan_go_server. Asking a call center goes through
/// ChatApi.escalate, which the chat screen uses.
class HelpApi {
  HelpApi(this.session);

  final AuthSession session;

  Future<HelpData> load() async =>
      HelpData.fromJson(((await session.getJson('/api/help'))! as Map).cast());

  /// Counted for the admin's statistics; failures don't matter to the user.
  Future<void> viewed(int articleId) =>
      session.postJson('/api/help/articles/$articleId/views', const {});

  Future<void> feedback(int articleId, {required bool helpful}) => session
      .postJson('/api/help/articles/$articleId/feedback', {'helpful': helpful});
}
