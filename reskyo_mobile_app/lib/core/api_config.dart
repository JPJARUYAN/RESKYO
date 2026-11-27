/// Base URL for the Laravel API.
///
/// Override the compile-time default per build with:
///   flutter build apk --dart-define=API_BASE_URL=https://your-host
///
/// The value is mutable at runtime and persisted by [SecureStorage], so a
/// tester can point the app at any reachable backend (LAN IP, public tunnel,
/// etc.) without rebuilding. The profile/login screens expose a "Server
/// address" editor for this.
class ApiConfig {
  static const String defaultBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000',
  );

  /// Current API base URL. Initialized from [defaultBaseUrl] and overridden at
  /// startup from persisted storage when one exists.
  static String baseUrl = defaultBaseUrl;

  /// Phone number of the CDRRMO SMS gateway, used by the offline SMS fallback.
  ///
  /// Override per build with:
  ///   flutter build apk --dart-define=SMS_GATEWAY_NUMBER=+639171234567
  static const String smsGatewayNumber = String.fromEnvironment(
    'SMS_GATEWAY_NUMBER',
    defaultValue: '',
  );
}
