import '../core/api_client.dart';
import '../models/push_alert.dart';

/// Fetches persisted push notifications from the backend API.
class NotificationApiService {
  NotificationApiService(this._api);

  final ApiClient _api;

  /// Returns the user's recent push notifications, newest first.
  Future<List<PushAlert>> fetchNotifications() async {
    final res = await _api.get('/api/notifications');
    final list = res['notifications'] as List<dynamic>? ?? [];
    return list.map((n) {
      final data = Map<String, String>.from(
        (n['metadata'] as Map<String, dynamic>?)?.map(
              (k, v) => MapEntry(k.toString(), v?.toString() ?? ''),
            ) ??
            {},
      );
      return PushAlert(
        title: n['title'] as String? ?? 'RESKYO Alert',
        body: n['body'] as String? ?? '',
        data: data,
        receivedAt: DateTime.tryParse(n['sent_at'] as String? ?? '') ??
            DateTime.tryParse(n['created_at'] as String? ?? '') ??
            DateTime.now(),
      );
    }).toList();
  }
}
