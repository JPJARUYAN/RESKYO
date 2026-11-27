import 'package:flutter/foundation.dart';

import '../core/api_exception.dart';
import '../models/dispatch.dart';
import '../models/user.dart';
import '../services/dispatch_service.dart';
import '../services/responder_service.dart';

/// Responder side: dispatch assignments, status advancement, availability and
/// live GPS reporting.
class ResponderProvider extends ChangeNotifier {
  ResponderProvider({
    required DispatchService dispatchService,
    required ResponderService responderService,
  })  : _dispatches = dispatchService,
        _responder = responderService;

  final DispatchService _dispatches;
  final ResponderService _responder;

  List<Dispatch> _assignments = [];
  bool _loading = false;
  bool _saving = false;
  String? _error;

  List<Dispatch> get assignments => _assignments;
  bool get loading => _loading;
  bool get saving => _saving;
  String? get error => _error;

  Future<void> refresh() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _assignments = await _dispatches.list();
    } on ApiException catch (e) {
      _error = e.message;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<Dispatch> updateStatus(int id, String status, {String? note}) async {
    _saving = true;
    notifyListeners();
    try {
      final updated = await _dispatches.update(id, status, note: note);
      final index = _assignments.indexWhere((d) => d.id == id);
      if (index >= 0) _assignments[index] = updated;
      return updated;
    } finally {
      _saving = false;
      notifyListeners();
    }
  }

  Future<ResponderProfile?> setAvailability(String status) async {
    try {
      return await _responder.setAvailability(status);
    } on ApiException catch (e) {
      _error = e.message;
      notifyListeners();
      return null;
    }
  }

  Future<ResponderProfile?> reportLocation({
    required double latitude,
    required double longitude,
  }) async {
    try {
      return await _responder.updateLocation(
        latitude: latitude,
        longitude: longitude,
      );
    } on ApiException catch (e) {
      _error = e.message;
      notifyListeners();
      return null;
    }
  }

  /// Current availability from the cached user profile, updated locally after
  /// each successful toggle so the UI reflects the choice immediately.
  String availabilityOf(User user) {
    final profile = user.volunteerResponder;
    return profile?.availabilityStatus ?? 'available';
  }
}
