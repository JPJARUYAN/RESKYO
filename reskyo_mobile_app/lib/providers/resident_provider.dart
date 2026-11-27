import 'package:flutter/foundation.dart';

import '../core/api_exception.dart';
import '../models/incident.dart';
import '../models/pending_report.dart';
import '../services/incident_service.dart';
import '../services/offline_queue.dart';
import '../services/offline_sync_service.dart';

/// Resident side: server incidents ("track my reports") plus the local
/// pending queue, and submission that always writes locally first.
class ResidentProvider extends ChangeNotifier {
  ResidentProvider({
    required IncidentService incidentService,
    required OfflineSyncService syncService,
  })  : _incidents = incidentService,
        _sync = syncService;

  final IncidentService _incidents;
  final OfflineSyncService _sync;

  List<Incident> _reports = [];
  bool _loading = false;
  String? _error;

  List<Incident> get reports => _reports;
  bool get loading => _loading;
  String? get error => _error;
  int get pendingCount => _sync.pendingCount;
  bool get syncing => _sync.syncing;

  Future<void> refresh() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _reports = await _incidents.list();
    } on ApiException catch (e) {
      _error = e.message;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  /// Persists locally, then opportunistically flushes. Returns the number of
  /// reports actually synced to the server (0 when offline).
  Future<int> submit(PendingReport report) async {
    await OfflineQueue.instance.add(report);
    await _sync.refreshPendingCount();
    final synced = await _sync.sync();
    if (synced > 0) await refresh();
    return synced;
  }

  Future<Incident> details(int id) => _incidents.show(id);

  /// Re-reads the local queue so pending counters reflect an SMS hand-off.
  Future<void> refreshPending() => _sync.refreshPendingCount();
}
