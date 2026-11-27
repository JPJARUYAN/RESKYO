import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../models/incident.dart';

class LookupService {
  LookupService(this._api);

  final ApiClient _api;

  Future<List<IncidentType>> incidentTypes() async {
    try {
      final data = await _api.get('/api/incident-types');
      return (data['incident_types'] as List)
          .map((e) => IncidentType.fromJson(e as Map<String, dynamic>))
          .toList();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<List<Barangay>> barangays() async {
    try {
      final data = await _api.get('/api/barangays');
      return (data['barangays'] as List)
          .map((e) => Barangay.fromJson(e as Map<String, dynamic>))
          .toList();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
