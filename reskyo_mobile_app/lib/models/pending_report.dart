/// A report captured on-device that may not be on the server yet.
///
/// `state` mirrors the offline queue lifecycle:
///   pending - saved locally, waiting for connectivity
///   sending - currently being POSTed to /api/incidents
///   sms     - handed to the SMS gateway; still syncs when online
///   sent    - accepted by the server (server_incident_id set)
class PendingReport {
  final String clientReference;
  final int incidentTypeId;
  final int? barangayId;
  final String description;
  final String? photoPath;
  final double latitude;
  final double longitude;
  final DateTime reportedAt;
  final DateTime createdAt;
  final String state;
  final int? serverIncidentId;

  PendingReport({
    required this.clientReference,
    required this.incidentTypeId,
    this.barangayId,
    required this.description,
    this.photoPath,
    required this.latitude,
    required this.longitude,
    required this.reportedAt,
    required this.createdAt,
    this.state = 'pending',
    this.serverIncidentId,
  });

  bool get isSynced => state == 'sent';

  bool get isSmsFallback => state == 'sms';

  PendingReport copyWith({
    String? state,
    int? serverIncidentId,
  }) =>
      PendingReport(
        clientReference: clientReference,
        incidentTypeId: incidentTypeId,
        barangayId: barangayId,
        description: description,
        photoPath: photoPath,
        latitude: latitude,
        longitude: longitude,
        reportedAt: reportedAt,
        createdAt: createdAt,
        state: state ?? this.state,
        serverIncidentId: serverIncidentId ?? this.serverIncidentId,
      );

  Map<String, dynamic> toMap() => {
        'client_reference': clientReference,
        'incident_type_id': incidentTypeId,
        'barangay_id': barangayId,
        'description': description,
        'photo_path': photoPath,
        'latitude': latitude,
        'longitude': longitude,
        'reported_at': reportedAt.toIso8601String(),
        'created_at': createdAt.toIso8601String(),
        'state': state,
        'server_incident_id': serverIncidentId,
      };

  factory PendingReport.fromMap(Map<String, dynamic> map) => PendingReport(
        clientReference: map['client_reference'] as String,
        incidentTypeId: map['incident_type_id'] as int,
        barangayId: map['barangay_id'] as int?,
        description: map['description'] as String,
        photoPath: map['photo_path'] as String?,
        latitude: (map['latitude'] as num).toDouble(),
        longitude: (map['longitude'] as num).toDouble(),
        reportedAt: DateTime.tryParse(map['reported_at'] as String) ??
            DateTime.now(),
        createdAt: DateTime.tryParse(map['created_at'] as String) ??
            DateTime.now(),
        state: (map['state'] as String?) ?? 'pending',
        serverIncidentId: map['server_incident_id'] as int?,
      );
}
