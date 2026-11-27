import 'package:flutter/foundation.dart';
import 'package:geolocator/geolocator.dart';

/// GPS via geolocator 14 with the Android permission dance.
class GeoService {
  GeoService._();

  static GeoService? _debugOverride;

  static final GeoService _realInstance = GeoService._();

  static GeoService get instance => _debugOverride ?? _realInstance;

  /// Test seam: replace the platform-backed singleton in widget/unit tests.
  @visibleForTesting
  static set debugOverride(GeoService? service) => _debugOverride = service;

  /// Returns the current position, or null when the service/permission is
  /// unavailable. Never throws for missing permission - the caller decides
  /// whether a report is still allowed.
  Future<Position?> currentPosition() async {
    try {
      final enabled = await Geolocator.isLocationServiceEnabled();
      if (!enabled) return null;

      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        return null;
      }

      return await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 20),
        ),
      );
    } catch (_) {
      return null;
    }
  }

  static double distanceMeters(double lat1, double lng1, double lat2, double lng2) =>
      Geolocator.distanceBetween(lat1, lng1, lat2, lng2);
}
