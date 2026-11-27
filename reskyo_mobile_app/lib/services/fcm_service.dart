import 'dart:async';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';

import '../models/push_alert.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  // Background messages are surfaced through local notifications by
  // Firebase itself; nothing app-specific is required here.
}

/// Owns the FCM registration token and surfaces incoming alerts to the UI.
/// Gracefully degrades when Firebase isn't configured (e.g. missing
/// google-services.json on a dev build) so the rest of the app still runs.
class FcmService extends ChangeNotifier {
  FcmService._();

  static final FcmService instance = FcmService._();

  final List<PushAlert> _alerts = [];
  String? _token;
  bool _available = false;

  List<PushAlert> get alerts => List.unmodifiable(_alerts);
  String? get token => _token;
  bool get available => _available;

  /// Callback fired when the authenticated user changes so the token can be
  /// (re)registered on the API.
  void Function(String token)? onTokenRegistered;

  Future<void> init() async {
    try {
      await Firebase.initializeApp();
    } catch (_) {
      _available = false;
      return;
    }

    _available = true;

    try {
      FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

      final messaging = FirebaseMessaging.instance;

      await messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      _token = await messaging.getToken();
      if (_token != null) onTokenRegistered?.call(_token!);

      messaging.onTokenRefresh.listen((newToken) {
        _token = newToken;
        onTokenRegistered?.call(newToken);
      });

      FirebaseMessaging.onMessage.listen(_add);

      FirebaseMessaging.onMessageOpenedApp.listen(_add);

      final initial = await messaging.getInitialMessage();
      if (initial != null) _add(initial);
    } catch (e) {
      // No network / no Google Play services / any FCM failure: keep the app
      // running without push. A later login or token refresh may recover.
      debugPrint('FcmService init failed (push disabled): $e');
    }

    notifyListeners();
  }

  void _add(RemoteMessage message) {
    final data = (message.data).map((k, v) => MapEntry(k, v.toString()));
    final notification = message.notification;
    _alerts.add(PushAlert(
      title: notification?.title ?? 'RESKYO Alert',
      body: notification?.body ?? '',
      data: data,
    ));
    notifyListeners();
  }

  void clear() {
    _alerts.clear();
    notifyListeners();
  }
}
