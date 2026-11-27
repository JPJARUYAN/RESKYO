import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'core/app_theme.dart';
import 'providers/lookup_provider.dart';
import 'providers/prone_area_provider.dart';
import 'providers/responder_provider.dart';
import 'providers/resident_provider.dart';
import 'providers/session_provider.dart';
import 'providers/theme_provider.dart';
import 'services/fcm_service.dart';
import 'ui/auth/login_screen.dart';
import 'ui/auth/onboarding_screen.dart';
import 'ui/auth/pending_approval_screen.dart';
import 'ui/auth/splash_screen.dart';
import 'ui/responder/responder_shell.dart';
import 'ui/resident/resident_shell.dart';

class ReskyoApp extends StatelessWidget {
  const ReskyoApp({
    super.key,
    required this.session,
    required this.lookup,
    required this.resident,
    required this.responder,
    required this.proneArea,
    required this.fcm,
    required this.theme,
  });

  final SessionProvider session;
  final LookupProvider lookup;
  final ResidentProvider resident;
  final ResponderProvider responder;
  final ProneAreaProvider proneArea;
  final FcmService fcm;
  final ThemeProvider theme;

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider.value(value: session),
        ChangeNotifierProvider.value(value: lookup),
        ChangeNotifierProvider.value(value: resident),
        ChangeNotifierProvider.value(value: responder),
        ChangeNotifierProvider.value(value: proneArea),
        ChangeNotifierProvider.value(value: fcm),
        ChangeNotifierProvider.value(value: theme),
      ],
      child: Consumer<ThemeProvider>(
        builder: (context, theme, _) {
          return MaterialApp(
            title: 'RESKYO',
            debugShowCheckedModeBanner: false,
            theme: buildAppTheme(),
            darkTheme: buildAppDarkTheme(),
            themeMode: theme.mode,
            home: const RootGate(),
          );
        },
      ),
    );
  }
}

/// Routes by session state; unauthenticated users see onboarding once, then
/// the login screen.
class RootGate extends StatelessWidget {
  const RootGate({super.key});

  @override
  Widget build(BuildContext context) {
    final session = context.watch<SessionProvider>();
    final theme = context.watch<ThemeProvider>();

    final Widget home;
    if (!session.initialized) {
      home = const SplashScreen();
    } else if (session.isAuthenticated && session.user!.isResponder) {
      home = session.user!.isApprovedResponder
          ? const ResponderShell()
          : const PendingApprovalScreen();
    } else if (session.isAuthenticated) {
      home = const ResidentShell();
    } else {
      home = OnboardingGate(themeMode: theme.mode);
    }

    return home;
  }
}

/// Shows onboarding on first launch, then the login screen. Once the user has
/// seen it (or is logged in), it resolves to [LoginScreen].
class OnboardingGate extends StatefulWidget {
  const OnboardingGate({super.key, required this.themeMode});

  final ThemeMode themeMode;

  @override
  State<OnboardingGate> createState() => _OnboardingGateState();
}

class _OnboardingGateState extends State<OnboardingGate> {
  bool _resolved = false;
  bool _showOnboarding = false;

  @override
  void initState() {
    super.initState();
    _resolve();
  }

  Future<void> _resolve() async {
    final seen = await OnboardingStore.instance.hasSeen();
    if (!mounted) return;
    setState(() {
      _showOnboarding = !seen;
      _resolved = true;
    });
  }

  @override
  Widget build(BuildContext context) {
    if (!_resolved) {
      return const Scaffold(
        body: Center(child: CircularProgressIndicator()),
      );
    }
    return _showOnboarding
        ? OnboardingScreen(
            onDone: () async {
              await OnboardingStore.instance.markSeen();
              if (!mounted) return;
              setState(() => _showOnboarding = false);
            },
          )
        : const LoginScreen();
  }
}
