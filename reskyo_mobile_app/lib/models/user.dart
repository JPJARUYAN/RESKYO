import 'dart:convert';

class User {
  final int id;
  final String name;
  final String email;
  final String role;
  final bool isActive;
  final ResidentProfile? resident;
  final ResponderProfile? volunteerResponder;

  User({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    this.isActive = true,
    this.resident,
    this.volunteerResponder,
  });

  bool get isResident => role == 'resident';
  bool get isVolunteerResponder => role == 'volunteer_responder';
  bool get isCdrrmoResponder => role == 'cdrrmo_responder';

  /// Both community volunteers and CDRRMO field responders use the responder
  /// shell (Chapter II 2.5.1).
  bool get isResponder => isVolunteerResponder || isCdrrmoResponder;
  bool get isCdrrmo => role == 'cdrrmo_personnel';

  /// CDRRMO field personnel are directed rather than offered a dispatch.
  bool get isOfficialResponder => isCdrrmoResponder;

  /// Volunteers start pending and only gain responder access after the CDRRMO
  /// approves their profile (Chapter II 2.2.2.3 / 2.5.3.1). Official responders
  /// are approved when their account is created.
  bool get isApprovedResponder =>
      isOfficialResponder || (volunteerResponder?.isApproved ?? false);

  factory User.fromJson(Map<String, dynamic> json) => User(
        id: json['id'] as int,
        name: json['name'] as String,
        email: json['email'] as String,
        role: (json['role'] as String?) ?? 'resident',
        isActive: (json['is_active'] as bool?) ?? true,
        resident: json['resident'] != null
            ? ResidentProfile.fromJson(json['resident'] as Map<String, dynamic>)
            : null,
        volunteerResponder: json['volunteer_responder'] != null
            ? ResponderProfile.fromJson(
                json['volunteer_responder'] as Map<String, dynamic>)
            : null,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'role': role,
        'is_active': isActive,
        'resident': resident?.toJson(),
        'volunteer_responder': volunteerResponder?.toJson(),
      };

  User copyWith({ResidentProfile? resident, ResponderProfile? volunteerResponder}) =>
      User(
        id: id,
        name: name,
        email: email,
        role: role,
        isActive: isActive,
        resident: resident ?? this.resident,
        volunteerResponder: volunteerResponder ?? this.volunteerResponder,
      );

  String toJsonString() => jsonEncode(toJson());
}

class ResidentProfile {
  final String? phone;
  final String? address;
  final int? barangayId;

  ResidentProfile({this.phone, this.address, this.barangayId});

  factory ResidentProfile.fromJson(Map<String, dynamic> json) => ResidentProfile(
        phone: json['phone'] as String?,
        address: json['address'] as String?,
        barangayId: json['barangay_id'] as int?,
      );

  Map<String, dynamic> toJson() => {
        'phone': phone,
        'address': address,
        'barangay_id': barangayId,
      };
}

class ResponderProfile {
  final int? id;
  final String? phone;
  final String responderKind;
  final String? organization;
  final List<String> skills;
  final String availabilityStatus;
  final int? assignedBarangayId;
  final double? currentLatitude;
  final double? currentLongitude;
  final bool isApproved;

  ResponderProfile({
    this.id,
    this.phone,
    this.responderKind = 'volunteer',
    this.organization,
    this.skills = const [],
    this.availabilityStatus = 'available',
    this.assignedBarangayId,
    this.currentLatitude,
    this.currentLongitude,
    this.isApproved = true,
  });

  bool get isOfficial => responderKind == 'cdrrmo';

  factory ResponderProfile.fromJson(Map<String, dynamic> json) =>
      ResponderProfile(
        id: json['id'] as int?,
        phone: json['phone'] as String?,
        responderKind: (json['responder_kind'] as String?) ?? 'volunteer',
        organization: json['organization'] as String?,
        skills: (json['skills'] as List?)?.map((e) => e.toString()).toList() ??
            const [],
        availabilityStatus:
            (json['availability_status'] as String?) ?? 'available',
        assignedBarangayId: json['assigned_barangay_id'] as int?,
        currentLatitude: (json['current_latitude'] as num?)?.toDouble(),
        currentLongitude: (json['current_longitude'] as num?)?.toDouble(),
        isApproved: (json['is_approved'] as bool?) ?? true,
      );

  Map<String, dynamic> toJson() => {
        'id': id,
        'phone': phone,
        'responder_kind': responderKind,
        'organization': organization,
        'skills': skills,
        'availability_status': availabilityStatus,
        'assigned_barangay_id': assignedBarangayId,
        'current_latitude': currentLatitude,
        'current_longitude': currentLongitude,
        'is_approved': isApproved,
      };

  ResponderProfile copyWith({
    int? id,
    String? phone,
    String? responderKind,
    String? organization,
    List<String>? skills,
    String? availabilityStatus,
    int? assignedBarangayId,
    double? currentLatitude,
    double? currentLongitude,
    bool? isApproved,
  }) =>
      ResponderProfile(
        id: id ?? this.id,
        phone: phone ?? this.phone,
        responderKind: responderKind ?? this.responderKind,
        organization: organization ?? this.organization,
        skills: skills ?? this.skills,
        availabilityStatus: availabilityStatus ?? this.availabilityStatus,
        assignedBarangayId: assignedBarangayId ?? this.assignedBarangayId,
        currentLatitude: currentLatitude ?? this.currentLatitude,
        currentLongitude: currentLongitude ?? this.currentLongitude,
        isApproved: isApproved ?? this.isApproved,
      );
}
