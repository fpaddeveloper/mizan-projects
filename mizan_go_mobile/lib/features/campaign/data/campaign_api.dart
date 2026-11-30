import '../../../core/auth/auth_session.dart';
import '../domain/campaign_models.dart';

/// The `/api/campaigns` endpoint: the campaigns running now for the
/// signed-in user.
class CampaignApi {
  const CampaignApi(this.session);

  final AuthSession session;

  Future<List<Campaign>> active() async {
    final json = (await session.getJson('/api/campaigns'))! as Map;
    return [
      for (final item in json['data'] as List? ?? const [])
        Campaign.fromJson(
          (item as Map).cast<String, Object?>(),
          baseUrl: session.apiBaseUrl,
        ),
    ];
  }
}
