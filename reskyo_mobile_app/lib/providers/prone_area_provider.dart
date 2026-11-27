import 'package:flutter/foundation.dart';

import '../core/api_exception.dart';
import '../models/prone_area.dart';
import '../services/prone_area_service.dart';

/// Holds the prone-area map state (past emergency reports) for the selected
/// report window. The backend recomputes the report features on every request,
/// so a refresh is always "real time".
class ProneAreaProvider extends ChangeNotifier {
  ProneAreaProvider({required ProneAreaService proneAreaService})
      : _service = proneAreaService;

  final ProneAreaService _service;

  List<ProneAreaFeature>? _features;
  DateTime? _generatedAt;
  int _days = 14;
  bool _loading = false;
  String? _error;

  List<ProneAreaFeature>? get features => _features;
  DateTime? get generatedAt => _generatedAt;
  int get days => _days;
  bool get loading => _loading;
  String? get error => _error;

  List<ProneAreaFeature> get hazardZones =>
      _features?.where((f) => f.isHazard).toList() ?? const [];

  List<ProneAreaFeature> get zones =>
      _features?.where((f) => f.geometryType == 'Polygon').toList() ?? const [];

  List<ProneAreaFeature> get reports =>
      _features?.where((f) => f.geometryType == 'Point').toList() ?? const [];

  List<ProneAreaFeature> get hotspots =>
      _features?.where((f) => !f.isHazard).toList() ?? const [];

  Future<void> refresh({int? days}) async {
    if (days != null) _days = days;
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final result = await _service.fetch(days: _days);
      _features = result.features;
      _generatedAt = result.generatedAt;
    } on ApiException catch (e) {
      _error = e.message;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }
}
