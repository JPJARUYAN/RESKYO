import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:provider/provider.dart';

import '../../core/app_theme.dart';
import '../../models/prone_area.dart';
import '../../providers/prone_area_provider.dart';
import '../widgets/empty_state.dart';

/// Resident-facing prone-areas map: past emergency reports drawn as organized
/// per-type markers, refreshed on demand.
class ProneMapScreen extends StatefulWidget {
  const ProneMapScreen({super.key});

  @override
  State<ProneMapScreen> createState() => _ProneMapScreenState();
}

class _ProneMapScreenState extends State<ProneMapScreen> {
  static const _center = LatLng(6.822, 125.3245);
  static const _minBounds = LatLng(6.690, 125.248);
  static const _maxBounds = LatLng(6.995, 125.405);

  static const _digosRing = [
    LatLng(6.724, 125.300), LatLng(6.724, 125.385), LatLng(6.742, 125.391),
    LatLng(6.758, 125.384), LatLng(6.775, 125.389), LatLng(6.795, 125.382),
    LatLng(6.815, 125.370), LatLng(6.835, 125.365), LatLng(6.855, 125.360),
    LatLng(6.875, 125.356), LatLng(6.895, 125.350), LatLng(6.910, 125.330),
    LatLng(6.920, 125.300), LatLng(6.914, 125.280), LatLng(6.898, 125.268),
    LatLng(6.875, 125.265), LatLng(6.850, 125.258), LatLng(6.825, 125.265),
    LatLng(6.800, 125.275), LatLng(6.780, 125.280), LatLng(6.760, 125.270),
    LatLng(6.742, 125.282), LatLng(6.730, 125.295), LatLng(6.724, 125.300),
  ];

  final _mapController = MapController();
  bool _showProne = true;
  bool _didFit = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      final provider = context.read<ProneAreaProvider>();
      if (provider.features == null && !provider.loading) {
        provider.refresh();
      }
    });
  }

  @override
  void dispose() {
    _mapController.dispose();
    super.dispose();
  }

  LatLngBounds _contentBounds(ProneAreaProvider provider) {
    final bounds = <LatLng>[..._digosRing];
    for (final zone in provider.zones) {
      for (final ring in zone.rings) {
        bounds.addAll(ring);
      }
    }
    for (final report in provider.reports) {
      bounds.add(report.center);
    }
    final lats = bounds.map((p) => p.latitude);
    final lngs = bounds.map((p) => p.longitude);
    return LatLngBounds(
      LatLng(lats.reduce((a, b) => a < b ? a : b), lngs.reduce((a, b) => a < b ? a : b)),
      LatLng(lats.reduce((a, b) => a > b ? a : b), lngs.reduce((a, b) => a > b ? a : b)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final provider = context.watch<ProneAreaProvider>();

    if (!_didFit && provider.features != null) {
      _didFit = true;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        _mapController.fitCamera(
          CameraFit.bounds(
            bounds: _contentBounds(provider),
            padding: const EdgeInsets.all(28),
          ),
        );
      });
    }

    return Stack(
      children: [
        FlutterMap(
          mapController: _mapController,
          options: MapOptions(
            initialCenter: _center,
            initialZoom: 12,
            minZoom: 10,
            maxZoom: 18,
            cameraConstraint: CameraConstraint.contain(
              bounds: LatLngBounds(_minBounds, _maxBounds),
            ),
            backgroundColor: context.rkCanvas,
          ),
          children: [
            TileLayer(
              urlTemplate: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
              subdomains: const ['a', 'b', 'c'],
              userAgentPackageName: 'com.reskyo.mobile_app',
            ),
            PolygonLayer(polygons: [_digosBoundsLayer()]),
            PolygonLayer(polygons: _showProne
                ? [...provider.zones.map(_zonePolygon)]
                : const <Polygon>[]),
            MarkerLayer(markers: _showProne
                ? [...provider.reports.map(_reportMarker)]
                : const <Marker>[]),
            const RichAttributionWidget(
              attributions: [
                TextSourceAttribution('OpenStreetMap contributors'),
              ],
            ),
          ],
        ),
        if (provider.features == null && provider.loading)
          const Center(child: CircularProgressIndicator())
        else if (provider.features == null)
          _mapEmpty(provider.error)
        else
          Positioned(
            top: 12,
            left: 12,
            right: 12,
            child: _controlBar(provider),
          ),
      ],
    );
  }

  Polygon _digosBoundsLayer() {
    return Polygon(
      points: _digosRing,
      borderColor: RkColors.blue,
      borderStrokeWidth: 1.5,
      pattern: StrokePattern.dashed(segments: [6, 6]),
    );
  }

  Polygon _zonePolygon(ProneAreaFeature feature) {
    final ring = feature.rings.isNotEmpty ? feature.rings.first : const <LatLng>[];
    return Polygon(
      points: ring,
      color: feature.color.withValues(alpha: 0.14),
      borderColor: feature.color,
      borderStrokeWidth: 2,
      pattern: StrokePattern.dashed(segments: [4, 6]),
      label: '${feature.typeName} prone area',
      labelStyle: TextStyle(
        color: context.rkInk,
        fontSize: 12,
        fontWeight: FontWeight.w700,
        backgroundColor: context.rkCard.withValues(alpha: 0.85),
      ),
    );
  }

  Marker _reportMarker(ProneAreaFeature feature) {
    return Marker(
      point: feature.center,
      width: 18,
      height: 18,
      alignment: Alignment.center,
      child: GestureDetector(
        onTap: () => _showReportDetails(feature),
        child: Container(
          decoration: BoxDecoration(
            color: feature.color,
            shape: BoxShape.circle,
            border: Border.all(color: Colors.white, width: 2),
            boxShadow: const [
              BoxShadow(color: Colors.black26, blurRadius: 3),
            ],
          ),
        ),
      ),
    );
  }

  void _showReportDetails(ProneAreaFeature feature) {
    showModalBottomSheet<void>(
      context: context,
      showDragHandle: true,
      builder: (sheetContext) => SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 4, 20, 24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 14,
                    height: 14,
                    decoration: BoxDecoration(
                      color: feature.color,
                      shape: BoxShape.circle,
                      border: Border.all(color: Colors.white, width: 2),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      feature.name,
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        fontFamily: RkColors.displayFont,
                        fontSize: 16,
                        color: context.rkInk,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              _detailRow('Type', feature.typeName, color: feature.color),
              if (feature.barangay != null)
                _detailRow('Barangay', feature.barangay!),
              if (feature.status != null)
                _detailRow('Status', feature.status!.replaceAll('_', ' ')),
              if (feature.createdAt != null)
                _detailRow('Reported', _formatTime(feature.createdAt!)),
              if ((feature.description ?? '').isNotEmpty) ...[
                const SizedBox(height: 12),
                Text(
                  feature.description!,
                  style: TextStyle(
                    fontSize: 13,
                    height: 1.45,
                    color: context.rkInk,
                  ),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _detailRow(String label, String value, {Color? color}) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 6),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 84,
            child: Text(
              label,
              style: TextStyle(
                fontSize: 12.5,
                fontWeight: FontWeight.w600,
                color: context.rkMuted,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value[0].toUpperCase() + value.substring(1),
              style: TextStyle(
                fontSize: 12.5,
                color: color ?? context.rkInk,
                fontWeight: color != null ? FontWeight.w600 : FontWeight.w400,
              ),
            ),
          ),
        ],
      ),
    );
  }

  String _formatTime(String iso) {
    final parsed = DateTime.tryParse(iso)?.toLocal();
    if (parsed == null) return iso;
    const months = [
      'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
      'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec',
    ];
    final hh = parsed.hour.toString().padLeft(2, '0');
    final mm = parsed.minute.toString().padLeft(2, '0');
    return '${months[parsed.month - 1]} ${parsed.day}, ${parsed.year} · $hh:$mm';
  }

  Widget _mapEmpty(String? error) {
    return Positioned.fill(
      child: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: EmptyState(
            icon: Icons.map_outlined,
            title: 'Prone zones unavailable',
            subtitle: error ?? 'Check your connection and try again.',
            action: FilledButton(
              onPressed: () => context.read<ProneAreaProvider>().refresh(),
              child: const Text('Retry'),
            ),
          ),
        ),
      ),
    );
  }

  Widget _controlBar(ProneAreaProvider provider) {
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(
          children: [
            Icon(
              _showProne
                  ? Icons.visibility_outlined
                  : Icons.visibility_off_outlined,
              size: 18,
              color: context.rkMuted,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                'Show prone areas',
                style: TextStyle(
                  fontSize: 13,
                  fontWeight: FontWeight.w600,
                  color: context.rkInk,
                ),
              ),
            ),
            if (provider.loading)
              const SizedBox(
                width: 16,
                height: 16,
                child: CircularProgressIndicator(strokeWidth: 2),
              )
            else
              IconButton(
                tooltip: 'Refresh',
                icon: const Icon(Icons.refresh, size: 20),
                onPressed: () => provider.refresh(),
                constraints: const BoxConstraints(),
                padding: const EdgeInsets.all(4),
              ),
            Switch(
              value: _showProne,
              onChanged: (v) => setState(() => _showProne = v),
              materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
            ),
          ],
        ),
      ),
    );
  }
}
