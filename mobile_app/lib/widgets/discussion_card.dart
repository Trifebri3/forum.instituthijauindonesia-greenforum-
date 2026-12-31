import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../models/discussion_model.dart';

class UserAvatar extends StatelessWidget {
  final String? url;
  final String name;
  final double radius;

  const UserAvatar({
    super.key,
    required this.url,
    required this.name,
    this.radius = 20,
  });

  @override
  Widget build(BuildContext context) {
    final initials = name.trim().isNotEmpty
        ? name.trim().split(RegExp(r'\s+')).take(2).map((e) => e[0]).join().toUpperCase()
        : 'U';

    if (url != null && url!.isNotEmpty) {
      return CircleAvatar(
        radius: radius,
        backgroundColor: const Color(0xFFDCFCE7),
        backgroundImage: CachedNetworkImageProvider(url!),
      );
    }

    return CircleAvatar(
      radius: radius,
      backgroundColor: const Color(0xFF15803D),
      child: Text(
        initials,
        style: TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.bold,
          fontSize: radius * 0.72,
        ),
      ),
    );
  }
}

class DiscussionCard extends StatelessWidget {
  final DiscussionModel discussion;
  final VoidCallback onTap;
  final VoidCallback? onLike;
  final VoidCallback? onRepost;
  final VoidCallback? onFavorite;
  final VoidCallback? onShare;
  final VoidCallback? onUserTap;
  final VoidCallback? onCommunityTap;

  const DiscussionCard({
    super.key,
    required this.discussion,
    required this.onTap,
    this.onLike,
    this.onRepost,
    this.onFavorite,
    this.onShare,
    this.onUserTap,
    this.onCommunityTap,
  });

  @override
  Widget build(BuildContext context) {
    final user = discussion.user;
    final theme = Theme.of(context);

    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: Colors.grey.shade200),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(16),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              if (discussion.isPinned)
                Padding(
                  padding: const EdgeInsets.only(bottom: 8),
                  child: Row(
                    children: [
                      Icon(Icons.push_pin, size: 14, color: theme.colorScheme.primary),
                      const SizedBox(width: 4),
                      Text(
                        'Disematkan',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: theme.colorScheme.primary,
                        ),
                      ),
                    ],
                  ),
                ),
              Row(
                children: [
                  GestureDetector(
                    onTap: onUserTap,
                    child: UserAvatar(
                      url: user?.avatarUrl,
                      name: user?.name ?? 'Pengguna',
                      radius: 20,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: GestureDetector(
                      onTap: onUserTap,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Flexible(
                                child: Text(
                                  user?.name ?? 'Pengguna',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w700,
                                    fontSize: 14,
                                  ),
                                ),
                              ),
                              if (user?.isVerified == true) ...[
                                const SizedBox(width: 4),
                                const Icon(Icons.verified, size: 15, color: Color(0xFF16A34A)),
                              ],
                              if (user?.isAlumni == true) ...[
                                const SizedBox(width: 4),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                                  decoration: BoxDecoration(
                                    color: const Color(0xFFFEF3C7),
                                    borderRadius: BorderRadius.circular(6),
                                  ),
                                  child: const Text(
                                    'Alumni',
                                    style: TextStyle(
                                      fontSize: 10,
                                      fontWeight: FontWeight.w700,
                                      color: Color(0xFF92400E),
                                    ),
                                  ),
                                ),
                              ],
                            ],
                          ),
                          Text(
                            '@${user?.username ?? 'user'} · ${discussion.createdHuman}',
                            style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                          ),
                        ],
                      ),
                    ),
                  ),
                  if (discussion.community != null)
                    ActionChip(
                      label: Text(
                        discussion.community!.name,
                        style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w600),
                      ),
                      backgroundColor: const Color(0xFFECFDF5),
                      side: BorderSide.none,
                      padding: EdgeInsets.zero,
                      visualDensity: VisualDensity.compact,
                      onPressed: onCommunityTap,
                    ),
                ],
              ),
              const SizedBox(height: 10),
              Text(
                discussion.title,
                style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16),
              ),
              const SizedBox(height: 6),
              Text(
                discussion.content,
                maxLines: 5,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(fontSize: 14, color: Colors.grey.shade800, height: 1.4),
              ),
              if (discussion.hashtags.isNotEmpty) ...[
                const SizedBox(height: 8),
                Wrap(
                  spacing: 6,
                  runSpacing: 4,
                  children: discussion.hashtags
                      .map((h) => Text(
                            '#${h.name}',
                            style: TextStyle(
                              fontSize: 12,
                              color: theme.colorScheme.primary,
                              fontWeight: FontWeight.w600,
                            ),
                          ))
                      .toList(),
                ),
              ],
              if (discussion.mediaUrls.isNotEmpty) ...[
                const SizedBox(height: 10),
                ClipRRect(
                  borderRadius: BorderRadius.circular(12),
                  child: CachedNetworkImage(
                    imageUrl: discussion.mediaUrls.first,
                    height: 190,
                    width: double.infinity,
                    fit: BoxFit.cover,
                    placeholder: (_, __) => Container(
                      height: 190,
                      color: Colors.grey.shade100,
                      child: const Center(child: CircularProgressIndicator(strokeWidth: 2)),
                    ),
                    errorWidget: (_, __, ___) => const SizedBox.shrink(),
                  ),
                ),
              ],
              if (discussion.poll != null) ...[
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Colors.grey.shade200),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.poll_outlined, size: 18, color: Color(0xFF15803D)),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          'Polling: ${discussion.poll!.question} (${discussion.poll!.totalVotes} suara)',
                          style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w600),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: 10),
              const Divider(height: 1),
              const SizedBox(height: 4),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  _ActionBtn(
                    icon: discussion.isLiked ? Icons.favorite : Icons.favorite_border,
                    label: '${discussion.reactionsCount}',
                    active: discussion.isLiked,
                    activeColor: Colors.red,
                    onTap: onLike,
                  ),
                  _ActionBtn(
                    icon: Icons.chat_bubble_outline,
                    label: '${discussion.commentsCount}',
                    onTap: onTap,
                  ),
                  _ActionBtn(
                    icon: Icons.repeat,
                    label: '${discussion.repostsCount}',
                    active: discussion.isReposted,
                    activeColor: const Color(0xFF16A34A),
                    onTap: onRepost,
                  ),
                  _ActionBtn(
                    icon: discussion.isFavorited ? Icons.bookmark : Icons.bookmark_border,
                    label: '',
                    active: discussion.isFavorited,
                    activeColor: const Color(0xFF15803D),
                    onTap: onFavorite,
                  ),
                  _ActionBtn(
                    icon: Icons.share_outlined,
                    label: '${discussion.sharesCount}',
                    onTap: onShare,
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _ActionBtn extends StatelessWidget {
  final IconData icon;
  final String label;
  final bool active;
  final Color? activeColor;
  final VoidCallback? onTap;

  const _ActionBtn({
    required this.icon,
    required this.label,
    this.active = false,
    this.activeColor,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final color = active ? (activeColor ?? Theme.of(context).colorScheme.primary) : Colors.grey.shade600;
    return InkWell(
      borderRadius: BorderRadius.circular(8),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 6),
        child: Row(
          children: [
            Icon(icon, size: 19, color: color),
            if (label.isNotEmpty) ...[
              const SizedBox(width: 4),
              Text(
                label,
                style: TextStyle(fontSize: 12, color: color, fontWeight: FontWeight.w600),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
