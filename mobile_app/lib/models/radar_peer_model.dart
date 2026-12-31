class RadarPeerModel {
  final int id;
  final String name;
  final String username;
  final String? avatarUrl;
  final String role;
  final bool isVerified;
  final bool isAlumni;
  final String? city;
  final String? province;
  final double? distanceKm;

  RadarPeerModel({
    required this.id,
    required this.name,
    required this.username,
    this.avatarUrl,
    this.role = 'Peserta',
    this.isVerified = false,
    this.isAlumni = false,
    this.city,
    this.province,
    this.distanceKm,
  });

  factory RadarPeerModel.fromJson(Map<String, dynamic> json) {
    return RadarPeerModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      username: (json['username'] ?? '').toString(),
      avatarUrl: json['avatar_url']?.toString(),
      role: (json['role'] ?? 'Peserta').toString(),
      isVerified: json['is_verified'] == true,
      isAlumni: json['is_alumni'] == true,
      city: json['city']?.toString(),
      province: json['province']?.toString(),
      distanceKm: (json['distance_km'] as num?)?.toDouble(),
    );
  }
}
