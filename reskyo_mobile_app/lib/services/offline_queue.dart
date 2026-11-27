import 'package:path/path.dart' as p;
import 'package:sqflite/sqflite.dart';

import '../models/pending_report.dart';

/// Local sqflite queue of reports captured offline. Written first so the
/// user gets instant "Saved, will send when you're back online" feedback,
/// then flushed by [OfflineSyncService] when connectivity returns.
class OfflineQueue {
  OfflineQueue._();

  static final OfflineQueue instance = OfflineQueue._();

  static const _dbName = 'reskyo_pending.db';
  static const _table = 'pending_reports';

  Database? _db;

  Future<Database> _open() async {
    if (_db != null) return _db!;
    final path = p.join(await getDatabasesPath(), _dbName);
    _db = await openDatabase(
      path,
      version: 1,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE $_table (
            client_reference TEXT PRIMARY KEY,
            incident_type_id INTEGER NOT NULL,
            barangay_id INTEGER,
            description TEXT NOT NULL,
            photo_path TEXT,
            latitude REAL NOT NULL,
            longitude REAL NOT NULL,
            reported_at TEXT NOT NULL,
            created_at TEXT NOT NULL,
            state TEXT NOT NULL DEFAULT 'pending',
            server_incident_id INTEGER
          )
        ''');
      },
    );
    return _db!;
  }

  Future<void> add(PendingReport report) async {
    final db = await _open();
    await db.insert(_table, report.toMap(),
        conflictAlgorithm: ConflictAlgorithm.replace);
  }

  Future<List<PendingReport>> all() async {
    final db = await _open();
    final rows = await db.query(_table, orderBy: 'created_at ASC');
    return rows.map(PendingReport.fromMap).toList();
  }

  Future<void> markPending(String clientReference) async {
    final db = await _open();
    await db.update(
      _table,
      {'state': 'pending'},
      where: 'client_reference = ?',
      whereArgs: [clientReference],
    );
  }

  Future<void> markSending(String clientReference) async {
    final db = await _open();
    await db.update(
      _table,
      {'state': 'sending'},
      where: 'client_reference = ?',
      whereArgs: [clientReference],
    );
  }

  Future<void> markSent(String clientReference, int serverIncidentId) async {
    final db = await _open();
    await db.update(
      _table,
      {'state': 'sent', 'server_incident_id': serverIncidentId},
      where: 'client_reference = ?',
      whereArgs: [clientReference],
    );
  }

  /// Marks a queued report as handed to the SMS gateway. It stays in the
  /// queue so a later online sync still reconciles with the same incident
  /// through its client reference.
  Future<void> markSmsSent(String clientReference) async {
    final db = await _open();
    await db.update(
      _table,
      {'state': 'sms'},
      where: 'client_reference = ?',
      whereArgs: [clientReference],
    );
  }

  Future<void> remove(String clientReference) async {
    final db = await _open();
    await db.delete(
      _table,
      where: 'client_reference = ?',
      whereArgs: [clientReference],
    );
  }

  Future<void> clear() async {
    final db = await _open();
    await db.delete(_table);
  }
}
