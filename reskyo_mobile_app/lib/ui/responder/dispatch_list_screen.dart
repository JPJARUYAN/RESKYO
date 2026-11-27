import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api_config.dart';
import '../../core/app_theme.dart';
import '../../models/dispatch.dart';
import '../../models/status_catalog.dart';
import '../../providers/responder_provider.dart';
import '../widgets/empty_state.dart';
import '../widgets/status_chip.dart';
import 'dispatch_detail_screen.dart';

class DispatchListScreen extends StatefulWidget {
  const DispatchListScreen({super.key});

  @override
  State<DispatchListScreen> createState() => _DispatchListScreenState();
}

class _DispatchListScreenState extends State<DispatchListScreen> {
  @override
  Widget build(BuildContext context) {
    final responder = context.watch<ResponderProvider>();

    if (responder.loading && responder.assignments.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    return RefreshIndicator(
      onRefresh: responder.refresh,
      child: responder.assignments.isEmpty
          ? ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              children: const [
                SizedBox(height: 120),
                EmptyState(
                  icon: Icons.local_police_outlined,
                  title: 'No dispatches yet',
                  subtitle:
                      'When a nearby incident matches your skills and barangay, '
                      'you will be assigned here and notified by push and SMS.',
                ),
              ],
            )
          : ListView.builder(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: const EdgeInsets.only(top: 8, bottom: 24),
              itemCount: responder.assignments.length,
              itemBuilder: (context, index) {
                final dispatch = responder.assignments[index];
                return _dispatchCard(dispatch);
              },
            ),
    );
  }

  Widget _dispatchCard(Dispatch dispatch) {
    final incident = dispatch.incident;
    final typeName = incident?.incidentType?.name ?? 'Incident #${dispatch.incidentId}';
    final barangay = incident?.barangay?.name ?? '';
    final status = StatusCatalog.dispatch(dispatch.status);
    final meta = [if (barangay.isNotEmpty) barangay, _formatDate(dispatch.assignedAt)]
        .join(' · ');
    final photoPath = incident?.photo;

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 4),
      child: InkWell(
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => DispatchDetailScreen(dispatchId: dispatch.id),
          ),
        ),
        borderRadius: BorderRadius.circular(13),
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              if (photoPath != null)
                ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: Image.network(
                    _photoUrl(photoPath),
                    width: 44,
                    height: 44,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => _iconFallback(),
                  ),
                )
              else
                _iconFallback(),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      typeName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w600,
                        fontFamily: RkColors.displayFont,
                        color: context.rkInk,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      meta,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(color: context.rkMuted, fontSize: 12),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              StatusChip(label: status.label, color: status.color),
            ],
          ),
        ),
      ),
    );
  }

  Widget _iconFallback() {
    return Container(
      width: 44,
      height: 44,
      decoration: BoxDecoration(
        color: RkColors.primary.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(10),
      ),
      child: const Icon(Icons.emergency, color: RkColors.primary, size: 20),
    );
  }

  String _photoUrl(String path) {
    if (path.startsWith('http')) return path;
    final base = ApiConfig.baseUrl;
    final normalized = path.startsWith('/') ? path : '/$path';
    return '$base/storage$normalized';
  }

  String _formatDate(DateTime? dt) {
    if (dt == null) return '';
    final local = dt.toLocal();
    final h = local.hour.toString().padLeft(2, '0');
    final m = local.minute.toString().padLeft(2, '0');
    return '${local.month}/${local.day}/${local.year} $h:$m';
  }
}
