import 'dart:convert';
import 'dart:io';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../config/app_config.dart';

class ApiException implements Exception {
  final int statusCode;
  final String message;

  ApiException(this.statusCode, this.message);

  @override
  String toString() => message;
}

class ApiClient {
  static const _tokenKey = 'green_forum_jwt';
  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  Future<String?> getToken() => _storage.read(key: _tokenKey);

  Future<void> saveToken(String token) =>
      _storage.write(key: _tokenKey, value: token);

  Future<void> clearToken() => _storage.delete(key: _tokenKey);

  Future<Map<String, String>> _headers({bool jsonBody = true}) async {
    final token = await getToken();
    return {
      'Accept': 'application/json',
      if (jsonBody) 'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  Uri _uri(String path, [Map<String, dynamic>? query]) {
    final clean = path.startsWith('/') ? path : '/$path';
    final uri = Uri.parse('${AppConfig.apiBaseUrl}$clean');
    if (query == null || query.isEmpty) return uri;
    final qp = <String, String>{};
    query.forEach((k, v) {
      if (v != null && v.toString().isNotEmpty) {
        qp[k] = v.toString();
      }
    });
    return uri.replace(queryParameters: qp);
  }

  Future<Map<String, dynamic>> get(String path, {Map<String, dynamic>? query}) async {
    final res = await http
        .get(_uri(path, query), headers: await _headers(jsonBody: false))
        .timeout(const Duration(seconds: 20));
    return _decode(res);
  }

  Future<Map<String, dynamic>> post(String path, {Map<String, dynamic>? body}) async {
    final res = await http
        .post(
          _uri(path),
          headers: await _headers(),
          body: jsonEncode(body ?? {}),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(res);
  }

  Future<Map<String, dynamic>> patch(String path, {Map<String, dynamic>? body}) async {
    final res = await http
        .patch(
          _uri(path),
          headers: await _headers(),
          body: jsonEncode(body ?? {}),
        )
        .timeout(const Duration(seconds: 20));
    return _decode(res);
  }

  Future<Map<String, dynamic>> delete(String path) async {
    final res = await http
        .delete(_uri(path), headers: await _headers(jsonBody: false))
        .timeout(const Duration(seconds: 20));
    return _decode(res);
  }

  Future<Map<String, dynamic>> postMultipart(
    String path, {
    required Map<String, String> fields,
    List<String> arrayFieldNameAndValues = const [],
    String? arrayFieldName,
    List<File> images = const [],
  }) async {
    final req = http.MultipartRequest('POST', _uri(path));
    req.headers.addAll(await _headers(jsonBody: false));
    req.fields.addAll(fields);

    if (arrayFieldName != null) {
      for (var i = 0; i < arrayFieldNameAndValues.length; i++) {
        req.fields['$arrayFieldName[$i]'] = arrayFieldNameAndValues[i];
      }
    }

    for (final file in images) {
      req.files.add(await http.MultipartFile.fromPath('images[]', file.path));
    }

    final streamed = await req.send().timeout(const Duration(seconds: 30));
    final res = await http.Response.fromStream(streamed);
    return _decode(res);
  }

  Map<String, dynamic> _decode(http.Response res) {
    Map<String, dynamic> data = {};
    try {
      final decoded = jsonDecode(res.body);
      if (decoded is Map<String, dynamic>) {
        data = decoded;
      }
    } catch (_) {
      // Non-JSON response
    }

    if (res.statusCode >= 200 && res.statusCode < 300) {
      return data;
    }

    final msg = data['message']?.toString() ??
        'Terjadi kesalahan jaringan (HTTP ${res.statusCode}).';
    throw ApiException(res.statusCode, msg);
  }
}
