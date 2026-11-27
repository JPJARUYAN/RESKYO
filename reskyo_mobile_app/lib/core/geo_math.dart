import 'dart:math';

/// Straight-line (haversine) distance between two WGS84 points in kilometers.
double haversineKm(double lat1, double lng1, double lat2, double lng2) {
  const r = 6371.0;
  final dLat = _rad(lat2 - lat1);
  final dLng = _rad(lng2 - lng1);
  final a = pow(sin(dLat / 2), 2) +
      cos(_rad(lat1)) * cos(_rad(lat2)) * pow(sin(dLng / 2), 2);
  return 2 * r * asin(sqrt(a.toDouble()));
}

double _rad(double deg) => deg * pi / 180.0;

/// Estimated arrival minutes using a nominal urban response speed (km/h).
int etaMinutesFor(double km, {double speedKmh = 30}) {
  if (km <= 0) return 1;
  return max(1, (km / speedKmh * 60).round());
}

/// Formats kilometers compactly (e.g. 850 m → "0.9 km", 1.23 km → "1.2 km").
String formatDistance(double km) {
  if (km < 1) {
    return '${(km * 1000).round()} m';
  }
  return '${km.toStringAsFixed(1)} km';
}

/// Ray-casting point-in-polygon test. The ring holds [lng, lat] pairs
/// (GeoJSON order), matching the backend Barangay polygon format.
bool pointInPolygon(double lat, double lng, List<List<double>> ring) {
  if (ring.length < 3) return false;
  var inside = false;
  var j = ring.length - 1;
  for (var i = 0; i < ring.length; i++) {
    final lngI = ring[i][0];
    final latI = ring[i][1];
    final lngJ = ring[j][0];
    final latJ = ring[j][1];
    if (((latI > lat) != (latJ > lat)) &&
        (lng < (lngJ - lngI) * (lat - latI) / (latJ - latI) + lngI)) {
      inside = !inside;
    }
    j = i;
  }
  return inside;
}
