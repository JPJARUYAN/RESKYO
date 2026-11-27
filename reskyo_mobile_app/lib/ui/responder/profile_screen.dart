import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/app_theme.dart';
import '../../core/geo_math.dart';
import '../../models/status_catalog.dart';
import '../../models/user.dart';
import '../../providers/responder_provider.dart';
import '../../providers/session_provider.dart';
import '../../services/geo_service.dart';
import '../widgets/server_url_tile.dart';
import '../widgets/status_chip.dart';

class ProfileScreen extends StatefulWidget {
  const ProfileScreen({super.key});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  bool _sendingLocation = false;

  static const _availabilityOptions = ['available', 'currently_responding', 'unavailable'];

  Future<void> _toggleAvailability(String status) async {
    final profile = await context.read<ResponderProvider>().setAvailability(status);
    if (!mounted) return;
    if (profile != null) _applyProfile(profile);
    final statusInfo = StatusCatalog.availability(status);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text('Status: ${statusInfo.label}')),
    );
  }

  void _applyProfile(ResponderProfile profile) {
    final session = context.read<SessionProvider>();
    final user = session.user;
    if (user == null || user.volunteerResponder == null) return;
    session.updateUser(user.copyWith(volunteerResponder: profile));
  }

  Future<void> _sendLocation() async {
    setState(() => _sendingLocation = true);
    final position = await GeoService.instance.currentPosition();
    if (!mounted) return;
    if (position == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Location unavailable. Check GPS settings.')),
      );
      setState(() => _sendingLocation = false);
      return;
    }
    final profile = await context.read<ResponderProvider>().reportLocation(
          latitude: position.latitude,
          longitude: position.longitude,
        );
    if (!mounted) return;
    setState(() => _sendingLocation = false);
    if (profile != null) _applyProfile(profile);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          'Location sent: ${position.latitude.toStringAsFixed(5)}, '
          '${position.longitude.toStringAsFixed(5)}',
        ),
      ),
    );
  }

  Future<void> _logout() async {
    final session = context.read<SessionProvider>();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Log out'),
        content: const Text('Log out of RESKYO Responder?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Log out'),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      await session.logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final session = context.watch<SessionProvider>();
    final user = session.user!;
    final availability =
        user.volunteerResponder?.availabilityStatus ?? 'available';
    final dark = Theme.of(context).brightness == Brightness.dark;
    final muted = dark ? RkColors.mutedDark : RkColors.muted;
    // Rebuild when the dispatch history refreshes so stats stay current.
    context.watch<ResponderProvider>();
    final stats = _statsOf(context);

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              children: [
                CircleAvatar(
                  radius: 28,
                  backgroundColor: RkColors.navy,
                  child: Text(
                    user.name.isEmpty ? '?' : user.name[0].toUpperCase(),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 24,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        user.name,
                        style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                            fontFamily: RkColors.displayFont),
                      ),
                      Text(user.email,
                          style: TextStyle(color: muted)),
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          StatusChip(
                            label: 'Responder',
                            color: RkColors.blue,
                          ),
                          const SizedBox(width: 8),
                          StatusChip(
                            label: StatusCatalog.availability(availability).label,
                            color: StatusCatalog.availability(availability).color,
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
        const Padding(
          padding: EdgeInsets.fromLTRB(4, 16, 4, 8),
          child: Text(
            'Stats',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Row(
              children: [
                _statCell('Responded', '${stats.responded}', RkColors.teal),
                _divider(),
                _statCell('On-time', stats.onTimeLabel, RkColors.amber),
                _divider(),
                _statCell('Distance', stats.distanceLabel, RkColors.blue),
              ],
            ),
          ),
        ),
        const Padding(
          padding: EdgeInsets.fromLTRB(4, 16, 4, 8),
          child: Text(
            'Availability',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: SegmentedButton<String>(
              segments: _availabilityOptions
                  .map((o) => ButtonSegment(
                        value: o,
                        label: Text(StatusCatalog.availability(o).label),
                      ))
                  .toList(),
              selected: {availability},
              onSelectionChanged: (selection) =>
                  _toggleAvailability(selection.first),
            ),
          ),
        ),
        const Padding(
          padding: EdgeInsets.fromLTRB(4, 16, 4, 8),
          child: Text(
            'Location',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Share your live GPS position so the CDRRMO can match you to '
                  'nearby incidents.',
                  style: TextStyle(color: RkColors.muted, fontSize: 13),
                ),
                const SizedBox(height: 12),
                FilledButton.icon(
                  onPressed: _sendingLocation ? null : _sendLocation,
                  icon: _sendingLocation
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.gps_fixed),
                  label: Text(_sendingLocation ? 'Sending…' : 'Send my location'),
                ),
              ],
            ),
          ),
        ),
        const Padding(
          padding: EdgeInsets.fromLTRB(4, 16, 4, 8),
          child: Text(
            'Connection',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        const Card(child: ServerUrlTile()),
        const SizedBox(height: 24),
        OutlinedButton.icon(
          onPressed: _logout,
          icon: const Icon(Icons.logout),
          label: const Text('Log out'),
          style: OutlinedButton.styleFrom(foregroundColor: RkColors.primary),
        ),
        const SizedBox(height: 32),
      ],
    );
  }

  /// Aggregate responder stats from the local dispatch history: incidents
  /// completed, on-time completion rate (within 60 min of assignment), and
  /// straight-line distance covered across completed incidents.
  ({int responded, String onTimeLabel, String distanceLabel}) _statsOf(
      BuildContext context) {
    final assignments = context.read<ResponderProvider>().assignments;
    final completed = assignments
        .where((d) => d.status == 'incident_completed')
        .toList();

    var onTime = 0;
    var km = 0.0;
    for (final dispatch in completed) {
      final start = dispatch.assignedAt ?? dispatch.completedAt;
      final end = dispatch.completedAt;
      if (start != null && end != null) {
        final mins = end.difference(start).inMinutes;
        if (mins <= 60) onTime++;
      }
      final lat = dispatch.incident?.latitude;
      final lng = dispatch.incident?.longitude;
      if (lat != null && lng != null) {
        ResponderProfile? profile;
        try {
          profile = context
              .read<SessionProvider>()
              .user
              ?.volunteerResponder;
        } catch (_) {
          profile = null;
        }
        final rLat = profile?.currentLatitude;
        final rLng = profile?.currentLongitude;
        if (rLat != null && rLng != null) {
          km += haversineKm(rLat, rLng, lat, lng);
        }
      }
    }

    final rate = completed.isEmpty
        ? '—'
        : '${(onTime / completed.length * 100).round()}%';
    return (
      responded: completed.length,
      onTimeLabel: rate,
      distanceLabel: km <= 0 ? '—' : formatDistance(km),
    );
  }

  Widget _statCell(String label, String value, Color color) {
    return Expanded(
      child: Column(
        children: [
          Text(
            value,
            style: TextStyle(
              fontFamily: RkColors.displayFont,
              fontSize: 20,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            label,
            style: const TextStyle(
                fontSize: 11, color: RkColors.muted, letterSpacing: 0.1),
          ),
        ],
      ),
    );
  }

  Widget _divider() =>
      Container(width: 1, height: 36, color: RkColors.border);
}
