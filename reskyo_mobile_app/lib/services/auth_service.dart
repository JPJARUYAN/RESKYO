import 'package:dio/dio.dart';

import '../core/api_client.dart';
import '../core/api_exception.dart';
import '../models/user.dart';

class AuthResult {
  final String token;
  final User user;

  AuthResult({required this.token, required this.user});
}

class AuthService {
  AuthService(this._api);

  final ApiClient _api;

  Future<AuthResult> login({
    required String email,
    required String password,
  }) async {
    try {
      final data = await _api.post('/api/auth/login', data: {
        'email': email,
        'password': password,
      });
      return _parse(data);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  /// GET /api/user - refresh the cached profile (used while an account is
  /// waiting for CDRRMO approval).
  Future<User> me() async {
    try {
      final data = await _api.get('/api/user');
      return User.fromJson(data);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<AuthResult> register({
    required String name,
    required String email,
    required String password,
    required String role,
    String? phone,
    String? address,
    int? barangayId,
    List<String> skills = const [],
  }) async {
    try {
      final data = await _api.post('/api/auth/register', data: {
        'name': name,
        'email': email,
        'password': password,
        'password_confirmation': password,
        'role': role,
        'phone': phone,
        'address': address,
        'barangay_id': barangayId,
        'skills': skills,
      });
      return _parse(data);
    } on DioException catch (e) {
      throw ApiException.fromDio(e);
    }
  }

  Future<void> logout() async {
    try {
      await _api.post('/api/auth/logout');
    } on DioException catch (e) {
      if (e.response?.statusCode != 401) rethrow;
    }
  }

  Future<void> registerDeviceToken({
    required String token,
    String platform = 'android',
  }) async {
    try {
      await _api.post('/api/device-tokens', data: {
        'token': token,
        'platform': platform,
      });
    } on DioException catch (e) {
      if (e.response?.statusCode != 401) rethrow;
    }
  }

  AuthResult _parse(Map<String, dynamic> data) {
    final token = data['token'] as String;
    final user = User.fromJson(data['user'] as Map<String, dynamic>);
    return AuthResult(token: token, user: user);
  }
}
