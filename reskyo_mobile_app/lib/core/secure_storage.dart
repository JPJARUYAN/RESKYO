import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../models/user.dart';

/// Wraps flutter_secure_storage for the Sanctum token + cached profile.
///
/// Every call is defensive: a reinstalled APK can invalidate the Android
/// keystore key behind the plugin ("Key mismatch detected during cipher
/// initialization"), which surfaces as a PlatformException on read/write.
/// Those must never escape into the app, or a background process restore /
/// cold start after an auto-reinstall would crash. Failures degrade to null /
/// no-op instead.
class SecureStorage {
  SecureStorage._();

  static final SecureStorage instance = SecureStorage._();

  static const _storage = FlutterSecureStorage(
    aOptions: AndroidOptions(),
  );

  static const _tokenKey = 'rk_token';
  static const _userKey = 'rk_user';
  static const _themeKey = 'rk_theme_mode';
  static const _onboardingKey = 'rk_onboarding_seen';
  static const _apiBaseUrlKey = 'rk_api_base_url';
  static const _lastCompiledBaseUrlKey = 'rk_last_compiled_base_url';

  Future<String?> readToken() => _read(_tokenKey);

  Future<void> saveToken(String token) => _write(_tokenKey, token);

  Future<String?> readApiBaseUrl() => _read(_apiBaseUrlKey);

  Future<void> writeApiBaseUrl(String url) => _write(_apiBaseUrlKey, url);

  Future<String?> readLastCompiledBaseUrl() => _read(_lastCompiledBaseUrlKey);

  Future<void> writeLastCompiledBaseUrl(String url) =>
      _write(_lastCompiledBaseUrlKey, url);

  Future<String?> readThemeMode() => _read(_themeKey);

  Future<void> writeThemeMode(String mode) => _write(_themeKey, mode);

  Future<bool> hasSeenOnboarding() async {
    final value = await _read(_onboardingKey);
    return value == '1';
  }

  Future<void> markOnboardingSeen() => _write(_onboardingKey, '1');

  Future<User?> readUser() async {
    final raw = await _read(_userKey);
    if (raw == null) return null;
    try {
      return User.fromJson(jsonDecode(raw) as Map<String, dynamic>);
    } catch (_) {
      return null;
    }
  }

  Future<void> writeUser(User user) =>
      _write(_userKey, jsonEncode(user.toJson()));

  Future<void> clear() async {
    await _delete(_tokenKey);
    await _delete(_userKey);
  }

  Future<String?> _read(String key) async {
    try {
      return await _storage.read(key: key);
    } catch (_) {
      return null;
    }
  }

  Future<void> _write(String key, String value) async {
    try {
      await _storage.write(key: key, value: value);
    } catch (_) {
      // Non-fatal: the value simply won't persist across restarts.
    }
  }

  Future<void> _delete(String key) async {
    try {
      await _storage.delete(key: key);
    } catch (_) {
      // Non-fatal: a stale key is harmless.
    }
  }
}
