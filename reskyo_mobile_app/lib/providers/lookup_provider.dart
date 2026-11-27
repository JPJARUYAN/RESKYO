import 'package:flutter/foundation.dart';

import '../core/api_exception.dart';
import '../models/incident.dart';
import '../services/lookup_service.dart';

class LookupProvider extends ChangeNotifier {
  LookupProvider({required LookupService lookupService})
      : _lookup = lookupService;

  final LookupService _lookup;

  List<IncidentType>? _incidentTypes;
  List<Barangay>? _barangays;
  bool _loading = false;
  String? _error;

  List<IncidentType>? get incidentTypes => _incidentTypes;
  List<Barangay>? get barangays => _barangays;
  bool get loading => _loading;
  String? get error => _error;

  Future<void> load() async {
    if (_incidentTypes != null && _barangays != null) return;
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _incidentTypes = await _lookup.incidentTypes();
      _barangays = await _lookup.barangays();
    } on ApiException catch (e) {
      _error = e.message;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  String incidentTypeName(int? id) {
    if (id == null || _incidentTypes == null) return '';
    for (final type in _incidentTypes!) {
      if (type.id == id) return type.name;
    }
    return 'Type $id';
  }

  String barangayName(int? id) {
    if (id == null || _barangays == null) return '';
    for (final barangay in _barangays!) {
      if (barangay.id == id) return barangay.name;
    }
    return '';
  }
}
