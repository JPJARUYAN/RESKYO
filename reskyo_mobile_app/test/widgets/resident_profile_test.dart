import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:reskyo_mobile_app/core/api_client.dart';
import 'package:reskyo_mobile_app/models/incident.dart';
import 'package:reskyo_mobile_app/models/user.dart';
import 'package:reskyo_mobile_app/providers/lookup_provider.dart';
import 'package:reskyo_mobile_app/providers/resident_provider.dart';
import 'package:reskyo_mobile_app/providers/session_provider.dart';
import 'package:reskyo_mobile_app/services/auth_service.dart';
import 'package:reskyo_mobile_app/services/fcm_service.dart';
import 'package:reskyo_mobile_app/services/incident_service.dart';
import 'package:reskyo_mobile_app/services/lookup_service.dart';
import 'package:reskyo_mobile_app/services/offline_sync_service.dart';
import 'package:reskyo_mobile_app/ui/resident/profile_screen.dart';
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
}

class _FakeSessionProvider extends SessionProvider {
  _FakeSessionProvider(this._user)
      : super(
          authService: AuthService(ApiClient.instance),
          fcmService: FcmService.instance,
        );

  final User _user;
  bool loggedOut = false;

  @override
  User? get user => _user;

  @override
  Future<void> logout() async {
    loggedOut = true;
  }
}

Incident incident({required int id, required String status}) => Incident(
      id: id,
      incidentTypeId: 1,
      status: status,
      reportedAt: DateTime(2026, 8, 5, 10, 0),
      createdAt: DateTime(2026, 8, 5, 10, 0),
    );

Future<void> pumpProfileScreen(WidgetTester tester, SessionProvider session) async {
  final lookup = LookupProvider(lookupService: _FakeLookupService());
  await lookup.load();

  final incidentsService = _FakeIncidentService([
    incident(id: 1, status: 'dispatched'),
    incident(id: 2, status: 'ongoing'),
    incident(id: 3, status: 'pending_verification'),
    incident(id: 4, status: 'pending_verification'),
    incident(id: 5, status: 'resolved'),
  ]);
  final resident = ResidentProvider(
    incidentService: incidentsService,
    syncService: OfflineSyncService(incidentService: incidentsService),
  );
  await resident.refresh();

  await tester.pumpWidget(
    MultiProvider(
      providers: [
        ChangeNotifierProvider.value(value: session),
        ChangeNotifierProvider.value(value: lookup),
        ChangeNotifierProvider.value(value: resident),
      ],
      child: const MaterialApp(
        home: Scaffold(body: ProfileScreen()),
      ),
    ),
  );
  await tester.pump();
}

void main() {
  setUpAll(() async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(
      Directory.systemTemp.createTempSync('reskyo_profile_test').path,
    );
  });

  testWidgets('shows account info and reporting stats', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final session = _FakeSessionProvider(User(
      id: 1,
      name: 'Demo Resident',
      email: 'resident@reskyo.test',
      role: 'resident',
      resident: ResidentProfile(
        barangayId: 1,
        phone: '09171834560',
        address: 'Poblacion, Digos',
      ),
    ));

    await pumpProfileScreen(tester, session);

    expect(find.text('Demo Resident'), findsNWidgets(2));
    expect(find.text('resident@reskyo.test'), findsNWidgets(2));
    expect(find.text('Resident'), findsNWidgets(2));
    expect(find.text('Digos Proper'), findsNWidgets(2));

    expect(find.text('My activity'), findsOneWidget);
    expect(find.text('Active'), findsOneWidget);
    expect(find.text('Pending'), findsOneWidget);
    expect(find.text('Resolved'), findsOneWidget);
    expect(find.text('2'), findsNWidgets(2));

    expect(find.text('Account'), findsOneWidget);
    expect(find.text('Name'), findsOneWidget);
    expect(find.text('Email'), findsOneWidget);
    expect(find.text('Role'), findsOneWidget);
    expect(find.text('Barangay'), findsOneWidget);
    expect(find.text('Phone'), findsOneWidget);
    expect(find.text('Address'), findsOneWidget);
    expect(find.text('Poblacion, Digos'), findsOneWidget);
  });
  testWidgets('logs out after confirming the dialog', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final session = _FakeSessionProvider(User(
      id: 1,
      name: 'Demo Resident',
      email: 'resident@reskyo.test',
      role: 'resident',
    ));

    await pumpProfileScreen(tester, session);

    await tester.tap(find.text('Log out'));
    await tester.pumpAndSettle();

    expect(find.text('Log out of RESKYO?'), findsOneWidget);
    expect(find.text('Cancel'), findsOneWidget);

    await tester.tap(find.widgetWithText(FilledButton, 'Log out'));
    await tester.pumpAndSettle();

    expect(session.loggedOut, isTrue);
  });

  testWidgets('cancel keeps the session alive', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final session = _FakeSessionProvider(User(
      id: 1,
      name: 'Demo Resident',
      email: 'resident@reskyo.test',
      role: 'resident',
    ));

    await pumpProfileScreen(tester, session);

    await tester.tap(find.text('Log out'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Cancel'));
    await tester.pumpAndSettle();

    expect(session.loggedOut, isFalse);
    expect(find.text('Log out of RESKYO?'), findsNothing);
  });
}
