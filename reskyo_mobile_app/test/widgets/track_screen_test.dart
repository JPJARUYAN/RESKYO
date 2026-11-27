import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:reskyo_mobile_app/core/api_client.dart';
import 'package:reskyo_mobile_app/models/incident.dart';
import 'package:reskyo_mobile_app/models/pending_report.dart';
import 'package:reskyo_mobile_app/providers/lookup_provider.dart';
import 'package:reskyo_mobile_app/providers/resident_provider.dart';
import 'package:reskyo_mobile_app/services/incident_service.dart';
import 'package:reskyo_mobile_app/services/lookup_service.dart';
import 'package:reskyo_mobile_app/services/offline_queue.dart';
import 'package:reskyo_mobile_app/services/offline_sync_service.dart';
import 'package:reskyo_mobile_app/ui/resident/track_screen.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

class _FakeLookupService extends LookupService {
  _FakeLookupService() : super(ApiClient.instance);

  @override
  Future<List<IncidentType>> incidentTypes() async => [
        IncidentType(id: 1, name: 'Medical Emergency', slug: 'medical_emergency'),
        IncidentType(id: 2, name: 'Fire', slug: 'fire'),
      ];

  @override
  Future<List<Barangay>> barangays() async => [
        Barangay(id: 1, name: 'Digos Proper'),
      ];
}

class _FakeIncidentService extends IncidentService {
  _FakeIncidentService(this._incidents) : super(ApiClient.instance);

  final List<Incident> _incidents;

  @override
  Future<List<Incident>> list({int limit = 100}) async => List.of(_incidents);

  @override
  Future<Incident> show(int id) async =>
      _incidents.firstWhere((i) => i.id == id);
}

Incident incident({required int id, required int typeId, required String status}) =>
    Incident(
      id: id,
      incidentTypeId: typeId,
      status: status,
      reportedAt: DateTime(2026, 8, 5, 10, 0),
      createdAt: DateTime(2026, 8, 5, 10, 0),
    );

PendingReport pendingReport(String ref,
        {required int typeId, required String state}) =>
    PendingReport(
      clientReference: ref,
      incidentTypeId: typeId,
      description: 'Vehicle accident near the plaza.',
      latitude: 6.093,
      longitude: 125.174,
      reportedAt: DateTime(2026, 8, 5, 10, 0),
      createdAt: DateTime(2026, 8, 5, 10, 0),
      state: state,
    );

Future<void> pumpTrackScreen(
  WidgetTester tester,
  List<Incident> incidents,
) async {
  final lookup = LookupProvider(lookupService: _FakeLookupService());
  await lookup.load();

  final incidentsService = _FakeIncidentService(incidents);
  final resident = ResidentProvider(
    incidentService: incidentsService,
    syncService: OfflineSyncService(incidentService: incidentsService),
  );
  await resident.refresh();

  await tester.pumpWidget(
    MultiProvider(
      providers: [
        ChangeNotifierProvider.value(value: lookup),
        ChangeNotifierProvider.value(value: resident),
      ],
      child: const MaterialApp(
        home: Scaffold(body: TrackScreen()),
      ),
    ),
  );

  // TrackScreen reads the sqflite queue in initState; that I/O completes on
  // the real event loop, so give it a moment outside the fake-async zone and
  // then rebuild with the loaded pending rows.
  await tester.runAsync(() async {
    await Future<void>.delayed(const Duration(milliseconds: 100));
  });
  await tester.pump();
}

void main() {
  setUpAll(() async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(
      Directory.systemTemp.createTempSync('reskyo_track_test').path,
    );
  });

  setUp(() async {
    await OfflineQueue.instance.clear();
  });

  tearDown(() async {
    await OfflineQueue.instance.clear();
  });

  testWidgets('shows submitted reports with their current status', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await pumpTrackScreen(tester, [
      incident(id: 1, typeId: 1, status: 'pending_verification'),
      incident(id: 2, typeId: 2, status: 'dispatched'),
      incident(id: 3, typeId: 1, status: 'resolved'),
    ]);

    expect(find.text('My reports'), findsOneWidget);
    expect(find.text('Medical Emergency'), findsNWidgets(2));
    expect(find.text('Fire'), findsOneWidget);
    expect(find.text('Pending Verification'), findsOneWidget);
    expect(find.text('Dispatched'), findsOneWidget);
    expect(find.text('Resolved'), findsOneWidget);
  });

  testWidgets('shows an empty state when there are no reports', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await pumpTrackScreen(tester, []);

    expect(find.text('No reports yet'), findsOneWidget);
    expect(
      find.text(
        'Reports you submit will appear here so you can track their status.',
      ),
      findsOneWidget,
    );
  });

  testWidgets('shows locally saved reports waiting to send when offline',
      (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    // Two reports saved offline: one waiting, one mid-sync.
    await tester.runAsync(() async {
      await OfflineQueue.instance.add(
        pendingReport('track-pending-1', typeId: 1, state: 'pending'),
      );
      await OfflineQueue.instance.add(
        pendingReport('track-sending-1', typeId: 2, state: 'sending'),
      );
    });

    await pumpTrackScreen(tester, []);

    expect(find.text('Saving to send (2)'), findsOneWidget);
    expect(
      find.text('Saved on your device - will send when back online'),
      findsOneWidget,
    );
    expect(find.text('Sending to the CDRRMO…'), findsOneWidget);
    expect(find.text('Pending'), findsOneWidget);
    expect(find.byType(CircularProgressIndicator), findsOneWidget);
    expect(find.text('No reports yet'), findsNothing);
  });
}
