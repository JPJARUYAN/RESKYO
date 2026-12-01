import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';
import 'package:reskyo_mobile_app/core/api_client.dart';
import 'package:reskyo_mobile_app/models/dispatch.dart';
import 'package:reskyo_mobile_app/models/incident.dart';
import 'package:reskyo_mobile_app/models/response_guidance.dart';
import 'package:reskyo_mobile_app/models/user.dart';
import 'package:reskyo_mobile_app/providers/responder_provider.dart';
import 'package:reskyo_mobile_app/services/dispatch_service.dart';
import 'package:reskyo_mobile_app/services/responder_service.dart';
import 'package:reskyo_mobile_app/ui/responder/dispatch_detail_screen.dart';

class _FakeDispatchService extends DispatchService {
  _FakeDispatchService(this._dispatches) : super(ApiClient.instance);

  final List<Dispatch> _dispatches;
  final List<String> updates = [];

  @override
  Future<List<Dispatch>> list({int limit = 100}) async => List.of(_dispatches);

  @override
  Future<Dispatch> update(int id, String status, {String? note}) async {
    updates.add(status);
    final index = _dispatches.indexWhere((d) => d.id == id);
    final current = _dispatches[index];
    final updated = Dispatch(
      id: current.id,
      incidentId: current.incidentId,
      volunteerResponderId: current.volunteerResponderId,
      status: status,
      assignedAt: current.assignedAt,
      acknowledgedAt: current.acknowledgedAt,
      completedAt: status == 'declined' ? DateTime.now() : current.completedAt,
      incident: current.incident,
      responderKind: current.responderKind,
      guidance: current.guidance,
    );
    _dispatches[index] = updated;
    return updated;
  }
}

class _FakeResponderService extends ResponderService {
  _FakeResponderService() : super(ApiClient.instance);

  @override
  Future<ResponderProfile> updateLocation({
    required double latitude,
    required double longitude,
    DateTime? capturedAt,
  }) async {
    return ResponderProfile(
      currentLatitude: latitude,
      currentLongitude: longitude,
      isApproved: true,
    );
  }
}

Dispatch assignedDispatch() => Dispatch(
      id: 1,
      incidentId: 10,
      status: 'assigned',
      assignedAt: DateTime(2026, 8, 5, 8, 0),
      incident: Incident(
        id: 10,
        incidentTypeId: 1,
        incidentType: IncidentType(
          id: 1,
          name: 'Medical Emergency',
          slug: 'medical_emergency',
        ),
        status: 'dispatched',
        description: 'Patient collapsed at the market.',
        latitude: 6.093,
        longitude: 125.174,
      ),
    );

Dispatch guidedDispatch() => Dispatch(
      id: 1,
      incidentId: 10,
      status: 'assigned',
      assignedAt: DateTime(2026, 8, 5, 8, 0),
      incident: assignedDispatch().incident,
      guidance: const ResponseGuidance(
        type: 'fire',
        label: 'Fire',
        equipment: [
          'Fire extinguisher',
          'Radio and charged phone',
          'Gloves',
        ],
        safety: ['Approach from upwind and check for occupants.'],
        aiNotes: 'Smoke on the second floor; the stairwell is narrow.',
        aiProvider: 'heuristic',
      ),
    );

Future<void> pumpDetail(
  WidgetTester tester,
  ResponderProvider provider,
) async {  await tester.pumpWidget(
    ChangeNotifierProvider.value(
      value: provider,
      child: const MaterialApp(
        home: DispatchDetailScreen(dispatchId: 1),
      ),
    ),
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('assigned dispatch offers accept and decline', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final service = _FakeDispatchService([assignedDispatch()]);
    final provider = ResponderProvider(
      dispatchService: service,
      responderService: _FakeResponderService(),
    );
    await provider.refresh();

    await pumpDetail(tester, provider);

    expect(find.text('Accept'), findsOneWidget);
    expect(find.text('Decline'), findsOneWidget);
    expect(find.text('Medical Emergency'), findsWidgets);
  });

  testWidgets('accept advances the flow and offers en route', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final service = _FakeDispatchService([assignedDispatch()]);
    final provider = ResponderProvider(
      dispatchService: service,
      responderService: _FakeResponderService(),
    );
    await provider.refresh();

    await pumpDetail(tester, provider);

    await tester.tap(find.text('Accept'));
    await tester.pumpAndSettle();

    expect(service.updates, ['accepted', 'en_route']);
    expect(find.text('Status updated to en route.'), findsOneWidget);
    expect(find.textContaining('Driving to scene'), findsOneWidget);
    expect(find.text('Accept'), findsNothing);
  });

  testWidgets('decline records the decision and disables further actions', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final service = _FakeDispatchService([assignedDispatch()]);
    final provider = ResponderProvider(
      dispatchService: service,
      responderService: _FakeResponderService(),
    );
    await provider.refresh();

    await pumpDetail(tester, provider);

    await tester.tap(find.text('Decline'));
    await tester.pumpAndSettle();

    expect(service.updates, ['declined']);
    expect(find.text('Status updated to declined.'), findsOneWidget);
    expect(
      find.text('You declined this dispatch. Another responder may pick it up.'),
      findsOneWidget,
    );
    expect(find.text('Accept'), findsNothing);
  });

  testWidgets('official responder acknowledges instead of accepting or declining', (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final dispatch = Dispatch(
      id: 1,
      incidentId: 10,
      status: 'assigned',
      responderKind: 'cdrrmo',
      assignedAt: DateTime(2026, 8, 5, 8, 0),
      incident: assignedDispatch().incident,
    );

    final service = _FakeDispatchService([dispatch]);
    final provider = ResponderProvider(
      dispatchService: service,
      responderService: _FakeResponderService(),
    );
    await provider.refresh();

    await pumpDetail(tester, provider);

    expect(find.text('Acknowledge assignment'), findsOneWidget);
    expect(find.text('Decline'), findsNothing);
    expect(find.text('Accept'), findsNothing);

    await tester.tap(find.text('Acknowledge assignment'));
    await tester.pumpAndSettle();

    expect(service.updates, ['accepted', 'en_route']);
  });

  testWidgets('guidance card shows the kit, safety reminders and AI scene note',
      (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final service = _FakeDispatchService([guidedDispatch()]);
    final provider = ResponderProvider(
      dispatchService: service,
      responderService: _FakeResponderService(),
    );
    await provider.refresh();

    await pumpDetail(tester, provider);

    expect(find.byKey(const Key('guidance-card')), findsOneWidget);
    expect(find.text('What to bring'), findsOneWidget);
    expect(find.text('Fire extinguisher'), findsOneWidget);
    expect(find.text('Radio and charged phone'), findsOneWidget);
    expect(find.text('Safety reminders'), findsOneWidget);
    expect(find.text('AI scene note'), findsOneWidget);
    expect(find.text('Local model'), findsOneWidget);
    expect(
      find.text('Smoke on the second floor; the stairwell is narrow.'),
      findsOneWidget,
    );

    await tester.tap(find.byKey(const Key('guidance-item-0')));
    await tester.pump();

    final tile = tester.widget<CheckboxListTile>(
      find.byKey(const Key('guidance-item-0')),
    );
    expect(tile.value, isTrue);
  });

  testWidgets('no guidance card when the dispatch has no guidance',
      (tester) async {
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final service = _FakeDispatchService([assignedDispatch()]);
    final provider = ResponderProvider(
      dispatchService: service,
      responderService: _FakeResponderService(),
    );
    await provider.refresh();

    await pumpDetail(tester, provider);

    expect(find.byKey(const Key('guidance-card')), findsNothing);
    expect(find.text('What to bring'), findsNothing);
  });
}
