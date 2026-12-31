import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:share_plus/share_plus.dart';

import '../config/app_config.dart';
import '../models/discussion_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'community_detail_screen.dart';
import 'create_discussion_screen.dart';
import 'discussion_detail_screen.dart';
import 'login_screen.dart';
import 'profile_screen.dart';

class FeedScreen extends StatefulWidget {
  const FeedScreen({super.key});

  @override
  State<FeedScreen> createState() => _FeedScreenState();
}

class _FeedScreenState extends State<FeedScreen> {
  String _feed = 'for_you';
  String _search = '';
  final _searchCtrl = TextEditingController();
  List<DiscussionModel> _discussions = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = context.read<AuthProvider>().api;
      final res = await api.get('/discussions', query: {
        'feed': _feed,
        if (_search.isNotEmpty) 'q': _search,
        'per_page': 20,
      });
      final items = (res['data']?['data'] as List? ?? []);
      _discussions = items
          .map((e) => DiscussionModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<bool> _requireLogin() async {
    final auth = context.read<AuthProvider>();
    if (auth.isAuthenticated) return true;
    final ok = await Navigator.of(context).push<bool>(
      MaterialPageRoute(builder: (_) => const LoginScreen()),
    );
    return ok == true;
  }

  Future<void> _toggleReaction(DiscussionModel d) async {
    if (!await _requireLogin() || !mounted) return;
    await context.read<AuthProvider>().api.post('/discussions/${d.id}/reactions');
    await _load();
  }

  Future<void> _toggleRepost(DiscussionModel d) async {
    if (!await _requireLogin() || !mounted) return;
    await context.read<AuthProvider>().api.post('/discussions/${d.id}/repost');
    await _load();
  }

  Future<void> _toggleFavorite(DiscussionModel d) async {
    if (!await _requireLogin() || !mounted) return;
    await context.read<AuthProvider>().api.post('/discussions/${d.id}/favorite');
    await _load();
  }

  Future<void> _share(DiscussionModel d) async {
    final url = '${AppConfig.webBaseUrl}/forum/topic/${d.slug}';
    await Share.share('${d.title}\n$url');
    if (mounted) {
      await context.read<AuthProvider>().api.post('/discussions/${d.id}/share');
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final tabs = [
      ('for_you', 'Untuk Anda'),
      ('trending', 'Populer'),
      if (auth.isAuthenticated) ('following', 'Mengikuti'),
      if (auth.isAuthenticated) ('bookmarked', 'Tersimpan'),
      if (auth.isAuthenticated) ('mine', 'Topik Saya'),
    ];

    return Scaffold(
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
            child: TextField(
              controller: _searchCtrl,
              decoration: InputDecoration(
                hintText: 'Cari topik, #hashtag, atau ide hijau...',
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _search.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear),
                        onPressed: () {
                          _searchCtrl.clear();
                          setState(() => _search = '');
                          _load();
                        },
                      )
                    : null,
                isDense: true,
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
              ),
              onSubmitted: (v) {
                setState(() => _search = v.trim());
                _load();
              },
            ),
          ),
          SizedBox(
            height: 44,
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              scrollDirection: Axis.horizontal,
              itemCount: tabs.length,
              separatorBuilder: (_, __) => const SizedBox(width: 8),
              itemBuilder: (_, i) {
                final (key, label) = tabs[i];
                final selected = _feed == key;
                return ChoiceChip(
                  label: Text(label),
                  selected: selected,
                  onSelected: (_) {
                    setState(() => _feed = key);
                    _load();
                  },
                );
              },
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(_error!, textAlign: TextAlign.center),
                            const SizedBox(height: 8),
                            ElevatedButton(onPressed: _load, child: const Text('Coba Lagi')),
                          ],
                        ),
                      )
                    : _discussions.isEmpty
                        ? const Center(child: Text('Belum ada topik diskusi.'))
                        : RefreshIndicator(
                            onRefresh: _load,
                            child: ListView.builder(
                              padding: const EdgeInsets.only(bottom: 80),
                              itemCount: _discussions.length,
                              itemBuilder: (_, i) {
                                final d = _discussions[i];
                                return DiscussionCard(
                                  discussion: d,
                                  onTap: () async {
                                    await Navigator.of(context).push(
                                      MaterialPageRoute(
                                        builder: (_) =>
                                            DiscussionDetailScreen(discussionId: d.id),
                                      ),
                                    );
                                    _load();
                                  },
                                  onLike: () => _toggleReaction(d),
                                  onRepost: () => _toggleRepost(d),
                                  onFavorite: () => _toggleFavorite(d),
                                  onShare: () => _share(d),
                                  onUserTap: d.user != null
                                      ? () => Navigator.of(context).push(
                                            MaterialPageRoute(
                                              builder: (_) => ProfileScreen(
                                                usernameOrId: d.user!.username,
                                              ),
                                            ),
                                          )
                                      : null,
                                  onCommunityTap: d.community != null
                                      ? () => Navigator.of(context).push(
                                            MaterialPageRoute(
                                              builder: (_) => CommunityDetailScreen(
                                                slug: d.community!.slug,
                                              ),
                                            ),
                                          )
                                      : null,
                                );
                              },
                            ),
                          ),
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () async {
          if (!await _requireLogin() || !mounted) return;
          final created = await Navigator.of(context).push<bool>(
            MaterialPageRoute(builder: (_) => const CreateDiscussionScreen()),
          );
          if (created == true) _load();
        },
        icon: const Icon(Icons.edit),
        label: const Text('Buat Topik'),
      ),
    );
  }
}
