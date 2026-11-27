import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/app_theme.dart';
import '../../models/push_alert.dart';
import '../../services/fcm_service.dart';
import '../../services/notification_api_service.dart';
import 'empty_state.dart';

/// Shared in-app alert feed for both roles. Merges persisted backend
/// notifications with live FCM foreground messages, sorted newest first.
class AlertsList extends StatefulWidget {
  const AlertsList({super.key});

  @override
  State<AlertsList> createState() => _AlertsListState();
}

class _AlertsListState extends State<AlertsList> {
  final _apiService = NotificationApiService(ApiClient.instance);
  List<PushAlert> _persisted = [];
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
      _persisted = await _apiService.fetchNotifications();
    } catch (e) {
      _error = 'Could not load notifications.';
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  /// Merge persisted + live FCM alerts, deduplicating by title+body,
  /// sorted newest first.
  List<PushAlert> _merged(List<PushAlert> live) {
    final seen = <String>{};
    final all = <PushAlert>[];

    for (final a in live) {
      final key = '${a.title}|${a.body}';
      if (seen.add(key)) all.add(a);
    }
    for (final a in _persisted) {
      final key = '${a.title}|${a.body}';
      if (seen.add(key)) all.add(a);
    }

    all.sort((a, b) => b.receivedAt.compareTo(a.receivedAt));
    return all;
  }

  @override
  Widget build(BuildContext context) {
    final fcm = FcmService.instance;
    return ListenableBuilder(
      listenable: fcm,
      builder: (context, _) {
        final merged = _merged(fcm.alerts);
        if (_loading) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(32),
              child: CircularProgressIndicator(),
            ),
          );
        }
        if (merged.isEmpty) {
          return RefreshIndicator(
            onRefresh: _load,
            child: ListView(
              children: [
                const SizedBox(height: 120),
                EmptyState(
                  icon: _error == null
                      ? Icons.notifications_none
                      : Icons.cloud_off,
                  title: _error == null ? 'No alerts yet' : 'Could not load alerts',
                  subtitle: _error ??
                      'Push notifications for your reports and dispatches will appear here.',
                ),
              ],
            ),
          );
        }
        return RefreshIndicator(
          onRefresh: () async {
            fcm.clear();
            await _load();
          },
          child: ListView.builder(
            padding: const EdgeInsets.only(top: 8, bottom: 24),
            itemCount: merged.length + 1,
            itemBuilder: (context, index) {
              if (index == 0) {
                return Align(
                  alignment: Alignment.centerRight,
                  child: Padding(
                    padding: const EdgeInsets.only(right: 16, bottom: 4),
                    child: TextButton.icon(
                      onPressed: () {
                        fcm.clear();
                        _load();
                      },
                      icon: const Icon(Icons.delete_outline, size: 18),
                      label: const Text('Clear all'),
                    ),
                  ),
                );
              }
              final alert = merged[index - 1];
              return _AlertTile(alert: alert);
            },
          ),
        );
      },
    );
  }
}

class _AlertTile extends StatelessWidget {
  const _AlertTile({required this.alert});

  final PushAlert alert;

  @override
  Widget build(BuildContext context) {
    final type = alert.data['type'] ?? '';
    final isDispatch = type == 'dispatch' ||
        alert.title.toLowerCase().contains('dispatch') ||
        alert.title.toLowerCase().contains('new dispatch');
    final color = isDispatch ? RkColors.amber : RkColors.primary;
    final incidentType = alert.data['incident_type'];
    final location = alert.data['location'] ?? alert.data['barangay'];
    final dark = Theme.of(context).brightness == Brightness.dark;
    final muted = dark ? RkColors.mutedDark : RkColors.muted;

    final timeAgo = _formatTimeAgo(alert.receivedAt);

    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Container(
              width: 42,
              height: 42,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(
                isDispatch ? Icons.local_police : Icons.emergency,
                color: color,
                size: 20,
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          alert.title,
                          style: const TextStyle(
                            fontWeight: FontWeight.w700,
                            fontFamily: RkColors.displayFont,
                          ),
                        ),
                      ),
                      Text(
                        timeAgo,
                        style: TextStyle(
                          fontSize: 11,
                          color: muted,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    alert.body,
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (incidentType != null || location != null) ...[
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 6,
                      runSpacing: 4,
                      children: [
                        if (incidentType != null)
                          _Tag(
                            icon: Icons.category_outlined,
                            label: incidentType,
                            color: color,
                            muted: muted,
                          ),
                        if (location != null)
                          _Tag(
                            icon: Icons.place_outlined,
                            label: location,
                            color: color,
                            muted: muted,
                          ),
                      ],
                    ),
                  ],
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  String _formatTimeAgo(DateTime dt) {
    final diff = DateTime.now().difference(dt);
    if (diff.inSeconds < 60) return 'Just now';
    if (diff.inMinutes < 60) return '${diff.inMinutes}m ago';
    if (diff.inHours < 24) return '${diff.inHours}h ago';
    if (diff.inDays < 7) return '${diff.inDays}d ago';
    return '${dt.month}/${dt.day}/${dt.year}';
  }
}

class _Tag extends StatelessWidget {
  const _Tag({
    required this.icon,
    required this.label,
    required this.color,
    required this.muted,
  });

  final IconData icon;
  final String label;
  final Color color;
  final Color muted;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 12, color: color),
          const SizedBox(width: 4),
          Text(
            label,
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w600,
              color: color,
            ),
          ),
        ],
      ),
    );
  }
}
