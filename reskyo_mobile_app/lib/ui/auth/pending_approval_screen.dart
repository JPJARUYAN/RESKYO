import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../core/api_exception.dart';
import '../../core/app_theme.dart';
import '../../core/reskyo_logo.dart';
import '../../providers/session_provider.dart';

/// Shown to a volunteer whose account exists but has not yet been approved by
/// the CDRRMO (Chapter II 2.2.2.3 / 2.5.3.1). Responder functions stay locked
/// until approval is granted.
class PendingApprovalScreen extends StatefulWidget {
  const PendingApprovalScreen({super.key});

  @override
  State<PendingApprovalScreen> createState() => _PendingApprovalScreenState();
}

class _PendingApprovalScreenState extends State<PendingApprovalScreen> {
  Timer? _poll;
  bool _checking = false;

  @override
  void initState() {
    super.initState();
    // Approval usually happens on the dashboard while the volunteer waits, so
    // poll gently in the background and unlock automatically.
    _poll = Timer.periodic(
      const Duration(seconds: 20),
      (_) => _check(silent: true),
    );
  }

  @override
  void dispose() {
    _poll?.cancel();
    super.dispose();
  }

  Future<void> _check({bool silent = false}) async {
    if (_checking) return;
    setState(() => _checking = true);
    try {
      await context.read<SessionProvider>().refreshProfile();
    } on ApiException catch (e) {
      if (mounted && !silent) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(e.message)),
        );
      }
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  Future<void> _logout() =>
      context.read<SessionProvider>().logout();

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    final ink = dark ? RkColors.inkDark : RkColors.ink;
    final muted = dark ? RkColors.mutedDark : RkColors.muted;
    final card = dark ? RkColors.cardDark : RkColors.card;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(28),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 460),
              child: Card(
                color: card,
                elevation: 0,
                child: Padding(
                  padding: const EdgeInsets.all(28),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: [
                      const ReskyoMark(size: 64),
                      const SizedBox(height: 20),
                      Text(
                        'Approval pending',
                        style: TextStyle(
                          fontSize: 22,
                          fontWeight: FontWeight.w700,
                          fontFamily: RkColors.displayFont,
                          color: ink,
                        ),
                      ),
                      const SizedBox(height: 10),
                      Text(
                        'Your volunteer responder account is waiting for '
                        'CDRRMO approval. This screen unlocks automatically '
                        'once your profile has been reviewed.',
                        textAlign: TextAlign.center,
                        style: TextStyle(color: muted, height: 1.5),
                      ),
                      const SizedBox(height: 22),
                      FilledButton.icon(
                        onPressed: _checking ? null : _check,
                        icon: _checking
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Icon(Icons.refresh),
                        label: Text(_checking ? 'Checking…' : 'Check again'),
                      ),
                      const SizedBox(height: 8),
                      TextButton(
                        onPressed: _checking ? null : _logout,
                        child: const Text('Log out'),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
