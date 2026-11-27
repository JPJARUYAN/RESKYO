import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../models/user.dart';

class ResponderService {
  ResponderService(this._api);

  final ApiClient _api;

  Future<ResponderProfile> setAvailability(String status) async {
    try {
      final data = await _api.patch('/api/responders/me/availability', data: {
        'availability_status': status,
      });
      return ResponderProfile.fromJson(
        data['volunteer_responder'] as Map<String, dynamic>,
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<ResponderProfile> updateLocation({
    required double latitude,
    required double longitude,
    DateTime? capturedAt,
  }) async {
    try {
      final data = await _api.patch('/api/responders/me/location', data: {
        'latitude': latitude,
        'longitude': longitude,
        'captured_at': (capturedAt ?? DateTime.now()).toIso8601String(),
      });
      return ResponderProfile.fromJson(
        data['volunteer_responder'] as Map<String, dynamic>,
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
