import '../../../core/auth/auth_session.dart';
import '../domain/portfolio_models.dart';

/// My own race numbers (`GET /api/race/portfolio`).
class PortfolioRepository {
  const PortfolioRepository(this.session);

  final AuthSession session;

  Future<Portfolio> fetch() async => Portfolio.fromJson(
    ((await session.getJson('/api/race/portfolio'))! as Map)
        .cast<String, Object?>(),
  );
}
