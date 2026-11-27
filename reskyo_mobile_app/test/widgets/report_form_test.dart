import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:geolocator/geolocator.dart';
import 'package:provider/provider.dart';
import 'package:reskyo_mobile_app/core/api_client.dart';
import 'package:reskyo_mobile_app/core/api_exception.dart';
import 'package:reskyo_mobile_app/models/incident.dart';
import 'package:reskyo_mobile_app/models/pending_report.dart';
import 'package:reskyo_mobile_app/providers/lookup_provider.dart';
import 'package:reskyo_mobile_app/providers/resident_provider.dart';
import 'package:reskyo_mobile_app/services/geo_service.dart';
import 'package:reskyo_mobile_app/services/incident_service.dart';
import 'package:reskyo_mobile_app/services/lookup_service.dart';
import 'package:reskyo_mobile_app/services/offline_queue.dart';
import 'package:reskyo_mobile_app/services/offline_sync_service.dart';
import 'package:reskyo_mobile_app/services/photo_service.dart';
import 'package:reskyo_mobile_app/ui/resident/report_screen.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

final List<int> kTransparentPng = <int>[
  0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A, 0x00, 0x00, 0x00, 0x0D, //
  0x49, 0x48, 0x44, 0x52, 0x00, 0x00, 0x00, 0x01, 0x00, 0x00, 0x00, 0x01,
  0x08, 0x06, 0x00, 0x00, 0x00, 0x1F, 0x15, 0xC4, 0x89, 0x00, 0x00, 0x00,
  0x0A, 0x49, 0x44, 0x41, 0x54, 0x78, 0x9C, 0x63, 0x00, 0x01, 0x00, 0x00,
  0x05, 0x00, 0x01, 0x0D, 0x0A, 0x2D, 0xB4, 0x00, 0x00, 0x00, 0x00, 0x49,
  0x45, 0x4E, 0x44, 0xAE, 0x42, 0x60, 0x82,
];

class _FakeGeoService implements GeoService {
  @override
  Future<Position?> currentPosition() async => Position(
        latitude: 6.093,
        longitude: 125.174,
        timestamp: DateTime(2026, 8, 5),
        accuracy: 10,
        altitude: 0,
        altitudeAccuracy: 0,
        heading: 0,
        headingAccuracy: 0,
        speed: 0,
        speedAccuracy: 0,
      );
}

class _FakePhotoService implements PhotoService {
  final File _captured = () {
    final dir = Directory.systemTemp.createTempSync('reskyo_photo_test');
    final file = File('${dir.path}/captured.png');
    file.writeAsBytesSync(kTransparentPng, flush: true);
    return file;
  }();

  @override
  Future<String?> capture() async => _captured.path;

  @override
  Future<void> delete(String path) async {}
}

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

class _OfflineIncidentService extends IncidentService {
  _OfflineIncidentService() : super(ApiClient.instance);

  @override
  Future<Incident> create(PendingReport report) async {
    throw ApiException(statusCode: null, message: 'No connectivity');
  }

  @override
  Future<List<Incident>> list({int limit = 100}) async => [];
}

Future<void> selectType(WidgetTester tester, String name) async {
  await tester.ensureVisible(find.text(name));
  await tester.pump();
  await tester.tap(find.text(name));
  await tester.pump();
}

Future<void> tapSubmit(WidgetTester tester) async {
  await tester.ensureVisible(find.text('Submit report'));
  await tester.pump();
  await tester.tap(find.text('Submit report'));
  await tester.pump();
}

Future<void> pumpReportScreen(WidgetTester tester) async {
  final lookup = LookupProvider(lookupService: _FakeLookupService());
  await lookup.load();

  final resident = ResidentProvider(
    incidentService: _OfflineIncidentService(),
    syncService: OfflineSyncService(incidentService: _OfflineIncidentService()),
  );

  await tester.pumpWidget(
    MultiProvider(
      providers: [
        ChangeNotifierProvider.value(value: lookup),
        ChangeNotifierProvider.value(value: resident),
      ],
      child: const MaterialApp(
        home: Scaffold(body: ReportScreen()),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  setUpAll(() async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(
      Directory.systemTemp.createTempSync('reskyo_report_test').path,
    );
  });

  setUp(() {
    GeoService.debugOverride = _FakeGeoService();
    PhotoService.debugOverride = _FakePhotoService();
  });

  tearDown(() async {
    GeoService.debugOverride = null;
    PhotoService.debugOverride = null;
    await OfflineQueue.instance.clear();
  });

  testWidgets('submit without a type asks for an incident type', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await pumpReportScreen(tester);

    await tapSubmit(tester);

    expect(find.text('Choose an incident type.'), findsOneWidget);
  });

  testWidgets('submit without a description asks for one', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await pumpReportScreen(tester);
    await selectType(tester, 'Medical Emergency');

    await tapSubmit(tester);

    expect(
      find.text('Describe what is happening (at least 10 characters).'),
      findsOneWidget,
    );
  });

  testWidgets('submit without a photo asks for one', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await pumpReportScreen(tester);
    await selectType(tester, 'Fire');

    await tester.enterText(
      find.byType(TextFormField),
      'Patient collapsed in front of the market.',
    );
    await tapSubmit(tester);

    expect(find.text('Attach a photo of the situation.'), findsOneWidget);
  });

  testWidgets('a complete report is saved locally when offline', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    await pumpReportScreen(tester);

    // GPS captured by the fake.
    expect(find.textContaining('Location captured'), findsOneWidget);

    await selectType(tester, 'Fire');

    await tester.enterText(
      find.byType(TextFormField),
      'Fire spreading toward the residential block.',
    );

    // Attach the required photo. Real file I/O + image decode need the real
    // event loop, so run under runAsync instead of fake-async pumpAndSettle.
    await tester.ensureVisible(find.text('Take a photo'));
    await tester.pump();
    await tester.runAsync(() async {
      await tester.tap(find.text('Take a photo'));
      await tester.pump();
      await Future<void>.delayed(const Duration(milliseconds: 50));
      await tester.pump();
    });

    expect(find.text('Take a photo'), findsNothing);

    // Submit: the sqflite write and the offline network stub complete on the
    // real event loop, then the snackbar frame is pumped.
    await tester.runAsync(() async {
      await tapSubmit(tester);
      await Future<void>.delayed(const Duration(milliseconds: 200));
      await tester.pump();
    });

    expect(
      find.text("You're offline. Report saved - will send when you're back online."),
      findsOneWidget,
    );

    // The report actually landed in the local queue.
    final queued = await tester.runAsync<List<PendingReport>>(
      () async => await OfflineQueue.instance.all(),
    ) ?? const <PendingReport>[];
    expect(queued, hasLength(1));
    expect(queued.single.incidentTypeId, 2);
    expect(queued.single.description, 'Fire spreading toward the residential block.');
    expect(queued.single.state, 'pending');
  });
}
