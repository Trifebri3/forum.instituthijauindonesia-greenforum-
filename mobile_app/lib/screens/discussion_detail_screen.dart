import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:share_plus/share_plus.dart';

import '../config/app_config.dart';
import '../models/discussion_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'login_screen.dart';
import 'profile_screen.dart';

class DiscussionDetailScreen extends StatefulWidget {
  final int discussionId;

  const DiscussionDetailScreen({super.key, required this.discussionId});

  @override
  State<DiscussionDetailScreen> createState() => _DiscussionDetailScreenState();
}

class _DiscussionDetailScreenState extends State<DiscussionDetailScreen> {
  DiscussionModel? _discussion;
  bool _loading = true;
  String? _error;
  final _commentCtrl = TextEditingController();
  int? _replyToCommentId;
  String? _replyToName;
  bool _sendingComment = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _commentCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = context.read<AuthProvider>().api;
      final res = await api.get('/discussions/${widget.discussionId}');
      _discussion = DiscussionModel.fromJson(Map<String, dynamic>.from(res['data'] ?? {}));
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<bool> _ensureAuth() async {
    final auth = context.read<AuthProvider>();
    if (auth.isAuthenticated) return true;
    final ok = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
    );
    return ok == true;
  }

  Future<void> _votePoll(int pollId, int optionId) async {
    if (!await _ensureAuth() || !mounted) return;
    await context.read<AuthProvider>().api.post('/poll/$pollId/vote', body: {
      'option_id': optionId,
    });
    await _load();
  }

  Future<void> _sendComment() async {
    final text = _commentCtrl.text.trim();
    if (text.isEmpty) return;
    if (!await _ensureAuth() || !mounted) return;

    setState(() => _sendingComment = true);
    try {
      await context.read<AuthProvider>().api.post(
        '/discussions/${widget.discussionId}/comments',
        body: {
          'content': text,
          if (_replyToCommentId != null) 'parent_comment_id': _replyToCommentId,
        },
      );
      _commentCtrl.clear();
      setState(() {
        _replyToCommentId = null;
        _replyToName = null;
      });
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _sendingComment = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final d = _discussion;
    final auth = context.watch<AuthProvider>();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Detail Diskusi'),
        actions: [
          if (d != null)
            IconButton(
              icon: const Icon(Icons.share_outlined),
              onPressed: () => Share.share(
                '${d.title}\n${AppConfig.webBaseUrl}/forum/topic/${d.slug}',
              ),
            ),
          if (d != null && auth.user != null && d.user?.id == auth.user!.id)
            IconButton(
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (ctx) => AlertDialog(
                    title: const Text('Hapus Topik?'),
                    content: const Text('Topik diskusi ini akan dihapus permanen.'),
                    actions: [
                      TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
                      FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Hapus')),
                    ],
                  ),
                );
                if (ok == true && mounted) {
                  await auth.api.delete('/discussions/${d.id}');
                  if (mounted) Navigator.of(context).pop();
                }
              },
            ),
          if (d != null && (auth.user == null || d.user?.id != auth.user!.id))
            PopupMenuButton<String>(
              onSelected: (val) async {
                if (!await _ensureAuth() || !mounted) return;
                if (val == 'report') {
                  final reasonCtrl = TextEditingController();
                  final ok = await showDialog<bool>(
                    context: context,
                    builder: (ctx) => AlertDialog(
                      title: const Text('Laporkan Konten'),
                      content: TextField(
                        controller: reasonCtrl,
                        maxLines: 3,
                        decoration: const InputDecoration(
                          hintText: 'Jelaskan alasan pelaporan...',
                          border: OutlineInputBorder(),
                        ),
                      ),
                      actions: [
                        TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
                        FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Kirim')),
                      ],
                    ),
                  );
                  if (ok == true && reasonCtrl.text.trim().isNotEmpty && mounted) {
                    await auth.api.post('/discussions/${d.id}/report', body: {
                      'reason': reasonCtrl.text.trim(),
                    });
                    if (mounted) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Laporan dikirim ke tim moderasi.')),
                      );
                    }
                  }
                } else if (val == 'block' && d.user != null) {
                  await auth.api.post('/users/${d.user!.id}/block');
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(
                      const SnackBar(content: Text('Pengguna telah diblokir.')),
                    );
                    Navigator.of(context).pop();
                  }
                }
              },
              itemBuilder: (_) => const [
                PopupMenuItem(value: 'report', child: Text('Laporkan Topik')),
                PopupMenuItem(value: 'block', child: Text('Blokir Pengguna')),
              ],
            ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null || d == null
              ? Center(child: Text(_error ?? 'Diskusi tidak ditemukan.'))
              : Column(
                  children: [
                    Expanded(
                      child: RefreshIndicator(
                        onRefresh: _load,
                        child: ListView(
                          padding: const EdgeInsets.all(16),
                          children: [
                            Row(
                              children: [
                                GestureDetector(
                                  onTap: d.user != null
                                      ? () => Navigator.of(context).push(
                                            MaterialPageRoute(
                                              builder: (_) => ProfileScreen(
                                                usernameOrId: d.user!.username,
                                              ),
                                            ),
                                          )
                                      : null,
                                  child: UserAvatar(
                                    url: d.user?.avatarUrl,
                                    name: d.user?.name ?? 'Pengguna',
                                    radius: 22,
                                  ),
                                ),
                                const SizedBox(width: 10),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment: CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        d.user?.name ?? 'Pengguna',
                                        style: const TextStyle(
                                          fontWeight: FontWeight.bold,
                                          fontSize: 15,
                                        ),
                                      ),
                                      Text(
                                        '@${d.user?.username ?? 'user'} · ${d.createdHuman}',
                                        style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                                      ),
                                    ],
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 14),
                            Text(
                              d.title,
                              style: const TextStyle(fontSize: 19, fontWeight: FontWeight.bold),
                            ),
                            const SizedBox(height: 8),
                            Text(d.content, style: const TextStyle(fontSize: 15, height: 1.5)),
                            if (d.mediaUrls.isNotEmpty) ...[
                              const SizedBox(height: 12),
                              ...d.mediaUrls.map(
                                (url) => Padding(
                                  padding: const EdgeInsets.only(bottom: 8),
                                  child: ClipRRect(
                                    borderRadius: BorderRadius.circular(12),
                                    child: CachedNetworkImage(imageUrl: url, fit: BoxFit.cover),
                                  ),
                                ),
                              ),
                            ],
                            if (d.poll != null) ...[
                              const SizedBox(height: 14),
                              Container(
                                padding: const EdgeInsets.all(12),
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF8FAFC),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(color: Colors.grey.shade300),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      d.poll!.question,
                                      style: const TextStyle(fontWeight: FontWeight.bold),
                                    ),
                                    const SizedBox(height: 10),
                                    ...d.poll!.options.map((opt) {
                                      final voted = d.poll!.userVotedOptionId == opt.id;
                                      return InkWell(
                                        onTap: d.poll!.isEnded
                                            ? null
                                            : () => _votePoll(d.poll!.id, opt.id),
                                        child: Container(
                                          margin: const EdgeInsets.only(bottom: 8),
                                          padding: const EdgeInsets.symmetric(
                                              horizontal: 12, vertical: 10),
                                          decoration: BoxDecoration(
                                            color: voted
                                                ? const Color(0xFFDCFCE7)
                                                : Colors.white,
                                            borderRadius: BorderRadius.circular(8),
                                            border: Border.all(
                                              color: voted
                                                  ? const Color(0xFF16A34A)
                                                  : Colors.grey.shade300,
                                            ),
                                          ),
                                          child: Row(
                                            mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                            children: [
                                              Expanded(child: Text(opt.label)),
                                              Text(
                                                '${opt.percentage.toStringAsFixed(0)}% (${opt.votesCount})',
                                                style: const TextStyle(
                                                    fontWeight: FontWeight.w600, fontSize: 12),
                                              ),
                                            ],
                                          ),
                                        ),
                                      );
                                    }),
                                    Text(
                                      'Total suara: ${d.poll!.totalVotes}',
                                      style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                            const SizedBox(height: 14),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceAround,
                              children: [
                                TextButton.icon(
                                  onPressed: () async {
                                    if (!await _ensureAuth() || !mounted) return;
                                    await auth.api.post('/discussions/${d.id}/reactions');
                                    _load();
                                  },
                                  icon: Icon(
                                    d.isLiked ? Icons.favorite : Icons.favorite_border,
                                    color: d.isLiked ? Colors.red : null,
                                  ),
                                  label: Text('${d.reactionsCount}'),
                                ),
                                TextButton.icon(
                                  onPressed: () async {
                                    if (!await _ensureAuth() || !mounted) return;
                                    await auth.api.post('/discussions/${d.id}/repost');
                                    _load();
                                  },
                                  icon: Icon(
                                    Icons.repeat,
                                    color: d.isReposted ? const Color(0xFF16A34A) : null,
                                  ),
                                  label: Text('${d.repostsCount}'),
                                ),
                                TextButton.icon(
                                  onPressed: () async {
                                    if (!await _ensureAuth() || !mounted) return;
                                    await auth.api.post('/discussions/${d.id}/favorite');
                                    _load();
                                  },
                                  icon: Icon(
                                    d.isFavorited ? Icons.bookmark : Icons.bookmark_border,
                                    color: d.isFavorited ? const Color(0xFF15803D) : null,
                                  ),
                                  label: const Text('Simpan'),
                                ),
                              ],
                            ),
                            const Divider(),
                            Text(
                              'Komentar (${d.commentsCount})',
                              style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                            ),
                            const SizedBox(height: 8),
                            if (d.comments.isEmpty)
                              const Padding(
                                padding: EdgeInsets.symmetric(vertical: 16),
                                child: Text('Belum ada komentar. Jadilah yang pertama!'),
                              )
                            else
                              ...d.comments.map((c) => _CommentTile(
                                    comment: c,
                                    onReply: (id, name) {
                                      setState(() {
                                        _replyToCommentId = id;
                                        _replyToName = name;
                                      });
                                    },
                                  )),
                          ],
                        ),
                      ),
                    ),
                    if (_replyToName != null)
                      Container(
                        color: const Color(0xFFECFDF5),
                        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
                        child: Row(
                          children: [
                            Expanded(child: Text('Membalas $_replyToName')),
                            IconButton(
                              icon: const Icon(Icons.close, size: 18),
                              onPressed: () => setState(() {
                                _replyToCommentId = null;
                                _replyToName = null;
                              }),
                            ),
                          ],
                        ),
                      ),
                    SafeArea(
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(12, 6, 12, 8),
                        child: Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: _commentCtrl,
                                decoration: InputDecoration(
                                  hintText: 'Tulis komentar...',
                                  isDense: true,
                                  border: OutlineInputBorder(
                                    borderRadius: BorderRadius.circular(24),
                                  ),
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            IconButton.filled(
                              onPressed: _sendingComment ? null : _sendComment,
                              icon: _sendingComment
                                  ? const SizedBox(
                                      width: 18,
                                      height: 18,
                                      child: CircularProgressIndicator(
                                        strokeWidth: 2,
                                        color: Colors.white,
                                      ),
                                    )
                                  : const Icon(Icons.send),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
    );
  }
}

class _CommentTile extends StatelessWidget {
  final CommentModel comment;
  final void Function(int id, String name) onReply;

  const _CommentTile({required this.comment, required this.onReply});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              UserAvatar(
                url: comment.user?.avatarUrl,
                name: comment.user?.name ?? 'User',
                radius: 16,
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          comment.user?.name ?? 'Pengguna',
                          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13),
                        ),
                        const SizedBox(width: 6),
                        Text(
                          comment.createdHuman,
                          style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
                        ),
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(comment.content),
                    TextButton(
                      style: TextButton.styleFrom(
                        padding: EdgeInsets.zero,
                        minimumSize: const Size(40, 26),
                        tapTargetSize: MaterialTapTargetSize.shrinkWrap,
                      ),
                      onPressed: () =>
                          onReply(comment.id, comment.user?.name ?? 'Pengguna'),
                      child: const Text('Balas', style: TextStyle(fontSize: 12)),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (comment.replies.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(left: 34, top: 6),
              child: Column(
                children: comment.replies
                    .map((r) => _CommentTile(comment: r, onReply: onReply))
                    .toList(),
              ),
            ),
        ],
      ),
    );
  }
}
