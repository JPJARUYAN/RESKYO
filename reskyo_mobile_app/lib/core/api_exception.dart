import 'package:dio/dio.dart';

/// User-facing API error carrying the HTTP status and a human-readable message
/// extracted from Laravel validation/exception payloads.
class ApiException implements Exception {
  final int? statusCode;
  final String message;

  ApiException({this.statusCode, required this.message});

  @override
  String toString() => message;

  static ApiException fromDio(Object error) {
    if (error is! DioException) {
      return ApiException(message: error.toString());
    }

    final response = error.response;
    final status = response?.statusCode;

    // Connection-level failures (DNS lookup, timeout, socket) have no HTTP
    // response; surface a friendly, actionable message instead of the raw
    // library text.
    if (response == null &&
        (error.type == DioExceptionType.connectionError ||
            error.type == DioExceptionType.connectionTimeout ||
            error.type == DioExceptionType.sendTimeout ||
            error.type == DioExceptionType.receiveTimeout ||
            (error.type == DioExceptionType.unknown &&
                error.message != null &&
                (error.message!.contains('SocketException') ||
                    error.message!.contains('Failed host lookup'))))) {
      return ApiException(
        statusCode: null,
        message: 'Cannot reach the server. Reconnecting…',
      );
    }

    final String message;
    if (response?.data is Map<String, dynamic>) {
      final data = response!.data as Map<String, dynamic>;
      message = _extractMessage(data) ?? error.message ?? 'Request failed.';
    } else {
      message = error.message ?? 'Request failed.';
    }

    if (status == 401) {
      return ApiException(statusCode: status, message: 'Invalid credentials.');
    }
    if (status == 403) {
      return ApiException(statusCode: status, message: message);
    }
    if (status != null && status >= 500) {
      return ApiException(statusCode: status, message: 'Server error, try again later.');
    }
    return ApiException(statusCode: status, message: message);
  }

  static String? _extractMessage(Map<String, dynamic> data) {
    final message = data['message'];
    if (message is String && message.isNotEmpty) return message;

    final errors = data['errors'];
    if (errors is Map) {
      final first = errors.entries.firstOrNull;
      if (first != null) {
        final value = first.value;
        if (value is List && value.isNotEmpty) return value.first.toString();
        return value?.toString();
      }
    }
    return null;
  }
}

extension FirstOrNullExtension<T> on Iterable<T> {
  T? get firstOrNull => isEmpty ? null : first;
}
