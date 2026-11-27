import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:reskyo_mobile_app/core/api_client.dart';
import 'package:reskyo_mobile_app/core/api_exception.dart';
import 'package:reskyo_mobile_app/models/incident.dart';
import 'package:reskyo_mobile_app/models/pending_report.dart';
import 'package:reskyo_mobile_app/services/incident_service.dart';
import 'package:reskyo_mobile_app/services/offline_queue.dart';
import 'package:reskyo_mobile_app/services/offline_sync_service.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

class _FakeIncidentService extends IncidentService {
  _FakeIncidentService() : super(ApiClient.instance);

  bool online = false;
  bool rejectWith422 = false;
  final Map<String, int> created = {};
  int _nextId = 100;

  @override
  Future<Incident> create(PendingReport report) async {
    if (rejectWith422) {
      throw ApiException(statusCode: 422, message: 'Validation failed.');
    }
    if (!online) {
      throw ApiException(statusCode: null, message: 'No connectivity');
    }
    final id = _nextId++;
    created[report.clientReference] = id;
    return Incident(id: id, status: 'pending_verification');
  }
}

PendingReport report(String ref, {int minute = 0}) => PendingReport(
      clientReference: ref,
      incidentTypeId: 1,
      description: 'Vehicular accident near the plaza.',
      latitude: 6.093,
      longitude: 125.174,
      reportedAt: DateTime(2026, 8, 5, 10, minute),
      createdAt: DateTime(2026, 8, 5, 10, minute),
    );

void main() {
  setUpAll(() async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(
      Directory.systemTemp.createTempSync('reskyo_sync_test').path,
    );
  });

  setUp(() async {
    await OfflineQueue.instance.clear();
  });

  test('while offline a report stays queued and nothing is synced', () async {
    final incident = _FakeIncidentService(); // offline by default
    final service = OfflineSyncService(incidentService: incident);

    await OfflineQueue.instance.add(report('offline-1'));
    await service.refreshPendingCount();
    expect(service.pendingCount, 1);

    final synced = await service.sync();
    expect(synced, 0);
    expect(incident.created, isEmpty);

    final queued = await OfflineQueue.instance.all();
    expect(queued.single.state, 'pending');
  });

  test('reconnecting flushes the queued report to the server', () async {
    final incident = _FakeIncidentService();
    final service = OfflineSyncService(incidentService: incident);

    await OfflineQueue.instance.add(report('online-1'));

    // Still offline -> nothing flushed.
    expect(await service.sync(), 0);

    // Connectivity returns -> flush succeeds.
    incident.online = true;
    final synced = await service.sync();

    expect(synced, 1);
    expect(incident.created, contains('online-1'));
    await service.refreshPendingCount();
    expect(service.pendingCount, 0);

    final queued = await OfflineQueue.instance.all();
    expect(queued.single.state, 'sent');
    expect(queued.single.serverIncidentId, incident.created['online-1']);
  });

  test('a sent report is never flushed twice', () async {
    final incident = _FakeIncidentService()..online = true;
    final service = OfflineSyncService(incidentService: incident);

    await OfflineQueue.instance.add(report('twice-1'));
    expect(await service.sync(), 1);
    expect(await service.sync(), 0);
    expect(incident.created, hasLength(1));
  });

  test('a permanent 4xx rejection keeps the report visible in the UI', () async {
    final incident = _FakeIncidentService()..rejectWith422 = true;
    final service = OfflineSyncService(incidentService: incident);

    await OfflineQueue.instance.add(report('bad-1'));
    final synced = await service.sync();

    expect(synced, 0);
    await service.refreshPendingCount();
    expect(service.pendingCount, 1);
    expect((await OfflineQueue.instance.all()).single.state, 'pending');
  });
}
