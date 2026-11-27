import 'dart:io';

import 'package:flutter_test/flutter_test.dart';
import 'package:reskyo_mobile_app/models/pending_report.dart';
import 'package:reskyo_mobile_app/services/offline_queue.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

void main() {
  setUpAll(() async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await databaseFactory.setDatabasesPath(
      Directory.systemTemp.createTempSync('reskyo_queue_test').path,
    );
  });

  setUp(() async {
    await OfflineQueue.instance.clear();
  });

  PendingReport report(String ref, {int minute = 0}) => PendingReport(
        clientReference: ref,
        incidentTypeId: 1,
        description: 'Flooding along the national highway.',
        latitude: 6.093,
        longitude: 125.174,
        reportedAt: DateTime(2026, 8, 5, 10, minute),
        createdAt: DateTime(2026, 8, 5, 10, minute),
      );

  test('add persists a report and all() reads it back', () async {
    await OfflineQueue.instance.add(report('ref-1'));

    final all = await OfflineQueue.instance.all();
    expect(all, hasLength(1));
    expect(all.first.clientReference, 'ref-1');
    expect(all.first.state, 'pending');
    expect(all.first.isSynced, isFalse);
    expect(all.first.latitude, 6.093);
    expect(all.first.longitude, 125.174);
  });

  test('markSent records the server incident id', () async {
    await OfflineQueue.instance.add(report('ref-2'));
    await OfflineQueue.instance.markSent('ref-2', 42);

    final all = await OfflineQueue.instance.all();
    expect(all.single.state, 'sent');
    expect(all.single.serverIncidentId, 42);
    expect(all.single.isSynced, isTrue);
  });

  test('markSmsSent keeps the row queued for reconciliation', () async {
    await OfflineQueue.instance.add(report('ref-sms'));
    await OfflineQueue.instance.markSmsSent('ref-sms');

    final all = await OfflineQueue.instance.all();
    expect(all.single.state, 'sms');
    expect(all.single.isSmsFallback, isTrue);
    expect(all.single.isSynced, isFalse);
  });

  test('remove deletes a single report and keeps the rest', () async {
    await OfflineQueue.instance.add(report('ref-3'));
    await OfflineQueue.instance.add(report('ref-4', minute: 1));

    await OfflineQueue.instance.remove('ref-3');

    final all = await OfflineQueue.instance.all();
    expect(all.map((r) => r.clientReference), ['ref-4']);
  });

  test('adding the same client reference replaces the row', () async {
    await OfflineQueue.instance.add(report('ref-5'));
    await OfflineQueue.instance.add(
      PendingReport(
        clientReference: 'ref-5',
        incidentTypeId: 2,
        description: 'Updated description after a retry.',
        latitude: 6.1,
        longitude: 125.2,
        reportedAt: DateTime(2026, 8, 5, 11, 0),
        createdAt: DateTime(2026, 8, 5, 11, 0),
      ),
    );

    final all = await OfflineQueue.instance.all();
    expect(all, hasLength(1));
    expect(all.single.incidentTypeId, 2);
    expect(all.single.description, 'Updated description after a retry.');
  });

  test('clear empties the queue', () async {
    await OfflineQueue.instance.add(report('ref-6'));
    await OfflineQueue.instance.clear();

    expect(await OfflineQueue.instance.all(), isEmpty);
  });
}
