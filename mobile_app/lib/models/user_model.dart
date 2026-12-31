class UserModel {
  final int id;
  final int? portalUserId;
  final String name;
  final String username;
  final String? email;
  final String? avatarUrl;
  final String? bio;
  final String? location;
  final String role;
  final bool isVerified;
  final bool isAlumni;
  final bool isCommunityAdmin;
  final int followersCount;
  final int followingCount;
  final int postsCount;
  final int unreadNotifications;
  final int unreadMessages;
  final bool isFollowing;
  final bool isBlockedByMe;

  UserModel({
    required this.id,
    this.portalUserId,
    required this.name,
    required this.username,
    this.email,
    this.avatarUrl,
    this.bio,
    this.location,
    this.role = 'Peserta',
    this.isVerified = false,
    this.isAlumni = false,
    this.isCommunityAdmin = false,
    this.followersCount = 0,
    this.followingCount = 0,
    this.postsCount = 0,
    this.unreadNotifications = 0,
    this.unreadMessages = 0,
    this.isFollowing = false,
    this.isBlockedByMe = false,
  });

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      portalUserId: (json['portal_user_id'] as num?)?.toInt(),
      name: (json['name'] ?? 'Pengguna IHI').toString(),
      username: (json['username'] ?? 'user').toString(),
      email: json['email']?.toString(),
      avatarUrl: json['avatar_url']?.toString(),
      bio: json['bio']?.toString(),
      location: json['location']?.toString(),
      role: (json['role'] ?? 'Peserta').toString(),
      isVerified: json['is_verified'] == true,
      isAlumni: json['is_alumni'] == true,
      isCommunityAdmin: json['is_community_admin'] == true,
      followersCount: (json['followers_count'] as num?)?.toInt() ?? 0,
      followingCount: (json['following_count'] as num?)?.toInt() ?? 0,
      postsCount: (json['posts_count'] as num?)?.toInt() ?? 0,
      unreadNotifications: (json['unread_notifications'] as num?)?.toInt() ?? 0,
      unreadMessages: (json['unread_messages'] as num?)?.toInt() ?? 0,
      isFollowing: json['is_following'] == true,
      isBlockedByMe: json['is_blocked_by_me'] == true,
    );
  }
}
