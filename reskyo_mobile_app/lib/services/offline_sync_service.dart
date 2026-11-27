import 'dart:async';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart';

import '../core/api_exception.dart';
import 'incident_service.dart';
import 'offline_queue.dart';
import 'photo_service.dart';

/// Watches connectivity and flushes the offline queue to the API.
/// Also used on app start and after every report submission.
class OfflineSyncService extends ChangeNotifier {
  OfflineSyncService({required IncidentService incidentService})
      : _incidentService = incidentService;

  final IncidentService _incidentService;
  final OfflineQueue _queue = OfflineQueue.instance;
  final PhotoService _photos = PhotoService.instance;

  StreamSubscription<List<ConnectivityResult>>? _sub;
  bool _started = false;
  bool _syncing = false;
  int _pending = 0;

  bool get syncing => _syncing;
  int get pendingCount => _pending;

  /// Begins watching connectivity. No-op when already started.
  void start() {
    if (_started) return;
    _started = true;

    _sub = Connectivity().onConnectivityChanged.listen((results) {
      final online = results.any((r) =>
          r == ConnectivityResult.mobile || r == ConnectivityResult.wifi);
      if (online) sync();
    });

    refreshPendingCount();
  }

  Future<void> refreshPendingCount() async {
    final all = await _queue.all();
    _pending = all.where((r) => r.state != 'sent').length;
    notifyListeners();
  }

  /// Attempts to flush every non-sent report. Returns the number newly synced.
  Future<int> sync() async {
    if (_syncing) return 0;
    _syncing = true;
    notifyListeners();
    try {
      final reports = await _queue.all();
      var synced = 0;
      for (final report in reports) {
        if (report.state == 'sent') continue;
        try {
          await _queue.markSending(report.clientReference);
          final incident = await _incidentService.create(report);
          await _queue.markSent(report.clientReference, incident.id);
          if (report.photoPath != null) _photos.delete(report.photoPath!);
          synced++;
        } on ApiException catch (e) {
          // Transient (offline / 5xx): revert to pending so the UI keeps
          // showing it queued, then stop - the next connectivity event retries.
          await _queue.markPending(report.clientReference);
          if (e.statusCode == null || e.statusCode! >= 500) break;
          // Permanent rejection (4xx): the report stays pending so it remains
          // visible in the UI, and keep trying the remaining reports.
        }
      }
      await refreshPendingCount();
      return synced;
    } finally {
      _syncing = false;
      notifyListeners();
    }
  }

  @override
  void dispose() {
    _sub?.cancel();
    super.dispose();
  }
}
