import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../models/dispatch.dart';

class DispatchService {
  DispatchService(this._api);

  final ApiClient _api;

  Future<List<Dispatch>> list({int limit = 100}) async {
    try {
      final data = await _api.get('/api/dispatches', query: {'limit': limit});
      return (data['dispatches'] as List)
          .map((e) => Dispatch.fromJson(e as Map<String, dynamic>))
          .toList();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  /// Advances a dispatch to one of the Phase 0 responder statuses:
  /// accepted | declined | en_route | arrived_on_scene | operation_ongoing | incident_completed
  Future<Dispatch> update(int id, String status, {String? note}) async {
    try {
      final data = await _api.patch('/api/dispatches/$id', data: {
        'status': status,
        'note': note,
      });
      return Dispatch.fromJson(data['dispatch'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
