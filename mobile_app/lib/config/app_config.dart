class AppConfig {
  static const String appName = 'Green Forum IHI';
  static const String packageId = 'id.or.instituthijauindonesia.forum';

  /// Domain produksi web Green Forum IHI
  static const String webBaseUrl = String.fromEnvironment(
    'FORUM_BASE_URL',
    defaultValue: 'https://forum.instituthijauindonesia.or.id',
  );

  static String get apiBaseUrl => '$webBaseUrl/api/v1/forum';

  static const String privacyPolicyUrl = '$webBaseUrl/privacy-policy';
  static const String termsUrl = '$webBaseUrl/terms';
}
