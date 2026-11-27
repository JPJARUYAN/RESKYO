import 'package:dio/dio.dart';

import 'api_config.dart';

/// Thin wrapper over Dio that always talks to the RESKYO API, attaches the
/// Sanctum bearer token, and normalizes errors for the UI.
class ApiClient {
  ApiClient._()
      : dio = Dio(
          BaseOptions(
            baseUrl: ApiConfig.baseUrl,
            connectTimeout: const Duration(seconds: 20),
            receiveTimeout: const Duration(seconds: 60),
            headers: {'Accept': 'application/json'},
          ),
        ) {
    dio.interceptors.add(LogInterceptor(
      requestBody: true,
      responseBody: true,
      logPrint: (o) {},
    ));
  }

  static final ApiClient instance = ApiClient._();

  final Dio dio;

  /// Point the client at a different backend (e.g. after the user edits the
  /// server address). Applies to all subsequent requests.
  void updateBaseUrl(String url) {
    dio.options.baseUrl = url;
  }

  void setToken(String token) {
    dio.options.headers['Authorization'] = 'Bearer $token';
  }

  void clearToken() {
    dio.options.headers.remove('Authorization');
  }

  Future<Map<String, dynamic>> get(
    String path, {
    Map<String, dynamic>? query,
  }) =>
      _retry(() => dio.get<Map<String, dynamic>>(path, queryParameters: query));

  Future<Map<String, dynamic>> post(
    String path, {
    Object? data,
    Map<String, dynamic>? query,
    Options? options,
  }) =>
      _retry(() => dio.post<Map<String, dynamic>>(
            path,
            data: data,
            queryParameters: query,
            options: options,
          ));

  Future<Map<String, dynamic>> patch(
    String path, {
    Object? data,
    Map<String, dynamic>? query,
  }) =>
      _retry(() => dio.patch<Map<String, dynamic>>(
            path,
            data: data,
            queryParameters: query,
          ));

  static const int _maxRetries = 3;

  /// Runs a request, retrying connection-level failures (no HTTP response
  /// received) with a short backoff so transient tunnel/network drops recover
  /// automatically instead of surfacing an error to the user.
  Future<Map<String, dynamic>> _retry(
    Future<Response<Map<String, dynamic>>> Function() request,
  ) async {
    for (var attempt = 0; ; attempt++) {
      try {
        final res = await request();
        return res.data!;
      } on DioException catch (e) {
        final noResponse = e.response == null;
        final retryable = noResponse &&
            (e.type == DioExceptionType.connectionError ||
                e.type == DioExceptionType.connectionTimeout ||
                e.type == DioExceptionType.receiveTimeout ||
                e.type == DioExceptionType.sendTimeout ||
                e.type == DioExceptionType.unknown);
        if (!retryable || attempt >= _maxRetries) rethrow;
        await Future<void>.delayed(Duration(seconds: 2 * (attempt + 1)));
      }
    }
  }
}
