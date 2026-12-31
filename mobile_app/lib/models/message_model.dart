class MessageContactModel {
  final int id;
  final String name;
  final String username;
  final String? avatarUrl;
  final String role;
  final bool isVerified;
  final int unreadCount;
  final String? lastMessageBody;
  final String? lastMessageAt;

  MessageContactModel({
    required this.id,
    required this.name,
    required this.username,
    this.avatarUrl,
    this.role = 'Peserta',
    this.isVerified = false,
    this.unreadCount = 0,
    this.lastMessageBody,
    this.lastMessageAt,
  });

  factory MessageContactModel.fromJson(Map<String, dynamic> json) {
    final last = json['last_message'] as Map<String, dynamic>?;
    return MessageContactModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      username: (json['username'] ?? '').toString(),
      avatarUrl: json['avatar_url']?.toString(),
      role: (json['role'] ?? 'Peserta').toString(),
      isVerified: json['is_verified'] == true,
      unreadCount: (json['unread_count'] as num?)?.toInt() ?? 0,
      lastMessageBody: last?['body']?.toString(),
      lastMessageAt: last?['created_at']?.toString(),
    );
  }
}

class DirectMessageModel {
  final int id;
  final int senderId;
  final int recipientId;
  final String body;
  final String? createdAt;

  DirectMessageModel({
    required this.id,
    required this.senderId,
    required this.recipientId,
    required this.body,
    this.createdAt,
  });

  factory DirectMessageModel.fromJson(Map<String, dynamic> json) {
    return DirectMessageModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      senderId: (json['sender_id'] as num?)?.toInt() ?? 0,
      recipientId: (json['recipient_id'] as num?)?.toInt() ?? 0,
      body: (json['body'] ?? '').toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}
