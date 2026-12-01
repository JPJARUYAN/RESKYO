import 'dart:async';
import 'dart:io';

import 'package:dio/dio.dart';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:path_provider/path_provider.dart';
import 'package:provider/provider.dart';
import 'package:open_filex/open_filex.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_client.dart';
import '../../core/api_config.dart';
import '../../core/api_exception.dart';
import '../../core/app_theme.dart';
import '../../core/geo_math.dart';
import '../../models/dispatch.dart';
import '../../models/incident.dart';
import '../../models/narrative_report.dart';
import '../../models/response_guidance.dart';
import '../../models/status_catalog.dart';
import '../../providers/responder_provider.dart';
import '../../services/geo_service.dart';
import '../widgets/fullscreen_photo.dart';
import '../widgets/status_chip.dart';

class DispatchDetailScreen extends StatefulWidget {
  const DispatchDetailScreen({super.key, required this.dispatchId});

  final int dispatchId;

  @override
  State<DispatchDetailScreen> createState() => _DispatchDetailScreenState();
}

class _DispatchDetailScreenState extends State<DispatchDetailScreen>
    with WidgetsBindingObserver {
  bool _saving = false;

  List<NarrativeReport> _reports = [];
  bool _loadingReports = false;
  bool _uploading = false;
  bool _downloadingPdf = false;

  Position? _currentPosition;

  /// Periodic GPS position updates for auto-arrival detection.
  StreamSubscription<Position>? _positionSub;
  bool _arrivalMonitoringActive = false;

  /// Throttles live GPS pushes so the dashboard trail stays fresh without
  /// hammering the API on every position event.
  DateTime? _lastLocationPush;

  /// Distance in meters at which the responder is considered "arrived".
  static const double _arrivalThresholdMeters = 100.0;

  /// Distance for "approaching" proximity warning.
  static const double _approachingThresholdMeters = 300.0;

  /// Guard flags so proximity alerts only fire once per trip.
  bool _notifiedApproaching = false;

  /// Items the responder has ticked off while preparing the kit.
  final Set<String> _packed = <String>{};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);
    _loadReports();
    _fetchCurrentPosition();
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _stopArrivalMonitoring();
    super.dispose();
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) async {
    if (state != AppLifecycleState.resumed) return;

    // App returned from Google Maps (or any background). Refresh everything.
    final provider = context.read<ResponderProvider>();
    await _fetchCurrentPosition();

    // Pull latest dispatch status from the server in case it changed.
    await provider.refresh();

    // Re-evaluate proximity → auto-update status if near scene.
    _recheckProximity();
  }

  void _recheckProximity() {
    final dispatch = _dispatchOf(context);
    final incident = dispatch?.incident;
    if (dispatch == null ||
        incident == null ||
        dispatch.status != 'en_route' ||
        _currentPosition == null ||
        incident.latitude == null ||
        incident.longitude == null) {
      return;
    }

    final distanceM = haversineKm(
          _currentPosition!.latitude,
          _currentPosition!.longitude,
          incident.latitude!,
          incident.longitude!,
        ) *
        1000;

    // Already within arrival threshold — auto-update.
    if (distanceM <= _arrivalThresholdMeters) {
      _update('arrived_on_scene');
      return;
    }

    // Still driving — restart arrival monitoring for ongoing GPS updates.
    _startArrivalMonitoring();
  }

  void _startArrivalMonitoring() {
    if (_arrivalMonitoringActive) return;

    _stopArrivalMonitoring(); // Cancel any existing subscription first.
    _arrivalMonitoringActive = true;
    _notifiedApproaching = false;

    _positionSub = Geolocator.getPositionStream(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.high,
        distanceFilter: 20,
      ),
    ).listen((Position pos) {
      if (!mounted) return;
      setState(() => _currentPosition = pos);
      _pushLiveLocation(pos);

      final dispatch = _dispatchOf(context);
      final incident = dispatch?.incident;
      if (dispatch == null || incident == null) return;
      if (dispatch.status != 'en_route') {
        _stopArrivalMonitoring();
        return;
      }
      if (incident.latitude == null || incident.longitude == null) return;

      final distanceM = haversineKm(
            pos.latitude,
            pos.longitude,
            incident.latitude!,
            incident.longitude!,
          ) *
          1000;

      // Within 300 m: "approaching" alert (once).
      if (distanceM <= _approachingThresholdMeters && !_notifiedApproaching) {
        _notifiedApproaching = true;
        if (mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(
              content: Row(
                children: [
                  const Icon(Icons.near_me, color: Colors.white, size: 20),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      'You are ${distanceM.round()}m from the scene — you\'re almost there!',
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ),
                ],
              ),
              backgroundColor: RkColors.amber,
              duration: const Duration(seconds: 5),
            ),
          );
        }
      }

      // Within 100 m: auto-arrived.
      if (distanceM <= _arrivalThresholdMeters) {
        _stopArrivalMonitoring();
        _update('arrived_on_scene');
      }
    });
  }

  void _stopArrivalMonitoring() {
    _arrivalMonitoringActive = false;
    _positionSub?.cancel();
    _positionSub = null;
  }

  Future<void> _fetchCurrentPosition() async {
    try {
      final pos = await GeoService.instance.currentPosition();
      if (mounted) setState(() => _currentPosition = pos);
    } catch (_) {}
  }

  /// Chapter II 2.5.1.11 / 2.5.2.8: stream the responder's live position to the
  /// dashboard while they are en route. Throttled to one ping every 20 seconds.
  void _pushLiveLocation(Position pos) {
    final now = DateTime.now();
    if (_lastLocationPush != null &&
        now.difference(_lastLocationPush!) < const Duration(seconds: 20)) {
      return;
    }
    _lastLocationPush = now;

    context.read<ResponderProvider>().reportLocation(
          latitude: pos.latitude,
          longitude: pos.longitude,
        );
  }

  Future<void> _loadReports() async {
    setState(() => _loadingReports = true);
    try {
      final res = await ApiClient.instance.get(
        '/dispatches/${widget.dispatchId}/reports',
      );
      final list = (res['reports'] as List<dynamic>? ?? [])
          .map((r) => NarrativeReport.fromJson(r as Map<String, dynamic>))
          .toList();
      if (mounted) setState(() => _reports = list);
    } catch (_) {
    } finally {
      if (mounted) setState(() => _loadingReports = false);
    }
  }

  Future<void> _uploadReport() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: ['pdf', 'doc', 'docx'],
    );
    if (result == null || result.files.isEmpty) return;

    final file = File(result.files.first.path!);
    setState(() => _uploading = true);
    try {
      final formData = FormData.fromMap({
        'file': await MultipartFile.fromFile(
          file.path,
          filename: result.files.first.name,
        ),
      });
      await ApiClient.instance.post(
        '/dispatches/${widget.dispatchId}/reports',
        data: formData,
        options: Options(contentType: 'multipart/form-data'),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Report uploaded.')),
      );
      await _loadReports();
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _uploading = false);
    }
  }

  Future<void> _downloadReport(NarrativeReport report) async {
    try {
      final dio = ApiClient.instance.dio;
      final url =
          '${ApiConfig.baseUrl}/api/dispatches/${widget.dispatchId}/reports/${report.id}/download';
      final dir = await getTemporaryDirectory();
      final savePath = '${dir.path}/${report.originalFilename}';
      await dio.download(url, savePath);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Saved to: $savePath')),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Download failed: $e')),
        );
      }
    }
  }

  Future<void> _downloadIncidentPdf() async {
    setState(() => _downloadingPdf = true);
    try {
      final dio = ApiClient.instance.dio;
      final url =
          '${ApiConfig.baseUrl}/api/dispatches/${widget.dispatchId}/incident-pdf';
      final dir = await getTemporaryDirectory();
      final savePath = '${dir.path}/incident-${widget.dispatchId}.pdf';
      await dio.download(url, savePath);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: const Text('PDF downloaded'),
          action: SnackBarAction(
            label: 'Open',
            onPressed: () => OpenFilex.open(savePath),
          ),
        ),
      );
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Download failed: $e')),
        );
      }
    } finally {
      if (mounted) setState(() => _downloadingPdf = false);
    }
  }

  Dispatch? _dispatchOf(BuildContext context) {
    final assignments = context.read<ResponderProvider>().assignments;
    return assignments.cast<Dispatch?>().firstWhere(
          (d) => d?.id == widget.dispatchId,
          orElse: () => null,
        );
  }

  void _maybeStartArrivalMonitoring() {
    final dispatch = _dispatchOf(context);
    if (dispatch != null && dispatch.status == 'en_route') {
      _startArrivalMonitoring();
    }
  }

  Future<void> _update(String status) async {
    setState(() => _saving = true);
    try {
      // When the responder taps "Accept", we must first transition
      // assigned→accepted, then accepted→en_route (two backend calls),
      // then open driving directions.
      if (status == 'accepted') {
        // Capture incident coords BEFORE the API calls update the provider.
        final dispatch = _dispatchOf(context);
        final incident = dispatch?.incident;
        final incLat = incident?.latitude;
        final incLng = incident?.longitude;

        await context.read<ResponderProvider>().updateStatus(
              widget.dispatchId,
              'accepted',
            );
        if (!mounted) return;
        await context.read<ResponderProvider>().updateStatus(
              widget.dispatchId,
              'en_route',
            );
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Status updated to en route.')),
        );
        if (incLat != null && incLng != null) {
          await _openDrivingDirections(incLat, incLng);
        }
        _startArrivalMonitoring();
      } else {
        await context.read<ResponderProvider>().updateStatus(
              widget.dispatchId,
              status,
            );
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Status updated to ${_label(status)}.')),
        );
      }
    } on ApiException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  String _label(String status) =>
      StatusCatalog.dispatch(status).label.toLowerCase();

  String? _next(String status) {
    switch (status) {
      case 'accepted':
        return 'en_route';
      case 'en_route':
        return 'arrived_on_scene';
      case 'arrived_on_scene':
        return 'operation_ongoing';
      case 'operation_ongoing':
        return 'incident_completed';
      default:
        return null;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Dispatch')),
      body: Consumer<ResponderProvider>(
        builder: (context, provider, _) {
          final dispatch = _dispatchOf(context);
          if (dispatch == null) {
            return const Center(child: Text('Dispatch not found.'));
          }
          return _build(context, dispatch);
        },
      ),
    );
  }

  Widget _build(BuildContext context, Dispatch dispatch) {
    final incident = dispatch.incident;
    final status = StatusCatalog.dispatch(dispatch.status);
    final next = _next(dispatch.status);
    final route = _routeInfo(dispatch);

    WidgetsBinding.instance.addPostFrameCallback((_) {
      _maybeStartArrivalMonitoring();
    });

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      children: [
        if (route != null) _routeCard(route, incident),
        _incidentCard(dispatch, incident, status),
        if (dispatch.guidance != null) ...[
          const SizedBox(height: 8),
          _guidanceCard(dispatch.guidance!),
        ],
        const SizedBox(height: 8),
        _statusCard(dispatch, next),
        if (next != null || dispatch.status == 'assigned' || dispatch.status == 'declined' || dispatch.status == 'incident_completed')
          const SizedBox(height: 8),
        _pdfCard(),
        const SizedBox(height: 8),
        _reportsCard(),
      ],
    );
  }

  Widget _incidentCard(Dispatch dispatch, Incident? incident, dynamic status) {
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    incident?.incidentType?.name ??
                        'Incident #${incident?.id ?? dispatch.incidentId}',
                    style: const TextStyle(
                        fontSize: 17,
                        fontWeight: FontWeight.w800,
                        fontFamily: RkColors.displayFont),
                  ),
                ),
                const SizedBox(width: 8),
                StatusChip(label: status.label, color: status.color),
              ],
            ),
            if (incident?.barangay?.name.isNotEmpty ?? false) ...[
              const SizedBox(height: 4),
              Text(
                '${incident!.barangay!.name} barangay',
                style: const TextStyle(color: RkColors.muted, fontSize: 13),
              ),
            ],
            if (incident?.photo case final photoPath?) ...[
              const SizedBox(height: 10),
              GestureDetector(
                onTap: () => showFullscreenPhoto(
                  context,
                  url: _photoUrl(photoPath),
                  title: incident?.incidentType?.name ?? 'Photo',
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: Image.network(
                    _photoUrl(photoPath),
                    height: 200,
                    width: double.infinity,
                    fit: BoxFit.cover,
                    loadingBuilder: (_, child, progress) {
                      if (progress == null) return child;
                      return Container(
                        height: 200,
                        color: RkColors.canvas,
                        child: const Center(
                          child: SizedBox(
                            width: 24,
                            height: 24,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          ),
                        ),
                      );
                    },
                    errorBuilder: (_, __, ___) => Container(
                      height: 200,
                      color: RkColors.canvas,
                      child: const Column(
                        mainAxisSize: MainAxisSize.min,
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          Icon(Icons.broken_image_outlined,
                              color: RkColors.muted, size: 36),
                          SizedBox(height: 6),
                          Text('Could not load photo',
                              style: TextStyle(color: RkColors.muted, fontSize: 12)),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ],
            if (incident?.description?.isNotEmpty ?? false) ...[
              const SizedBox(height: 10),
              Text(
                incident!.description!,
                style: const TextStyle(fontSize: 14, height: 1.4),
              ),
            ],
            if (incident?.latitude != null) ...[
              const SizedBox(height: 10),
              Row(
                children: [
                  const Icon(Icons.location_on_outlined, size: 18, color: RkColors.muted),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      '${incident!.latitude!.toStringAsFixed(5)}, '
                      '${incident.longitude!.toStringAsFixed(5)}',
                      style: const TextStyle(fontFamily: 'monospace', fontSize: 13),
                    ),
                  ),
                  TextButton.icon(
                    onPressed: () => _openDrivingDirections(
                        incident.latitude!, incident.longitude!),
                    icon: const Icon(Icons.map_outlined, size: 16),
                    label: const Text('Open in Maps'),
                  ),
                ],
              ),
            ],
          ],
        ),
      ),
    );
  }

  /// Equipment checklist, safety reminders and the optional AI scene note.
  /// The checklist comes from the backend rule set, so it is present even when
  /// the AI provider is unavailable; the note is extra context only.
  Widget _guidanceCard(ResponseGuidance guidance) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final labelColor = dark ? RkColors.mutedDark : RkColors.muted;

    return Card(
      key: const Key('guidance-card'),
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.checklist_rtl, size: 20, color: RkColors.primary),
                const SizedBox(width: 8),
                const Expanded(
                  child: Text(
                    'What to bring',
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                      fontFamily: RkColors.displayFont,
                    ),
                  ),
                ),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: RkColors.amber.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: const Text(
                    'ADVISORY',
                    style: TextStyle(
                      color: RkColors.amber,
                      fontSize: 9.5,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 0.6,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 2),
            Text(
              'Suggested kit for ${guidance.label}',
              style: TextStyle(fontSize: 11, color: labelColor),
            ),
            const SizedBox(height: 6),
            ...List.generate(guidance.equipment.length, (index) {
              final item = guidance.equipment[index];
              final packed = _packed.contains(item);
              return CheckboxListTile(
                key: Key('guidance-item-$index'),
                value: packed,
                onChanged: (value) => setState(() {
                  if (value == true) {
                    _packed.add(item);
                  } else {
                    _packed.remove(item);
                  }
                }),
                dense: true,
                visualDensity: VisualDensity.compact,
                contentPadding: EdgeInsets.zero,
                controlAffinity: ListTileControlAffinity.leading,
                title: Text(
                  item,
                  style: TextStyle(
                    fontSize: 13.5,
                    height: 1.25,
                    decoration:
                        packed ? TextDecoration.lineThrough : TextDecoration.none,
                    color: packed ? labelColor : null,
                  ),
                ),
              );
            }),
            if (guidance.safety.isNotEmpty) ...[
              const SizedBox(height: 6),
              const Row(
                children: [
                  Icon(Icons.shield_outlined, size: 15, color: RkColors.amber),
                  SizedBox(width: 6),
                  Text(
                    'Safety reminders',
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 12.5,
                      fontFamily: RkColors.displayFont,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 6),
              ...guidance.safety.map(
                (note) => Padding(
                  padding: const EdgeInsets.only(bottom: 4),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('•  ', style: TextStyle(fontSize: 12.5, color: labelColor)),
                      Expanded(
                        child: Text(
                          note,
                          style: const TextStyle(fontSize: 12.5, height: 1.35),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
            if (guidance.hasAiNote) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: RkColors.primary.withValues(alpha: dark ? 0.18 : 0.06),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        const Icon(Icons.auto_awesome,
                            size: 14, color: RkColors.primary),
                        const SizedBox(width: 6),
                        const Expanded(
                          child: Text(
                            'AI scene note',
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              fontSize: 12,
                              color: RkColors.primary,
                            ),
                          ),
                        ),
                        if (guidance.aiSourceLabel != null)
                          Text(
                            guidance.aiSourceLabel!,
                            style: TextStyle(
                              fontSize: 10,
                              color: labelColor,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      guidance.aiNotes!,
                      style: const TextStyle(fontSize: 12.5, height: 1.4),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: 8),
            Text(
              guidance.disclaimer,
              style: TextStyle(
                fontSize: 10.5,
                color: labelColor,
                fontStyle: FontStyle.italic,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _statusCard(Dispatch dispatch, String? next) {
    final isOfficial = dispatch.isOfficial;

    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            const Text(
              'Update status',
              style: TextStyle(
                fontWeight: FontWeight.w800,
                fontSize: 15,
                fontFamily: RkColors.displayFont,
              ),
            ),
            const SizedBox(height: 12),
            if (dispatch.status == 'assigned' && isOfficial)
              Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                        horizontal: 14, vertical: 12),
                    decoration: BoxDecoration(
                      color: RkColors.primary.withValues(alpha: 0.08),
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: const Row(
                      children: [
                        Icon(Icons.assignment_ind_outlined,
                            size: 18, color: RkColors.primary),
                        SizedBox(width: 10),
                        Expanded(
                          child: Text(
                            'CDRRMO has directed you to this incident. Acknowledge the assignment to proceed.',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w600,
                              color: RkColors.primary,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  FilledButton.icon(
                    onPressed: _saving ? null : () => _update('accepted'),
                    icon: const Icon(Icons.check),
                    label: const Text('Acknowledge assignment'),
                  ),
                ],
              )
            else if (dispatch.status == 'assigned')
              Row(
                children: [
                  Expanded(
                    child: FilledButton.icon(
                      onPressed: _saving ? null : () => _update('accepted'),
                      icon: const Icon(Icons.check),
                      label: const Text('Accept'),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _saving ? null : () => _update('declined'),
                      icon: const Icon(Icons.close),
                      label: const Text('Decline'),
                    ),
                  ),
                ],
              )
            else if (dispatch.status == 'en_route')
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                decoration: BoxDecoration(
                  color: RkColors.teal.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Row(
                  children: [
                    const Icon(
                      Icons.navigation,
                      size: 18,
                      color: RkColors.teal,
                    ),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Text(
                        'Driving to scene — arrival auto-detected via GPS',
                        style: TextStyle(
                          fontSize: 13,
                          fontWeight: FontWeight.w600,
                          color: RkColors.teal,
                        ),
                      ),
                    ),
                  ],
                ),
              )
            else if (next != null)
              FilledButton.icon(
                onPressed: _saving ? null : () => _update(next),
                icon: _saving
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Icon(_nextIcon(next)),
                label: Text(_nextLabel(next)),
              )
            else if (dispatch.status == 'declined')
              const Padding(
                padding: EdgeInsets.all(8),
                child: Text(
                  'You declined this dispatch. Another responder may pick it up.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: RkColors.muted),
                ),
              )
            else
              const Padding(
                padding: EdgeInsets.all(8),
                child: Text(
                  'Incident completed. Thank you for responding!',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: RkColors.green),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _pdfCard() {
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            const Icon(Icons.picture_as_pdf_outlined, color: RkColors.primary, size: 22),
            const SizedBox(width: 10),
            const Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Incident Details (PDF)',
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 14,
                      fontFamily: RkColors.displayFont,
                    ),
                  ),
                  SizedBox(height: 1),
                  Text(
                    'Download for narrative report preparation',
                    style: TextStyle(fontSize: 11, color: RkColors.muted),
                  ),
                ],
              ),
            ),
            FilledButton.tonalIcon(
              onPressed: _downloadingPdf ? null : _downloadIncidentPdf,
              icon: _downloadingPdf
                  ? const SizedBox(
                      width: 16,
                      height: 16,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : const Icon(Icons.download, size: 18),
              label: const Text('Download'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _reportsCard() {
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Narrative Reports',
                    style: TextStyle(
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                      fontFamily: RkColors.displayFont,
                    ),
                  ),
                ),
                if (_uploading)
                  const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                else
                  IconButton(
                    onPressed: _uploadReport,
                    icon: const Icon(Icons.upload_file),
                    tooltip: 'Upload report (PDF/DOC)',
                  ),
              ],
            ),
            const SizedBox(height: 4),
            if (_loadingReports)
              const Center(
                child: Padding(
                  padding: EdgeInsets.all(12),
                  child: CircularProgressIndicator(),
                ),
              )
            else if (_reports.isEmpty)
              const Text(
                'No narrative reports uploaded yet.',
                style: TextStyle(color: RkColors.muted, fontSize: 13),
              )
            else
              ..._reports.map((r) => ListTile(
                    contentPadding: EdgeInsets.zero,
                    dense: true,
                    leading: const Icon(Icons.description_outlined, size: 22),
                    title: Text(r.originalFilename,
                        style: const TextStyle(fontSize: 13)),
                    subtitle: Text(
                      '${r.fileSizeLabel}  •  ${r.userName ?? '—'}'
                      '${r.createdAt != null ? '  •  ${r.createdAt!.toLocal().toString().substring(0, 16)}' : ''}',
                      style: const TextStyle(fontSize: 11),
                    ),
                    trailing: IconButton(
                      onPressed: () => _downloadReport(r),
                      icon: const Icon(Icons.download_outlined, size: 20),
                      tooltip: 'Download',
                    ),
                  )),
          ],
        ),
      ),
    );
  }

  String _photoUrl(String path) {
    if (path.startsWith('http')) return path;
    final base = ApiConfig.baseUrl;
    final normalized = path.startsWith('/') ? path : '/$path';
    return '$base/storage$normalized';
  }

  ({double km, int etaMin})? _routeInfo(Dispatch dispatch) {
    final incident = dispatch.incident;
    if (incident?.latitude == null || incident?.longitude == null) return null;
    final lat = _currentPosition?.latitude;
    final lng = _currentPosition?.longitude;
    if (lat == null || lng == null) return null;
    final km = haversineKm(
        lat, lng, incident!.latitude!, incident.longitude!);
    return (km: km, etaMin: etaMinutesFor(km));
  }

  Widget _routeCard(({double km, int etaMin}) route, Incident? incident) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final labelColor = dark ? RkColors.mutedDark : RkColors.muted;
    return Card(
      margin: EdgeInsets.zero,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(Icons.navigation, size: 16, color: RkColors.teal),
                const SizedBox(width: 6),
                const Text(
                  'Route Preview',
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 13.5,
                    fontFamily: RkColors.displayFont,
                  ),
                ),
                const Spacer(),
                Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: RkColors.amber.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Container(
                        width: 6,
                        height: 6,
                        decoration: const BoxDecoration(
                          color: RkColors.amber,
                          shape: BoxShape.circle,
                        ),
                      ),
                      const SizedBox(width: 5),
                      const Text(
                        'LIVE',
                        style: TextStyle(
                          color: RkColors.amber,
                          fontSize: 10,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0.6,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Distance',
                          style: TextStyle(fontSize: 11, color: labelColor)),
                      const SizedBox(height: 3),
                      Text(
                        formatDistance(route.km),
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w700,
                          fontFamily: RkColors.displayFont,
                        ),
                      ),
                    ],
                  ),
                ),
                Container(width: 1, height: 32, color: RkColors.border),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text('Est. Drive Time',
                          style: TextStyle(fontSize: 11, color: labelColor)),
                      const SizedBox(height: 3),
                      Text(
                        '${route.etaMin} min',
                        style: const TextStyle(
                          fontSize: 20,
                          fontWeight: FontWeight.w700,
                          fontFamily: RkColors.displayFont,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: () => _openDrivingDirections(
                    incident?.latitude, incident?.longitude),
                icon: const Icon(Icons.directions, size: 18),
                label: const Text('Get Driving Directions'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openDrivingDirections(double? lat, double? lng) async {
    if (lat == null || lng == null) return;
    String url;
    if (_currentPosition != null) {
      final originLat = _currentPosition!.latitude;
      final originLng = _currentPosition!.longitude;
      url = 'https://www.google.com/maps/dir/?api=1'
          '&origin=$originLat,$originLng'
          '&destination=$lat,$lng'
          '&travelmode=driving';
    } else {
      url = 'https://www.google.com/maps/search/?api=1&query=$lat,$lng';
    }
    final uri = Uri.parse(url);
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  IconData _nextIcon(String status) {
    switch (status) {
      case 'en_route':
        return Icons.directions_car;
      case 'arrived_on_scene':
        return Icons.location_on;
      case 'operation_ongoing':
        return Icons.engineering;
      default:
        return Icons.check_circle_outline;
    }
  }

  String _nextLabel(String status) => _label(status).toUpperCase();
}
