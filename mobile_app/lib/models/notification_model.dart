class NotificationModel {
  final int id;
  final String type;
  final int? actorId;
  final String actorName;
  final String? actorAvatar;
  final int? discussionId;
  final String? discussionSlug;
  final String message;
  final bool isRead;
  final String createdHuman;

  NotificationModel({
    required this.id,
    required this.type,
    this.actorId,
    required this.actorName,
    this.actorAvatar,
    this.discussionId,
    this.discussionSlug,
    required this.message,
    required this.isRead,
    required this.createdHuman,
  });

  factory NotificationModel.fromJson(Map<String, dynamic> json) {
    return NotificationModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      type: (json['type'] ?? '').toString(),
      actorId: (json['actor_id'] as num?)?.toInt(),
      actorName: (json['actor_name'] ?? 'Pengguna').toString(),
      actorAvatar: json['actor_avatar']?.toString(),
      discussionId: (json['discussion_id'] as num?)?.toInt(),
      discussionSlug: json['discussion_slug']?.toString(),
      message: (json['message'] ?? '').toString(),
      isRead: json['is_read'] == true,
      createdHuman: (json['created_human'] ?? '').toString(),
    );
  }
}
