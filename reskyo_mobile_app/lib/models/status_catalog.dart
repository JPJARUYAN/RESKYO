/// Resident-facing and responder-facing status vocabularies from Phase 0,
/// with presentation (label + color) matching the Phase 4/5 dashboard.
library;

import 'package:flutter/material.dart';

import '../core/app_theme.dart';

class StatusCatalog {
  StatusCatalog._();

  static const residentStatuses = <String, ({String label, Color color})>{
    'pending_verification': (label: 'Pending Verification', color: RkColors.amber),
    'verified': (label: 'Verified', color: RkColors.amber),
    'dispatched': (label: 'Dispatched', color: RkColors.blue),
    'ongoing': (label: 'Ongoing', color: RkColors.teal),
    'resolved': (label: 'Resolved', color: RkColors.green),
    'duplicate': (label: 'Duplicate', color: RkColors.grey),
  };

  static const dispatchStatuses = <String, ({String label, Color color})>{
    'assigned': (label: 'Assigned', color: RkColors.amber),
    'accepted': (label: 'Accepted', color: RkColors.blue),
    'declined': (label: 'Declined', color: RkColors.grey),
    'en_route': (label: 'En Route', color: RkColors.purple),
    'arrived_on_scene': (label: 'Arrived on Scene', color: RkColors.teal),
    'operation_ongoing': (label: 'Operation Ongoing', color: RkColors.teal),
    'incident_completed': (label: 'Incident Completed', color: RkColors.green),
  };

  static const availabilityStatuses = <String, ({String label, Color color})>{
    'available': (label: 'Available', color: RkColors.green),
    'currently_responding': (label: 'Currently Responding', color: RkColors.amber),
    'unavailable': (label: 'Unavailable', color: RkColors.grey),
  };

  static ({String label, Color color}) resident(String status) =>
      residentStatuses[status] ??
      (label: status.replaceAll('_', ' '), color: RkColors.grey);

  static ({String label, Color color}) dispatch(String status) =>
      dispatchStatuses[status] ??
      (label: status.replaceAll('_', ' '), color: RkColors.grey);

  static ({String label, Color color}) availability(String status) =>
      availabilityStatuses[status] ??
      (label: status.replaceAll('_', ' '), color: RkColors.grey);
}
