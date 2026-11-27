import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/api_config.dart';
import '../../core/app_theme.dart';
import '../../core/api_exception.dart';
import '../../models/incident.dart';
import '../../models/status_catalog.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/resident_provider.dart';
import '../widgets/fullscreen_photo.dart';
import '../widgets/status_chip.dart';

class IncidentDetailScreen extends StatefulWidget {
  const IncidentDetailScreen({super.key, required this.incidentId});

  final int incidentId;

  @override
  State<IncidentDetailScreen> createState() => _IncidentDetailScreenState();
}

class _IncidentDetailScreenState extends State<IncidentDetailScreen> {
  Incident? _incident;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final incident = await context.read<ResidentProvider>().details(widget.incidentId);
      if (!mounted) return;
      setState(() => _incident = incident);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _openMap(Incident incident) async {
    final lat = incident.latitude;
    final lng = incident.longitude;
    if (lat == null || lng == null) return;
    final uri = Uri.parse(
        'https://www.google.com/maps/search/?api=1&query=$lat,$lng');
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    final lookup = context.read<LookupProvider>();
    return Scaffold(
      appBar: AppBar(title: const Text('Report details')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : _buildContent(lookup),
    );
  }

  Widget _buildContent(LookupProvider lookup) {
    final incident = _incident!;
    final status = StatusCatalog.resident(incident.status);

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      children: [
        Card(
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
                        lookup.incidentTypeName(incident.incidentTypeId),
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
                if (incident.barangay?.name.isNotEmpty ?? false) ...[
                  const SizedBox(height: 4),
                  Text(incident.barangay!.name,
                      style: TextStyle(color: context.rkMuted, fontSize: 13)),
                ],
                if (incident.photo case final photoPath?) ...[
                  const SizedBox(height: 10),
                  GestureDetector(
                    onTap: () => showFullscreenPhoto(
                      context,
                      url: _photoUrl(photoPath),
                      title: lookup.incidentTypeName(incident.incidentTypeId),
                    ),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(10),
                      child: Image.network(
                        _photoUrl(photoPath),
                        height: 220,
                        width: double.infinity,
                        fit: BoxFit.cover,
                        loadingBuilder: (_, child, progress) {
                          if (progress == null) return child;
                          return Container(
                            height: 220,
                            color: context.rkCanvas,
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
                          height: 220,
                          color: context.rkCanvas,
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
                if (incident.description?.isNotEmpty ?? false) ...[
                  const SizedBox(height: 10),
                  Text(
                    incident.description!,
                    style: const TextStyle(fontSize: 14, height: 1.4),
                  ),
                ],
                if (incident.latitude != null) ...[
                  const SizedBox(height: 10),
                  Row(
                    children: [
                      Icon(Icons.location_on_outlined,
                          size: 18, color: context.rkMuted),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          '${incident.latitude!.toStringAsFixed(5)}, '
                          '${incident.longitude!.toStringAsFixed(5)}',
                          style: TextStyle(
                              fontFamily: 'monospace', fontSize: 13, color: context.rkInk),
                        ),
                      ),
                      TextButton.icon(
                        onPressed: () => _openMap(incident),
                        icon: const Icon(Icons.map_outlined, size: 16),
                        label: const Text('Map'),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ),
        const SizedBox(height: 8),
        Card(
          margin: EdgeInsets.zero,
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Timeline',
                  style: TextStyle(
                    fontWeight: FontWeight.w800,
                    fontSize: 15,
                    fontFamily: RkColors.displayFont,
                  ),
                ),
                const SizedBox(height: 8),
                ..._timeline(incident),
              ],
            ),
          ),
        ),
      ],
    );
  }

  String _photoUrl(String path) {
    if (path.startsWith('http')) return path;
    final base = ApiConfig.baseUrl;
    final normalized = path.startsWith('/') ? path : '/$path';
    return '$base/storage$normalized';
  }

  List<Widget> _timeline(Incident incident) {
    final updates = incident.updates.toList()..sort((a, b) {
        final at = a.createdAt;
        final bt = b.createdAt;
        if (at == null || bt == null) return 0;
        return bt.compareTo(at);
      });
    if (updates.isEmpty) {
      return [
        Card(
          child: ListTile(
            leading: Icon(Icons.history, color: context.rkMuted),
            title: const Text('No updates yet'),
            subtitle: const Text('The CDRRMO will log updates as it verifies.'),
          ),
        ),
      ];
    }
    return updates.asMap().entries.map((entry) {
      final isLast = entry.key == updates.length - 1;
      final u = entry.value;
      return _TimelineItem(
        title: u.message ?? u.eventType.replaceAll('_', ' '),
        time: _formatTime(u.createdAt),
        isLast: isLast,
      );
    }).toList();
  }

  String _formatTime(DateTime? dt) {
    if (dt == null) return '';
    final local = dt.toLocal();
    final h = local.hour.toString().padLeft(2, '0');
    final m = local.minute.toString().padLeft(2, '0');
    return '${local.month}/${local.day}/${local.year} $h:$m';
  }
}

class _TimelineItem extends StatelessWidget {
  const _TimelineItem({
    required this.title,
    required this.time,
    required this.isLast,
  });

  final String title;
  final String time;
  final bool isLast;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(left: 8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Column(
            children: [
              Container(
                width: 11,
                height: 11,
                margin: const EdgeInsets.only(top: 4),
                decoration: BoxDecoration(
                  color: RkColors.teal,
                  shape: BoxShape.circle,
                ),
              ),
              if (!isLast)
                Container(width: 2, height: 34, color: context.rkBorder),
            ],
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(bottom: 18),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w600,
                      fontFamily: RkColors.displayFont,
                      color: context.rkInk,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    time,
                    style: TextStyle(color: context.rkMuted, fontSize: 11.5),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
