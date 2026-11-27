import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../models/prone_area.dart';

/// Result of fetching the prone-areas GeoJSON from the backend.
class ProneAreasResult {
  final DateTime? generatedAt;
  final int windowDays;
  final List<ProneAreaFeature> features;

  ProneAreasResult({
    this.generatedAt,
    required this.windowDays,
    required this.features,
  });
}

class ProneAreaService {
  ProneAreaService(this._api);

  final ApiClient _api;

  /// GET /api/prone-areas — recorded hazard zones + live report hotspots,
  /// computed server-side over the last [days] days of reports.
  Future<ProneAreasResult> fetch({int days = 14}) async {
    try {
      final data = await _api.get('/api/prone-areas', query: {'days': days});
      final features = (data['features'] as List)
          .map((e) => ProneAreaFeature.fromJson(e as Map<String, dynamic>))
          .toList();
      return ProneAreasResult(
        generatedAt: data['generated_at'] != null
            ? DateTime.tryParse(data['generated_at'] as String)
            : null,
        windowDays: (data['window_days'] as num?)?.toInt() ?? days,
        features: features,
      );
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }
}
