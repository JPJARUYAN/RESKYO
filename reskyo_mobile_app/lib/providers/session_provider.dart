import 'package:flutter/foundation.dart';

import '../core/api_client.dart';
import '../core/secure_storage.dart';
import '../models/user.dart';
import '../services/auth_service.dart';
import '../services/fcm_service.dart';

/// Holds the Sanctum token + user, restores the session from secure storage,
/// and wires the token (and FCM registration) after login/register.
class SessionProvider extends ChangeNotifier {
  SessionProvider({required AuthService authService, required FcmService fcmService})
      : _auth = authService,
        _fcm = fcmService;

  final AuthService _auth;
  final FcmService _fcm;

  User? _user;
  String? _token;
  bool _initialized = false;

  User? get user => _user;
  String? get token => _token;
  bool get initialized => _initialized;
  bool get isAuthenticated => _token != null && _user != null;

  Future<void> restore() async {
    final storedToken = await SecureStorage.instance.readToken();
    final storedUser = await SecureStorage.instance.readUser();
    if (storedToken != null && storedUser != null) {
      _token = storedToken;
      _user = storedUser;
      ApiClient.instance.setToken(storedToken);
      // A reinstalled app has a brand-new FCM token; re-register it so the
      // server stops addressing the previous (dead) token.
      final fcmToken = _fcm.token;
      if (fcmToken != null) {
        try {
          await _auth.registerDeviceToken(token: fcmToken);
        } catch (_) {
          // Best-effort; a later token refresh or login will recover.
        }
      }
    }
    _initialized = true;
    notifyListeners();
  }

  Future<void> login({required String email, required String password}) async {
    final result = await _auth.login(email: email, password: password);
    await _apply(result.token, result.user);
  }

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required String role,
    String? phone,
    String? address,
    int? barangayId,
    List<String> skills = const [],
  }) async {
    final result = await _auth.register(
      name: name,
      email: email,
      password: password,
      role: role,
      phone: phone,
      address: address,
      barangayId: barangayId,
      skills: skills,
    );
    await _apply(result.token, result.user);
  }

  /// Pulls the latest role/approval state from the server. The pending-approval
  /// screen uses this to detect that the CDRRMO has approved the account.
  Future<User> refreshProfile() async {
    final user = await _auth.me();
    _user = user;
    await SecureStorage.instance.writeUser(user);
    notifyListeners();
    return user;
  }

  Future<void> _apply(String token, User user) async {
    _token = token;
    _user = user;
    ApiClient.instance.setToken(token);
    await SecureStorage.instance.saveToken(token);
    await SecureStorage.instance.writeUser(user);

    final fcmToken = _fcm.token;
    if (fcmToken != null) {
      try {
        await _auth.registerDeviceToken(token: fcmToken);
      } catch (_) {
        // Push registration is best-effort; auth must still succeed.
      }
    }
    notifyListeners();
  }

  /// Persists an updated user profile (e.g. after an availability or location
  /// toggle) so the UI and restored session stay in sync with the server.
  Future<void> updateUser(User user) async {
    _user = user;
    await SecureStorage.instance.writeUser(user);
    notifyListeners();
  }

  Future<void> logout() async {
    final hadToken = _token;
    _token = null;
    _user = null;
    ApiClient.instance.clearToken();
    await SecureStorage.instance.clear();
    if (hadToken != null) {
      try {
        await _auth.logout();
      } catch (_) {
        // Revoking remotely is best-effort.
      }
    }
    notifyListeners();
  }
}
