class CommunityModel {
  final int id;
  final String name;
  final String slug;
  final String? category;
  final String? description;
  final bool isOfficial;
  final int membersCount;
  final int discussionsCount;
  final bool isMember;

  CommunityModel({
    required this.id,
    required this.name,
    required this.slug,
    this.category,
    this.description,
    this.isOfficial = false,
    this.membersCount = 0,
    this.discussionsCount = 0,
    this.isMember = false,
  });

  factory CommunityModel.fromJson(Map<String, dynamic> json) {
    return CommunityModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      slug: (json['slug'] ?? '').toString(),
      category: json['category']?.toString(),
      description: json['description']?.toString(),
      isOfficial: json['is_official'] == true,
      membersCount: (json['members_count'] as num?)?.toInt() ?? 0,
      discussionsCount: (json['discussions_count'] as num?)?.toInt() ?? 0,
      isMember: json['is_member'] == true,
    );
  }
}
