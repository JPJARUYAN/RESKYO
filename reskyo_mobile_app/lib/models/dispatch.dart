import 'incident.dart';
import 'response_guidance.dart';

class Dispatch {
  final int id;
  final int incidentId;
  final int? volunteerResponderId;
  final String status;
  final DateTime? assignedAt;
  final DateTime? acknowledgedAt;
  final DateTime? completedAt;
  final Incident? incident;
  final String responderKind;
  final ResponseGuidance? guidance;

  Dispatch({
    required this.id,
    required this.incidentId,
    this.volunteerResponderId,
    required this.status,
    this.assignedAt,
    this.acknowledgedAt,
    this.completedAt,
    this.incident,
    this.responderKind = 'volunteer',
    this.guidance,
  });

  /// CDRRMO field responders are directed and cannot decline.
  bool get isOfficial => responderKind == 'cdrrmo';

  factory Dispatch.fromJson(Map<String, dynamic> json) => Dispatch(
        id: json['id'] as int,
        incidentId: json['incident_id'] as int,
        volunteerResponderId: json['volunteer_responder_id'] as int?,
        status: (json['status'] as String?) ?? 'assigned',
        assignedAt: json['assigned_at'] != null
            ? DateTime.tryParse(json['assigned_at'] as String)
            : null,
        acknowledgedAt: json['acknowledged_at'] != null
            ? DateTime.tryParse(json['acknowledged_at'] as String)
            : null,
        completedAt: json['completed_at'] != null
            ? DateTime.tryParse(json['completed_at'] as String)
            : null,
        incident: json['incident'] != null
            ? Incident.fromJson(json['incident'] as Map<String, dynamic>)
            : null,
        responderKind: ((json['volunteer_responder']
                    as Map<String, dynamic>?)?['responder_kind']
                as String?) ??
            'volunteer',
        guidance: json['guidance'] != null
            ? ResponseGuidance.fromJson(
                json['guidance'] as Map<String, dynamic>)
            : null,
      );
}

/// Responder-facing status update vocabulary (Phase 0) in lifecycle order.
class DispatchFlow {
  DispatchFlow._();

  /// Statuses the responder can advance through while working an incident.
  static const advanceOrder = [
    'en_route',
    'arrived_on_scene',
    'operation_ongoing',
    'incident_completed',
  ];

  static String nextAfter(String status) {
    final index = advanceOrder.indexOf(status);
    if (index >= 0 && index < advanceOrder.length - 1) {
      return advanceOrder[index + 1];
    }
    return status;
  }
}
