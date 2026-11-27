import 'package:flutter_test/flutter_test.dart';
import 'package:reskyo_mobile_app/models/dispatch.dart';
import 'package:reskyo_mobile_app/models/pending_report.dart';

void main() {
  group('DispatchFlow.nextAfter', () {
    test('walks the responder lifecycle in order', () {
      expect(DispatchFlow.nextAfter('en_route'), 'arrived_on_scene');
      expect(DispatchFlow.nextAfter('arrived_on_scene'), 'operation_ongoing');
      expect(DispatchFlow.nextAfter('operation_ongoing'), 'incident_completed');
    });

    test('terminal statuses are stable', () {
      expect(DispatchFlow.nextAfter('incident_completed'), 'incident_completed');
      expect(DispatchFlow.nextAfter('declined'), 'declined');
    });
  });

  group('PendingReport', () {
    test('toMap/fromMap round-trip preserves every field', () {
      final original = PendingReport(
        clientReference: 'c9c9c9c9-0000-4000-8000-000000000001',
        incidentTypeId: 3,
        barangayId: 7,
        description: 'Gas leak behind the terminal.',
        photoPath: '/pending_photos/123.jpg',
        latitude: 6.1123,
        longitude: 125.1892,
        reportedAt: DateTime(2026, 8, 5, 9, 30),
        createdAt: DateTime(2026, 8, 5, 9, 31),
        state: 'sent',
        serverIncidentId: 55,
      );

      final restored = PendingReport.fromMap(original.toMap());

      expect(restored.clientReference, original.clientReference);
      expect(restored.incidentTypeId, original.incidentTypeId);
      expect(restored.barangayId, original.barangayId);
      expect(restored.description, original.description);
      expect(restored.photoPath, original.photoPath);
      expect(restored.latitude, original.latitude);
      expect(restored.longitude, original.longitude);
      expect(restored.reportedAt, original.reportedAt);
      expect(restored.createdAt, original.createdAt);
      expect(restored.state, 'sent');
      expect(restored.serverIncidentId, 55);
      expect(restored.isSynced, isTrue);
    });

    test('copyWith overrides state and server id only', () {
      final base = PendingReport(
        clientReference: 'x',
        incidentTypeId: 1,
        description: 'desc',
        latitude: 0,
        longitude: 0,
        reportedAt: DateTime(2026, 1, 1),
        createdAt: DateTime(2026, 1, 1),
      );

      final sent = base.copyWith(state: 'sent', serverIncidentId: 9);

      expect(sent.state, 'sent');
      expect(sent.serverIncidentId, 9);
      expect(sent.clientReference, 'x');
    });
  });

  group('Dispatch.fromJson', () {
    test('parses a full dispatch payload', () {
      final dispatch = Dispatch.fromJson({
        'id': 12,
        'incident_id': 34,
        'volunteer_responder_id': 5,
        'status': 'accepted',
        'assigned_at': '2026-08-05T08:00:00.000000Z',
        'acknowledged_at': '2026-08-05T08:05:00.000000Z',
        'completed_at': null,
        'incident': {
          'id': 34,
          'status': 'dispatched',
          'incident_type': {
            'id': 1,
            'name': 'Fire',
            'slug': 'fire',
          },
          'latitude': 6.093,
          'longitude': 125.174,
        },
      });

      expect(dispatch.id, 12);
      expect(dispatch.incidentId, 34);
      expect(dispatch.status, 'accepted');
      expect(dispatch.acknowledgedAt, isNotNull);
      expect(dispatch.completedAt, isNull);
      expect(dispatch.incident?.incidentType?.name, 'Fire');
      expect(dispatch.incident?.latitude, 6.093);
    });
  });
}
