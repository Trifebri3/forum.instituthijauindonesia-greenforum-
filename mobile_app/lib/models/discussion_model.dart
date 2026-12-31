import 'community_model.dart';
import 'user_model.dart';

class HashtagModel {
  final int id;
  final String name;
  final String slug;
  final int postsCount;

  HashtagModel({
    required this.id,
    required this.name,
    required this.slug,
    this.postsCount = 0,
  });

  factory HashtagModel.fromJson(Map<String, dynamic> json) {
    return HashtagModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      slug: (json['slug'] ?? '').toString(),
      postsCount: (json['posts_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class PollOptionModel {
  final int id;
  final String label;
  final int votesCount;
  final double percentage;

  PollOptionModel({
    required this.id,
    required this.label,
    required this.votesCount,
    required this.percentage,
  });

  factory PollOptionModel.fromJson(Map<String, dynamic> json) {
    return PollOptionModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      label: (json['label'] ?? '').toString(),
      votesCount: (json['votes_count'] as num?)?.toInt() ?? 0,
      percentage: (json['percentage'] as num?)?.toDouble() ?? 0,
    );
  }
}

class PollModel {
  final int id;
  final String question;
  final bool isEnded;
  final int totalVotes;
  final int? userVotedOptionId;
  final List<PollOptionModel> options;

  PollModel({
    required this.id,
    required this.question,
    required this.isEnded,
    required this.totalVotes,
    this.userVotedOptionId,
    required this.options,
  });

  factory PollModel.fromJson(Map<String, dynamic> json) {
    final opts = (json['options'] as List? ?? [])
        .map((e) => PollOptionModel.fromJson(Map<String, dynamic>.from(e)))
        .toList();
    return PollModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      question: (json['question'] ?? '').toString(),
      isEnded: json['is_ended'] == true,
      totalVotes: (json['total_votes'] as num?)?.toInt() ?? 0,
      userVotedOptionId: (json['user_voted_option_id'] as num?)?.toInt(),
      options: opts,
    );
  }
}

class CommentModel {
  final int id;
  final int discussionId;
  final int? parentCommentId;
  final String content;
  final String createdHuman;
  final UserModel? user;
  final List<CommentModel> replies;

  CommentModel({
    required this.id,
    required this.discussionId,
    this.parentCommentId,
    required this.content,
    required this.createdHuman,
    this.user,
    this.replies = const [],
  });

  factory CommentModel.fromJson(Map<String, dynamic> json) {
    return CommentModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      discussionId: (json['discussion_id'] as num?)?.toInt() ?? 0,
      parentCommentId: (json['parent_comment_id'] as num?)?.toInt(),
      content: (json['content'] ?? '').toString(),
      createdHuman: (json['created_human'] ?? '').toString(),
      user: json['user'] != null
          ? UserModel.fromJson(Map<String, dynamic>.from(json['user']))
          : null,
      replies: (json['replies'] as List? ?? [])
          .map((e) => CommentModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
    );
  }
}

class DiscussionModel {
  final int id;
  final String title;
  final String slug;
  final String content;
  final bool isPinned;
  final int sharesCount;
  final int viewsCount;
  final int commentsCount;
  final int reactionsCount;
  final int repostsCount;
  final bool isLiked;
  final bool isFavorited;
  final bool isReposted;
  final List<String> mediaUrls;
  final UserModel? user;
  final CommunityModel? community;
  final List<HashtagModel> hashtags;
  final PollModel? poll;
  final List<CommentModel> comments;
  final String createdHuman;

  DiscussionModel({
    required this.id,
    required this.title,
    required this.slug,
    required this.content,
    this.isPinned = false,
    this.sharesCount = 0,
    this.viewsCount = 0,
    this.commentsCount = 0,
    this.reactionsCount = 0,
    this.repostsCount = 0,
    this.isLiked = false,
    this.isFavorited = false,
    this.isReposted = false,
    this.mediaUrls = const [],
    this.user,
    this.community,
    this.hashtags = const [],
    this.poll,
    this.comments = const [],
    this.createdHuman = '',
  });

  factory DiscussionModel.fromJson(Map<String, dynamic> json) {
    return DiscussionModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      slug: (json['slug'] ?? '').toString(),
      content: (json['content'] ?? '').toString(),
      isPinned: json['is_pinned'] == true,
      sharesCount: (json['shares_count'] as num?)?.toInt() ?? 0,
      viewsCount: (json['views_count'] as num?)?.toInt() ?? 0,
      commentsCount: (json['comments_count'] as num?)?.toInt() ?? 0,
      reactionsCount: (json['reactions_count'] as num?)?.toInt() ?? 0,
      repostsCount: (json['reposts_count'] as num?)?.toInt() ?? 0,
      isLiked: json['is_liked'] == true,
      isFavorited: json['is_favorited'] == true,
      isReposted: json['is_reposted'] == true,
      mediaUrls: (json['media_urls'] as List? ?? []).map((e) => e.toString()).toList(),
      user: json['user'] != null
          ? UserModel.fromJson(Map<String, dynamic>.from(json['user']))
          : null,
      community: json['community'] != null
          ? CommunityModel.fromJson(Map<String, dynamic>.from(json['community']))
          : null,
      hashtags: (json['hashtags'] as List? ?? [])
          .map((e) => HashtagModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      poll: json['poll'] != null
          ? PollModel.fromJson(Map<String, dynamic>.from(json['poll']))
          : null,
      comments: (json['comments'] as List? ?? [])
          .map((e) => CommentModel.fromJson(Map<String, dynamic>.from(e)))
          .toList(),
      createdHuman: (json['created_human'] ?? '').toString(),
    );
  }
}
