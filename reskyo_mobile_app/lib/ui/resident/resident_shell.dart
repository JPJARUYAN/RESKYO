import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/app_theme.dart';
import '../../core/reskyo_logo.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/prone_area_provider.dart';
import '../../providers/resident_provider.dart';
import '../../providers/session_provider.dart';
import '../../providers/theme_provider.dart';
import '../widgets/alerts_list.dart';
import 'prone_map_screen.dart';
import 'profile_screen.dart';
import 'report_screen.dart';
import 'track_screen.dart';

class ResidentShell extends StatefulWidget {
  const ResidentShell({super.key});

  @override
  State<ResidentShell> createState() => _ResidentShellState();
}

class _ResidentShellState extends State<ResidentShell> {
  int _index = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<LookupProvider>().load();
      context.read<ResidentProvider>().refresh();
    });
  }

  @override
  Widget build(BuildContext context) {
    final resident = context.watch<ResidentProvider>();
    final pending = resident.pendingCount;
    final userName = context.watch<SessionProvider>().user?.name;

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            const ReskyoMark(size: 26),
            const SizedBox(width: 10),
            const Text('RESKYO'),
            const Spacer(),
            if (pending > 0)
              Tooltip(
                message: resident.syncing
                    ? 'Sending reports…'
                    : '$pending report(s) waiting to send',
                child: Badge(
                  backgroundColor: RkColors.amber,
                  label: Text(
                    '$pending',
                    style: const TextStyle(fontWeight: FontWeight.w800),
                  ),
                  child: Icon(
                    resident.syncing ? Icons.sync : Icons.cloud_upload_outlined,
                    color: RkColors.amber,
                  ),
                ),
              ),
            const SizedBox(width: 4),
            IconButton(
              tooltip: 'Toggle dark mode',
              icon: Icon(
                context.watch<ThemeProvider>().mode == ThemeMode.dark
                    ? Icons.light_mode_outlined
                    : Icons.dark_mode_outlined,
              ),
              onPressed: () => context.read<ThemeProvider>().toggle(),
            ),
          ],
        ),
      ),
      body: IndexedStack(
        index: _index,
        children: [
          ReportScreen(userName: userName),
          const ProneMapScreen(),
          const TrackScreen(),
          const AlertsList(),
          const ProfileScreen(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) {
          setState(() => _index = i);
          if (i == 1) context.read<ProneAreaProvider>().refresh();
          if (i == 4) context.read<ResidentProvider>().refresh();
        },
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.add_circle_outline),
            selectedIcon: Icon(Icons.add_circle),
            label: 'Report',
          ),
          NavigationDestination(
            icon: Icon(Icons.map_outlined),
            selectedIcon: Icon(Icons.map),
            label: 'Zones',
          ),
          NavigationDestination(
            icon: Icon(Icons.history_outlined),
            selectedIcon: Icon(Icons.history),
            label: 'My Reports',
          ),
          NavigationDestination(
            icon: Icon(Icons.notifications_outlined),
            selectedIcon: Icon(Icons.notifications),
            label: 'Alerts',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline),
            selectedIcon: Icon(Icons.person),
            label: 'Profile',
          ),
        ],
      ),
    );
  }
}
