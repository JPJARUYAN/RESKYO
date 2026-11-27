import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/app_theme.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/resident_provider.dart';
import '../../providers/session_provider.dart';
import '../widgets/server_url_tile.dart';
import '../widgets/status_chip.dart';

/// Resident-facing profile: account info, reporting stats (the Phase 0
/// "Reporter" blocks), and logout.
class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  Future<void> _logout(BuildContext context) async {
    final session = context.read<SessionProvider>();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Log out'),
        content: const Text('Log out of RESKYO?'),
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
    final resident = context.watch<ResidentProvider>();
    final lookup = context.watch<LookupProvider>();

    final barangayName = lookup.barangayName(user.resident?.barangayId);
    final reports = resident.reports;
    final active =
        reports.where((i) => i.status == 'dispatched' || i.status == 'ongoing').length;
    final pending =
        reports.where((i) => i.status == 'pending_verification').length;
    final resolved = reports.where((i) => i.status == 'resolved').length;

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
                          style: TextStyle(color: context.rkMuted)),
                      const SizedBox(height: 6),
                      Row(
                        children: [
                          const StatusChip(label: 'Resident', color: RkColors.blue),
                          if (barangayName.isNotEmpty) ...[
                            const SizedBox(width: 8),
                            StatusChip(label: barangayName, color: RkColors.teal),
                          ],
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
            'My activity',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        Card(
          child: Padding(
            padding: const EdgeInsets.symmetric(vertical: 16),
            child: Row(
              children: [
                _statCell('Active', '$active', RkColors.blue),
                _divider(context),
                _statCell('Pending', '$pending', RkColors.amber),
                _divider(context),
                _statCell('Resolved', '$resolved', RkColors.green),
              ],
            ),
          ),
        ),
        const Padding(
          padding: EdgeInsets.fromLTRB(4, 16, 4, 8),
          child: Text(
            'Account',
            style: TextStyle(fontWeight: FontWeight.w800, fontSize: 13),
          ),
        ),
        Card(
          child: Column(
            children: [
              _infoRow(context, 'Name', user.name),
              _rowDivider(context),
              _infoRow(context, 'Email', user.email),
              _rowDivider(context),
              _infoRow(context, 'Role', 'Resident'),
              if (barangayName.isNotEmpty) ...[
                _rowDivider(context),
                _infoRow(context, 'Barangay', barangayName),
              ],
              if (user.resident?.phone?.isNotEmpty == true) ...[
                _rowDivider(context),
                _infoRow(context, 'Phone', user.resident!.phone!),
              ],
              if (user.resident?.address?.isNotEmpty == true) ...[
                _rowDivider(context),
                _infoRow(context, 'Address', user.resident!.address!),
              ],
            ],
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
          onPressed: () => _logout(context),
          icon: const Icon(Icons.logout),
          label: const Text('Log out'),
          style: OutlinedButton.styleFrom(foregroundColor: RkColors.primary),
        ),
        const SizedBox(height: 32),
      ],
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

  Widget _divider(BuildContext context) =>
      Container(width: 1, height: 36, color: context.rkBorder);

  Widget _infoRow(BuildContext context, String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 88,
            child: Text(
              label,
              style: TextStyle(color: context.rkMuted, fontSize: 13),
            ),
          ),
          Expanded(
            child: Text(
              value,
              textAlign: TextAlign.end,
              style: TextStyle(
                  color: context.rkInk,
                  fontSize: 13.5,
                  fontWeight: FontWeight.w600),
            ),
          ),
        ],
      ),
    );
  }

  Widget _rowDivider(BuildContext context) =>
      Divider(height: 1, thickness: 1, color: context.rkBorder);
}
