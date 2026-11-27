import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/reskyo_logo.dart';
import '../../providers/lookup_provider.dart';
import '../../providers/responder_provider.dart';
import '../../providers/session_provider.dart';
import '../../providers/theme_provider.dart';
import '../resident/report_screen.dart';
import '../widgets/alerts_list.dart';
import 'dispatch_list_screen.dart';
import 'profile_screen.dart';

class ResponderShell extends StatefulWidget {
  const ResponderShell({super.key});

  @override
  State<ResponderShell> createState() => _ResponderShellState();
}

class _ResponderShellState extends State<ResponderShell> {
  int _index = 0;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<ResponderProvider>().refresh();
      // Chapter II 2.5.1.3: responders can also file a report for an incident
      // they personally witness, so the report form needs the same lookups
      // (incident types + barangays) that the resident shell loads.
      context.read<LookupProvider>().load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final userName = context.watch<SessionProvider>().user?.name;

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            const ReskyoMark(size: 26),
            const SizedBox(width: 10),
            const Text('RESKYO Responder'),
            const Spacer(),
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
          const DispatchListScreen(),
          ReportScreen(userName: userName),
          const AlertsList(),
          const ProfileScreen(),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.local_police_outlined),
            selectedIcon: Icon(Icons.local_police),
            label: 'Dispatches',
          ),
          NavigationDestination(
            icon: Icon(Icons.add_circle_outline),
            selectedIcon: Icon(Icons.add_circle),
            label: 'Report',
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
