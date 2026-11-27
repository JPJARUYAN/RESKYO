import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/app_theme.dart';
import '../../models/incident.dart';
import '../../models/pending_report.dart';
import '../../models/status_catalog.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/resident_provider.dart';
import '../../services/offline_queue.dart';
import '../widgets/empty_state.dart';
import '../widgets/status_chip.dart';
import 'incident_detail_screen.dart';

class TrackScreen extends StatefulWidget {
  const TrackScreen({super.key});

  @override
  State<TrackScreen> createState() => _TrackScreenState();
}

class _TrackScreenState extends State<TrackScreen> {
  List<PendingReport> _pending = [];

  @override
  void initState() {
    super.initState();
    _loadPending();
  }

  Future<void> _loadPending() async {
    final rows = await OfflineQueue.instance.all();
    if (!mounted) return;
    setState(() {
      _pending = rows.where((r) => r.state != 'sent').toList();
    });
  }

  Future<void> _refresh() async {
    final resident = context.read<ResidentProvider>();
    await _loadPending();
    await resident.refresh();
  }

  @override
  Widget build(BuildContext context) {
    final resident = context.watch<ResidentProvider>();

    if (resident.loading && resident.reports.isEmpty && _pending.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    final sections = <Widget>[
      if (_pending.isNotEmpty) ...[
        _SectionLabel('Saving to send (${_pending.length})'),
        ..._pending.map(_pendingCard),
      ],
      _SectionLabel('My reports'),
      if (resident.reports.isEmpty && _pending.isEmpty)
        const EmptyState(
          icon: Icons.assignment_outlined,
          title: 'No reports yet',
          subtitle:
              'Reports you submit will appear here so you can track their status.',
        )
      else
        ...resident.reports.map(_incidentCard),
      const SizedBox(height: 24),
    ];

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.only(bottom: 16),
        children: sections,
      ),
    );
  }

  Widget _pendingCard(PendingReport report) {
    final lookup = context.read<LookupProvider>();
    final syncing = report.state == 'sending';
    final sms = report.isSmsFallback;
    return _HistoryCard(
      title: lookup.incidentTypeName(report.incidentTypeId),
      meta: syncing
          ? 'Sending to the CDRRMO…'
          : sms
              ? 'Sent by SMS - will sync when back online'
              : 'Saved on your device - will send when back online',
      trailing: syncing
          ? const SizedBox(
              width: 18,
              height: 18,
              child: CircularProgressIndicator(strokeWidth: 2),
            )
          : sms
              ? const StatusChip(label: 'SMS sent', color: RkColors.teal)
              : const StatusChip(label: 'Pending', color: RkColors.amber),
      leading: Icon(
        syncing
            ? Icons.sync
            : sms
                ? Icons.sms_outlined
                : Icons.cloud_upload_outlined,
        color: sms ? RkColors.teal : RkColors.amber,
        size: 20,
      ),
    );
  }

  Widget _incidentCard(Incident incident) {
    final lookup = context.read<LookupProvider>();
    final status = StatusCatalog.resident(incident.status);
    final barangay = incident.barangay?.name.isNotEmpty == true
        ? incident.barangay!.name
        : null;
    final meta = [if (barangay != null) barangay, _formatDate(incident.createdAt)]
        .join(' · ');

    return _HistoryCard(
      title: lookup.incidentTypeName(incident.incidentTypeId),
      meta: meta,
      trailing: StatusChip(label: status.label, color: status.color),
      leading: Icon(Icons.emergency, color: RkColors.primary, size: 20),
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute(
          builder: (_) => IncidentDetailScreen(incidentId: incident.id),
        ),
      ),
    );
  }

  String _formatDate(DateTime? dt) {
    if (dt == null) return '';
    final local = dt.toLocal();
    final h = local.hour.toString().padLeft(2, '0');
    final m = local.minute.toString().padLeft(2, '0');
    return '${local.month}/${local.day}/${local.year} $h:$m';
  }
}

class _SectionLabel extends StatelessWidget {
  const _SectionLabel(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(18, 12, 18, 4),
      child: Text(
        text,
        style: TextStyle(
          fontWeight: FontWeight.w700,
          fontSize: 12,
          letterSpacing: 0.12,
          color: context.rkMuted,
        ),
      ),
    );
  }
}

class _HistoryCard extends StatelessWidget {
  const _HistoryCard({
    required this.title,
    required this.meta,
    required this.trailing,
    required this.leading,
    this.onTap,
  });

  final String title;
  final String meta;
  final Widget trailing;
  final Widget leading;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(13),
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 13),
          child: Row(
            children: [
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: context.rkFieldFill,
                  borderRadius: BorderRadius.circular(11),
                ),
                child: Center(child: leading),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w600,
                        fontFamily: RkColors.displayFont,
                        color: context.rkInk,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      meta,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(color: context.rkMuted, fontSize: 12),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 10),
              trailing,
            ],
          ),
        ),
      ),
    );
  }
}
