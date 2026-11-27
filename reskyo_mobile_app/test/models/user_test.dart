import 'package:flutter_test/flutter_test.dart';
import 'package:reskyo_mobile_app/models/user.dart';

void main() {
  Map<String, dynamic> userJson({required bool approved}) => {
        'id': 7,
        'name': 'Volunteer One',
        'email': 'volunteer@reskyo.test',
        'role': 'volunteer_responder',
        'is_active': true,
        'resident': null,
        'volunteer_responder': {
          'id': 3,
          'phone': '09171234567',
          'skills': ['first aid'],
          'availability_status': 'unavailable',
          'assigned_barangay_id': 1,
          'current_latitude': 6.093,
          'current_longitude': 125.174,
          'is_approved': approved,
        },
      };

  test('pending volunteer is not treated as an approved responder', () {
    final user = User.fromJson(userJson(approved: false));

    expect(user.isResponder, isTrue);
    expect(user.isApprovedResponder, isFalse);
    expect(user.toJson()['volunteer_responder']['is_approved'], isFalse);
  });

  test('approved volunteer can enter responder functions', () {
    final user = User.fromJson(userJson(approved: true));

    expect(user.isApprovedResponder, isTrue);
  });

  test('legacy profile without is_approved stays usable', () {
    final json = userJson(approved: true);
    (json['volunteer_responder'] as Map<String, dynamic>).remove('is_approved');

    final user = User.fromJson(json);

    expect(user.isApprovedResponder, isTrue);
  });

  test('CDRRMO responder uses the responder shell and cannot be declined', () {
    final user = User.fromJson({
      'id': 9,
      'name': 'Official Responder',
      'email': 'official@reskyo.test',
      'role': 'cdrrmo_responder',
      'is_active': true,
      'volunteer_responder': {
        'id': 4,
        'phone': '09170000009',
        'responder_kind': 'cdrrmo',
        'organization': 'CDRRMO Digos',
        'skills': <String>[],
        'availability_status': 'available',
        'is_approved': true,
      },
    });

    expect(user.isResponder, isTrue);
    expect(user.isVolunteerResponder, isFalse);
    expect(user.isOfficialResponder, isTrue);
    expect(user.isApprovedResponder, isTrue);
    expect(user.volunteerResponder!.isOfficial, isTrue);
    expect(user.toJson()['volunteer_responder']['responder_kind'], 'cdrrmo');
  });

  test('official responder is approved even before a profile loads', () {
    final user = User.fromJson({
      'id': 10,
      'name': 'Official Responder',
      'email': 'official2@reskyo.test',
      'role': 'cdrrmo_responder',
      'is_active': true,
      'volunteer_responder': null,
    });

    expect(user.isResponder, isTrue);
    expect(user.isApprovedResponder, isTrue);
  });
}
