import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/race/domain/race_models.dart';

void main() {
  test('names the roles in the ranking, most people first', () {
    expect(rolesLabel(['PBRM', 'GBRM', 'GBRM']), 'GBRM & PBRM');
    expect(
      rolesLabel(['Junior', 'Senior', 'Junior', 'Trainee']),
      'Junior, Senior & Trainee',
    );
  });

  test('a single role is named on its own', () {
    expect(rolesLabel(['Senior', 'Senior']), 'Senior');
  });

  test('more than three roles show the first three and a count', () {
    expect(rolesLabel(['A', 'A', 'B', 'C', 'D', 'E']), 'A, B, C +2');
  });

  test('falls back to all roles when nobody has one', () {
    expect(rolesLabel(['—', ' ']), 'All roles');
  });
}
