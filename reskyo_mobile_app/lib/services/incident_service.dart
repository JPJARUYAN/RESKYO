import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../models/incident.dart';
import '../models/pending_report.dart';

class IncidentService {
  IncidentService(this._api);

  final ApiClient _api;

  Future<List<Incident>> list({int limit = 100}) async {
    try {
      final data = await _api.get('/api/incidents', query: {'limit': limit});
      return (data['incidents'] as List)
          .map((e) => Incident.fromJson(e as Map<String, dynamic>))
          .toList();
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<Incident> show(int id) async {
    try {
      final data = await _api.get('/api/incidents/$id');
      return Incident.fromJson(data['incident'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  /// POSTs a report as multipart, carrying the client_reference as the
  /// X-Idempotency-Key header so a retried flush never duplicates an incident.
  Future<Incident> create(PendingReport report) async {
    try {
      final form = FormData.fromMap({
        'client_reference': report.clientReference,
        'incident_type_id': report.incidentTypeId,
        'barangay_id': report.barangayId,
        'description': report.description,
        'latitude': report.latitude,
        'longitude': report.longitude,
        'reported_at': report.reportedAt.toIso8601String(),
      });

      if (report.photoPath != null) {
        form.files.add(MapEntry(
          'photo',
          await MultipartFile.fromFile(
            report.photoPath!,
            filename: '${report.clientReference}.jpg',
          ),
        ));
      }

      final res = await _api.dio.post<Map<String, dynamic>>(
        '/api/incidents',
        data: form,
        options: Options(
          headers: {'X-Idempotency-Key': report.clientReference},
        ),
      );
      return Incident.fromJson(res.data!['incident'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
