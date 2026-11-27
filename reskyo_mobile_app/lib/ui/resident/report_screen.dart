import 'dart:io';

import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:provider/provider.dart';
import 'package:uuid/uuid.dart';

import '../../core/app_theme.dart';
import '../../core/geo_math.dart';
import '../../models/incident.dart';
import '../../models/pending_report.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/resident_provider.dart';
import '../../services/geo_service.dart';
import '../../services/offline_queue.dart';
import '../../services/photo_service.dart';
import '../../services/sms_fallback_service.dart';

/// Resident home — greeting header, REPORT EMERGENCY hero and the report form
/// (incident type tiles, photo evidence, auto GPS, description).
class ReportScreen extends StatefulWidget {
  const ReportScreen({super.key, this.userName});

  final String? userName;

  @override
  State<ReportScreen> createState() => _ReportScreenState();
}

class _ReportScreenState extends State<ReportScreen> {
  final _scroll = ScrollController();
  int? _incidentTypeId;
  int? _barangayId;
  final _description = TextEditingController();
  String? _photoPath;
  Position? _position;
  bool _locating = true;
  bool _submitting = false;
  bool _detectedBarangay = false;

  @override
  void initState() {
    super.initState();
    _captureLocation();
  }

  @override
  void dispose() {
    _scroll.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _captureLocation() async {
    setState(() => _locating = true);
    final position = await GeoService.instance.currentPosition();
    if (!mounted) return;
    setState(() {
      _position = position;
      _locating = false;
    });
  }

  /// Reverse-geocodes the GPS fix to the barangay whose boundary polygon
  /// contains it, then pre-selects it. Falls back to the nearest barangay
  /// center when no polygon matches. Runs lazily so it works whether the
  /// GPS fix or the barangay list arrives first.
  void _autoSelectBarangay() {
    if (_detectedBarangay) return;
    final position = _position;
    if (position == null) return;
    final barangays = context.read<LookupProvider>().barangays ?? const [];
    if (barangays.isEmpty) return;

    final matched = _barangayFor(position, barangays);
    if (matched == null) return;

    _detectedBarangay = true;
    if (matched.id != _barangayId) {
      setState(() => _barangayId = matched.id);
    }
  }

  Barangay? _barangayFor(Position position, List<Barangay> barangays) {
    for (final b in barangays) {
      final ring = b.polygon;
      if (ring != null && ring.isNotEmpty &&
          pointInPolygon(position.latitude, position.longitude, ring)) {
        return b;
      }
    }
    return _nearestByCenter(position, barangays);
  }

  Barangay? _nearestByCenter(Position position, List<Barangay> barangays) {
    Barangay? best;
    var bestKm = double.infinity;
    for (final b in barangays) {
      if (b.latitude == null || b.longitude == null) continue;
      final km = haversineKm(
        position.latitude,
        position.longitude,
        b.latitude!,
        b.longitude!,
      );
      if (km < bestKm) {
        bestKm = km;
        best = b;
      }
    }
    return best;
  }

  Future<void> _takePhoto() async {
    final path = await PhotoService.instance.capture();
    if (path != null && mounted) setState(() => _photoPath = path);
  }

  Future<void> _submit() async {
    final lookup = context.read<LookupProvider>();
    if (lookup.incidentTypes?.isEmpty ?? true) {
      _snack('Unable to load incident types. Check your connection.');
      return;
    }
    if (_incidentTypeId == null) {
      _snack('Choose an incident type.');
      return;
    }
    final description = _description.text.trim();
    if (description.length < 10) {
      _snack('Describe what is happening (at least 10 characters).');
      return;
    }
    if (_photoPath == null) {
      _snack('Attach a photo of the situation.');
      return;
    }
    final position = _position;
    if (position == null) {
      _snack('GPS location not available. Enable location and retry.');
      return;
    }

    IncidentType? selectedType;
    for (final type in lookup.incidentTypes ?? const <IncidentType>[]) {
      if (type.id == _incidentTypeId) {
        selectedType = type;
        break;
      }
    }

    setState(() => _submitting = true);
    try {
      final report = PendingReport(
        clientReference: const Uuid().v4(),
        incidentTypeId: _incidentTypeId!,
        barangayId: _barangayId,
        description: _description.text.trim(),
        photoPath: _photoPath,
        latitude: position.latitude,
        longitude: position.longitude,
        reportedAt: DateTime.now(),
        createdAt: DateTime.now(),
      );

      final synced = await context.read<ResidentProvider>().submit(report);
      if (!mounted) return;

      if (synced > 0) {
        _snack('Report submitted. The CDRRMO has been notified.');
      } else {
        final slug = selectedType?.slug ?? 'other';
        _snack(
          "You're offline. Report saved - will send when you're back online.",
          action: SnackBarAction(
            label: 'Send by SMS',
            onPressed: () => _sendBySms(report, slug),
          ),
        );
      }
      setState(() {
        _incidentTypeId = null;
        _barangayId = null;
        _description.clear();
        _photoPath = null;
      });
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  /// Hands the queued report to the phone's SMS app. The queued copy is kept
  /// so the client reference reconciles the two channels on the server.
  Future<void> _sendBySms(PendingReport report, String typeSlug) async {
    final sms = SmsFallbackService.instance;

    if (!sms.isConfigured) {
      _snack(
        'SMS fallback is not configured. Ask the CDRRMO for the gateway number.',
      );
      return;
    }

    final launched = await sms.send(
      typeSlug: typeSlug,
      latitude: report.latitude,
      longitude: report.longitude,
      clientReference: report.clientReference,
      description: report.description,
    );

    if (!launched) {
      _snack('No SMS app is available on this device.');
      return;
    }

    await OfflineQueue.instance.markSmsSent(report.clientReference);
    if (!mounted) return;
    await context.read<ResidentProvider>().refreshPending();
    _snack('SMS report ready to send. It will sync when you are back online.');
  }

  void _snack(String message, {SnackBarAction? action}) {
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), action: action),
    );
  }

  String get _greeting {
    final h = DateTime.now().hour;
    if (h < 12) return 'Good morning';
    if (h < 18) return 'Good afternoon';
    return 'Good evening';
  }

  @override
  Widget build(BuildContext context) {
    final name = (widget.userName?.trim().isNotEmpty ?? false)
        ? widget.userName!.trim()
        : 'Resident';
    final avatarLetter = name[0].toUpperCase();

    final lookup = context.watch<LookupProvider>();
    final types = lookup.incidentTypes ?? const [];
    final barangays = lookup.barangays ?? const [];

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _autoSelectBarangay();
    });

    return GestureDetector(
      behavior: HitTestBehavior.translucent,
      onTap: () => FocusManager.instance.primaryFocus?.unfocus(),
      child: ListView(
        controller: _scroll,
        padding: const EdgeInsets.all(16),
        children: [
          _headerRow(name, avatarLetter),
          const SizedBox(height: 14),
          _heroButton(),
          const SizedBox(height: 16),
          Text(
            'Report an Emergency',
            style: TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w700,
              fontFamily: RkColors.displayFont,
              color: context.rkInk,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            'Incident type',
            style: TextStyle(fontSize: 11, color: context.rkMuted, letterSpacing: 0.1),
          ),
          const SizedBox(height: 8),
          _typeGrid(types),
          const SizedBox(height: 14),
          Text(
            'Photo evidence',
            style: TextStyle(fontSize: 11, color: context.rkMuted, letterSpacing: 0.1),
          ),
          const SizedBox(height: 8),
          _photoCard(),
          const SizedBox(height: 12),
          _gpsCard(),
          if (barangays.isNotEmpty) ...[
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              initialValue: _barangayId,
              isExpanded: true,
              decoration: const InputDecoration(
                labelText: 'Barangay',
                prefixIcon: Icon(Icons.location_city_outlined),
              ),
              items: barangays
                  .map((b) => DropdownMenuItem(
                        value: b.id,
                        child: Text(b.name, overflow: TextOverflow.ellipsis),
                      ))
                  .toList(),
              onChanged: (v) => setState(() => _barangayId = v),
            ),
          ],
          const SizedBox(height: 12),
          TextFormField(
            controller: _description,
            maxLines: 4,
            decoration: const InputDecoration(
              labelText: 'What is happening?',
              alignLabelWithHint: true,
              hintText:
                  'Describe the situation, number of people affected, injuries…',
            ),
          ),
          const SizedBox(height: 8),
          FilledButton.icon(
            onPressed: _submitting ? null : _submit,
            icon: _submitting
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: Colors.white,
                    ),
                  )
                : const Icon(Icons.send),
            label: Text(_submitting ? 'Saving…' : 'Submit report'),
          ),
          const SizedBox(height: 16),
        ],
      ),
    );
  }

  Widget _headerRow(String name, String avatarLetter) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                _greeting,
                style: TextStyle(
                  fontSize: 11,
                  color: context.rkMuted,
                  letterSpacing: 0.14,
                ),
              ),
              Text(
                name,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  fontFamily: RkColors.displayFont,
                  color: context.rkInk,
                ),
              ),
            ],
          ),
        ),
        Container(
          width: 40,
          height: 40,
          alignment: Alignment.center,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
                colors: [RkColors.teal, Color(0xFF1A8F80)]),
            borderRadius: BorderRadius.circular(13),
          ),
          child: Text(
            avatarLetter,
            style: const TextStyle(
              fontFamily: RkColors.displayFont,
              fontWeight: FontWeight.w700,
              fontSize: 16,
              color: Color(0xFF04231D),
            ),
          ),
        ),
      ],
    );
  }

  Widget _heroButton() {
    return Material(
      borderRadius: BorderRadius.circular(16),
      clipBehavior: Clip.antiAlias,
      child: Ink(
        decoration: BoxDecoration(
          gradient: rkGradientPrimary(),
          borderRadius: BorderRadius.circular(16),
        ),
        child: InkWell(
          onTap: _scroll.hasClients
              ? () {
                  final target = 300.0;
                  _scroll.animateTo(
                    target > _scroll.position.maxScrollExtent
                        ? _scroll.position.maxScrollExtent
                        : target,
                    duration: const Duration(milliseconds: 400),
                    curve: Curves.easeOut,
                  );
                }
              : null,
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 20, horizontal: 16),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    const Icon(Icons.sos, color: Colors.white, size: 20),
                    const SizedBox(width: 8),
                    Text(
                      'REPORT EMERGENCY',
                      style: TextStyle(
                        fontFamily: RkColors.displayFont,
                        fontWeight: FontWeight.w700,
                        fontSize: 15,
                        letterSpacing: 0.02,
                        color: Colors.white,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 6),
                Text(
                  'Tap to auto-capture your GPS location',
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.85),
                    fontSize: 11.5,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _typeGrid(List<IncidentType> types) {
    final mapped = types
        .map((t) => (type: t, spec: _typeSpec(t.slug, t.name)))
        .toList();
    return GridView.count(
      crossAxisCount: 2,
      shrinkWrap: true,
      physics: const NeverScrollableScrollPhysics(),
      mainAxisSpacing: 8,
      crossAxisSpacing: 8,
      childAspectRatio: 2.6,
      children: mapped.map((entry) {
        final selected = _incidentTypeId == entry.type.id;
        return Material(
          color: selected
              ? RkColors.primary.withValues(alpha: 0.1)
              : context.rkCard,
          borderRadius: BorderRadius.circular(11),
          child: InkWell(
            onTap: () {
              setState(() => _incidentTypeId = entry.type.id);
            },
            borderRadius: BorderRadius.circular(11),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10),
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(11),
                border: Border.all(
                  color: selected
                      ? RkColors.primary.withValues(alpha: 0.45)
                      : context.rkBorder,
                ),
              ),
              child: Row(
                children: [
                  Container(
                    width: 34,
                    height: 34,
                    alignment: Alignment.center,
                    decoration: BoxDecoration(
                      color: selected
                          ? RkColors.primary.withValues(alpha: 0.14)
                          : context.rkFieldFill,
                      borderRadius: BorderRadius.circular(9),
                    ),
                    child: Text(entry.spec.emoji, style: const TextStyle(fontSize: 16)),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      entry.spec.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 12.5,
                        fontWeight: FontWeight.w600,
                        fontFamily: RkColors.displayFont,
                        color: selected ? RkColors.primary : context.rkInk,
                      ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        );
      }).toList(),
    );
  }

  Widget _photoCard() {
    return Material(
      color: context.rkCard,
      borderRadius: BorderRadius.circular(13),
      child: InkWell(
        onTap: _submitting ? null : _takePhoto,
        borderRadius: BorderRadius.circular(13),
        child: Container(
          height: 150,
          clipBehavior: Clip.antiAlias,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(13),
            border: Border.all(color: context.rkBorder),
          ),
          child: _photoPath == null
              ? Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Icon(Icons.camera_alt_outlined, size: 40, color: context.rkMuted),
                    const SizedBox(height: 8),
                    const Text(
                      'Take a photo',
                      style: TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
                    ),
                    Text(
                      'Camera only - required for every report',
                      style: TextStyle(color: context.rkMuted, fontSize: 11.5),
                    ),
                  ],
                )
              : Stack(
                  fit: StackFit.expand,
                  children: [
                    Image.file(File(_photoPath!), fit: BoxFit.cover),
                    Positioned(
                      right: 8,
                      top: 8,
                      child: IconButton.filled(
                        onPressed: () => setState(() => _photoPath = null),
                        icon: const Icon(Icons.close),
                      ),
                    ),
                  ],
                ),
        ),
      ),
    );
  }

  Widget _gpsCard() {
    final locked = _position != null;
    final color = locked ? RkColors.teal : context.rkMuted;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: (locked ? RkColors.teal : RkColors.navy).withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(9),
      ),
      child: Row(
        children: [
          Icon(
            _locating
                ? Icons.gps_not_fixed
                : (locked ? Icons.gps_fixed : Icons.gps_off),
            size: 17,
            color: color,
          ),
          const SizedBox(width: 10),
          Expanded(
            child: _locating
                ? Text('Capturing GPS…',
                    style: TextStyle(color: color, fontSize: 12.5, fontWeight: FontWeight.w600))
                : Text(
                    locked
                        ? 'Location captured — ${_position!.latitude.toStringAsFixed(5)}, ${_position!.longitude.toStringAsFixed(5)}'
                        : 'GPS unavailable',
                    style: TextStyle(
                      color: color,
                      fontSize: 12.5,
                      fontWeight: FontWeight.w600,
                      fontFamily: RkColors.displayFont,
                    ),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
          ),
          if (!_locating)
            TextButton(
              onPressed: _captureLocation,
              child: const Text('Retry'),
            ),
        ],
      ),
    );
  }
}

({String emoji, String label}) _typeSpec(String slug, String name) {
  switch (slug) {
    case 'vehicular-accident':
      return (emoji: '🚗', label: 'Accident');
    case 'medical-emergency':
      return (emoji: '🩺', label: 'Medical');
    case 'fire':
      return (emoji: '🔥', label: 'Fire');
    case 'rescue-operation':
      return (emoji: '⛑️', label: 'Rescue');
    default:
      return (emoji: '⚠️', label: name);
  }
}

