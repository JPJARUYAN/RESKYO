import 'package:flutter/material.dart';
import 'package:latlong2/latlong.dart';

/// One feature of the `/api/prone-areas` GeoJSON FeatureCollection.
///
/// The map layer is report-driven: every past emergency report is returned as
/// a Point feature and drawn as an organized per-type marker. `hazard`
/// polygons are still resolvable server-side for incident auto-tagging but are
/// no longer rendered on the map.
class ProneAreaFeature {
  final String geometryType;
  final List<List<LatLng>> rings;
  final LatLng center;
  final double? radiusM;
  final String name;
  final String? barangay;
  final String typeSlug;
  final String typeName;
  final String source;
  final int incidentCount;
  final int? recentCount;
  final int? recentDays;
  final int? reportWindowDays;
  final String? description;
  final String? status;
  final String? createdAt;
  final int? incidentId;
  final Color color;

  bool get isHazard => source == 'hazard';

  bool get isZone => geometryType == 'Polygon' && !isHazard;

  ProneAreaFeature({
    required this.geometryType,
    required this.rings,
    required this.center,
    this.radiusM,
    required this.name,
    this.barangay,
    required this.typeSlug,
    required this.typeName,
    required this.source,
    required this.incidentCount,
    this.recentCount,
    this.recentDays,
    this.reportWindowDays,
    this.description,
    this.status,
    this.createdAt,
    this.incidentId,
    required this.color,
  });

  factory ProneAreaFeature.fromJson(Map<String, dynamic> json) {
    final geometry = json['geometry'] as Map<String, dynamic>;
    final props = json['properties'] as Map<String, dynamic>;

    final geometryType = geometry['type'] as String;
    final rawRings = <List<LatLng>>[];
    var center = LatLng(6.822, 125.3245);

    if (geometryType == 'Polygon') {
      final coords = geometry['coordinates'] as List;
      for (final ring in coords.take(1)) {
        final points = (ring as List)
            .map((c) => LatLng((c[1] as num).toDouble(), (c[0] as num).toDouble()))
            .toList();
        rawRings.add(points);
        if (points.isNotEmpty) center = points.first;
      }
    } else {
      final c = geometry['coordinates'] as List;
      center = LatLng((c[1] as num).toDouble(), (c[0] as num).toDouble());
    }

    return ProneAreaFeature(
      geometryType: geometryType,
      rings: rawRings,
      center: center,
      radiusM: (props['radius_m'] as num?)?.toDouble(),
      name: props['name'] as String,
      barangay: props['barangay'] as String?,
      typeSlug: (props['type_slug'] as String?) ?? 'other',
      typeName: (props['type_name'] as String?) ?? 'Other',
      source: (props['source'] as String?) ?? 'reports',
      incidentCount: (props['incident_count'] as num?)?.toInt() ?? 1,
      recentCount: (props['recent_count'] as num?)?.toInt(),
      recentDays: (props['recent_days'] as num?)?.toInt(),
      reportWindowDays: (props['report_window_days'] as num?)?.toInt(),
      description: props['description'] as String?,
      status: props['status'] as String?,
      createdAt: props['created_at'] as String?,
      incidentId: (props['id'] as num?)?.toInt(),
      color: _parseColor(props['color'] as String?),
    );
  }

  /// Detail line that reads naturally for the report-driven markers.
  String get detail {
    if (isHazard) {
      final recent = recentCount ?? incidentCount;
      final window = recentDays ?? 14;
      return '$incidentCount recorded · $recent in the last $window days';
    }
    if (isZone) {
      final km = (radiusM ?? 1000) / 1000;
      return '$incidentCount $typeName reports within $km km';
    }
    return 'Past emergency report · ${status?.replaceAll('_', ' ') ?? 'reported'}';
  }

  static Color _parseColor(String? hex) {
    if (hex == null || hex.isEmpty) return const Color(0xFF7A8699);
    final cleaned = hex.replaceFirst('#', '');
    if (cleaned.length != 6) return const Color(0xFF7A8699);
    return Color(int.parse('FF$cleaned', radix: 16));
  }
}
