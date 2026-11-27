import 'package:flutter/material.dart';

import '../core/secure_storage.dart';

/// Persists the light / dark choice from the Chapter III showcase and exposes
/// the active [ThemeMode] to the app. Defaults to the system preference.
class ThemeProvider extends ChangeNotifier {
  ThemeProvider() {
    _restore();
  }

  ThemeMode _mode = ThemeMode.system;

  ThemeMode get mode => _mode;

  Future<void> _restore() async {
    try {
      final stored = await SecureStorage.instance.readThemeMode();
      final parsed = ThemeMode.values.asNameMap()[stored];
      if (parsed != null) {
        _mode = parsed;
        notifyListeners();
      }
    } catch (_) {
      // Storage unavailable — fall back to the system default.
    }
  }

  Future<void> setMode(ThemeMode mode) async {
    if (mode == _mode) return;
    _mode = mode;
    notifyListeners();
    try {
      await SecureStorage.instance.writeThemeMode(mode.name);
    } catch (_) {
      // Non-fatal: the choice simply won't persist across restarts.
    }
  }

  Future<void> toggle() async {
    final next = _mode == ThemeMode.dark ? ThemeMode.light : ThemeMode.dark;
    await setMode(next);
  }
}
