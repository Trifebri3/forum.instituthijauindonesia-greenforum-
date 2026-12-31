import 'package:flutter/foundation.dart';

import '../models/user_model.dart';
import '../services/api_client.dart';

class AuthProvider extends ChangeNotifier {
  final ApiClient api = ApiClient();

  UserModel? _user;
  bool _loading = true;
  String? _error;

  UserModel? get user => _user;
  bool get isAuthenticated => _user != null;
  bool get isLoading => _loading;
  String? get error => _error;

  Future<void> init() async {
    _loading = true;
    notifyListeners();
    try {
      final token = await api.getToken();
      if (token != null && token.isNotEmpty) {
        await refreshMe();
      }
    } catch (_) {
      await api.clearToken();
      _user = null;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> refreshMe() async {
    final res = await api.get('/me');
    if (res['data'] is Map<String, dynamic>) {
      _user = UserModel.fromJson(res['data']);
      notifyListeners();
    }
  }

  Future<bool> login(String email, String password) async {
    _error = null;
    notifyListeners();
    try {
      final res = await api.post('/login', body: {
        'email': email.trim(),
        'password': password,
      });
      final token = res['access_token']?.toString();
      if (token == null || token.isEmpty) {
        throw ApiException(500, 'Token akses tidak diterima.');
      }
      await api.saveToken(token);
      if (res['user'] is Map<String, dynamic>) {
        _user = UserModel.fromJson(res['user']);
      } else {
        await refreshMe();
      }
      notifyListeners();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> exchangeSsoToken(String token, {String? issuer}) async {
    _error = null;
    notifyListeners();
    try {
      final res = await api.post('/sso-exchange', body: {
        'token': token,
        if (issuer != null && issuer.isNotEmpty) 'issuer': issuer,
      });
      final jwt = res['access_token']?.toString();
      if (jwt == null || jwt.isEmpty) {
        throw ApiException(500, 'Token akses SSO tidak diterima.');
      }
      await api.saveToken(jwt);
      if (res['user'] is Map<String, dynamic>) {
        _user = UserModel.fromJson(res['user']);
      } else {
        await refreshMe();
      }
      notifyListeners();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<void> logout() async {
    await api.clearToken();
    _user = null;
    notifyListeners();
  }
}
