import 'package:flutter_test/flutter_test.dart';
import 'package:mizan_go_mobile/features/race/domain/race_models.dart';

Racer _racer(String name) =>
    Racer(id: 'X', name: name, shortName: '', role: 'GBRM');

void main() {
  test('podium shows the first two words, without degrees', () {
    expect(_racer('Rr Mahardika Prastiti, SH').podiumName, 'Rr Mahardika');
    expect(_racer('Indriani, AMd').podiumName, 'Indriani');
    expect(_racer('Vinna  Wulandari').podiumName, 'Vinna Wulandari');
    expect(_racer('Budi').podiumName, 'Budi');
  });
}
