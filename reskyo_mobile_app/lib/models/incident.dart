class IncidentType {
  final int id;
  final String name;
  final String slug;
  final String? description;

  IncidentType({
    required this.id,
    required this.name,
    required this.slug,
    this.description,
  });

  factory IncidentType.fromJson(Map<String, dynamic> json) => IncidentType(
        id: json['id'] as int,
        name: json['name'] as String,
        slug: (json['slug'] as String?) ?? 'other',
        description: json['description'] as String?,
      );
}

class Barangay {
  final int id;
  final String name;
  final double? latitude;
  final double? longitude;
  final List<List<double>>? polygon;

  Barangay({
    required this.id,
    required this.name,
    this.latitude,
    this.longitude,
    this.polygon,
  });

  factory Barangay.fromJson(Map<String, dynamic> json) => Barangay(
        id: json['id'] as int,
        name: json['name'] as String,
        latitude: (json['latitude'] as num?)?.toDouble(),
        longitude: (json['longitude'] as num?)?.toDouble(),
        polygon: (json['polygon'] as List?)
            ?.map((p) => (p as List)
                .map((v) => (v as num).toDouble())
                .toList())
            .toList(),
      );
}

class IncidentUpdate {
  final int id;
  final String eventType;
  final String? message;
  final String? actorRole;
  final DateTime? createdAt;

  IncidentUpdate({
    required this.id,
    required this.eventType,
    this.message,
    this.actorRole,
    this.createdAt,
  });

  factory IncidentUpdate.fromJson(Map<String, dynamic> json) => IncidentUpdate(
        id: json['id'] as int,
        eventType: json['event_type'] as String,
        message: json['message'] as String?,
        actorRole: json['actor_role'] as String?,
        createdAt: json['created_at'] != null
            ? DateTime.tryParse(json['created_at'] as String)
            : null,
      );
}

class Incident {
  final int id;
  final String? clientReference;
  final int? incidentTypeId;
  final IncidentType? incidentType;
  final Barangay? barangay;
  final String? description;
  final String? photo;
  final double? latitude;
  final double? longitude;
  final String status;
  final DateTime? reportedAt;
  final DateTime? createdAt;
  final List<IncidentUpdate> updates;

  Incident({
    required this.id,
    this.clientReference,
    this.incidentTypeId,
    this.incidentType,
    this.barangay,
    this.description,
    this.photo,
    this.latitude,
    this.longitude,
    required this.status,
    this.reportedAt,
    this.createdAt,
    this.updates = const [],
  });

  factory Incident.fromJson(Map<String, dynamic> json) => Incident(
        id: json['id'] as int,
        clientReference: json['client_reference'] as String?,
        incidentTypeId: json['incident_type_id'] as int?,
        incidentType: json['incident_type'] != null
            ? IncidentType.fromJson(json['incident_type'] as Map<String, dynamic>)
            : null,
        barangay: json['barangay'] != null
            ? Barangay.fromJson(json['barangay'] as Map<String, dynamic>)
            : null,
        description: json['description'] as String?,
        photo: json['photo'] as String?,
        latitude: (json['latitude'] as num?)?.toDouble(),
        longitude: (json['longitude'] as num?)?.toDouble(),
        status: (json['status'] as String?) ?? 'pending_verification',
        reportedAt: json['reported_at'] != null
            ? DateTime.tryParse(json['reported_at'] as String)
            : null,
        createdAt: json['created_at'] != null
            ? DateTime.tryParse(json['created_at'] as String)
            : null,
        updates: (json['incident_updates'] as List?)
                ?.map((e) => IncidentUpdate.fromJson(e as Map<String, dynamic>))
                .toList() ??
            const [],
      );
}
