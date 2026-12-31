import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/discussion_model.dart';
import '../models/user_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'discussion_detail_screen.dart';
import 'profile_screen.dart';

class ExploreScreen extends StatefulWidget {
  const ExploreScreen({super.key});

  @override
  State<ExploreScreen> createState() => _ExploreScreenState();
}

class _ExploreScreenState extends State<ExploreScreen> {
  final _searchCtrl = TextEditingController();
  String _q = '';
  List<HashtagModel> _hashtags = [];
  List<UserModel> _users = [];
  List<DiscussionModel> _popular = [];
  bool _loading = true;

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
    setState(() => _loading = true);
    try {
      final api = context.read<AuthProvider>().api;
      final res = await api.get('/explore', query: {if (_q.isNotEmpty) 'q': _q});
      final data = Map<String, dynamic>.from(res['data'] ?? {});
      _hashtags = (data['trending_hashtags'] as List? ?? [])
          .map((e) => HashtagModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
      _users = (data['suggested_users'] as List? ?? [])
          .map((e) => UserModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
      _popular = (data['popular_discussions'] as List? ?? [])
          .map((e) => DiscussionModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (_) {}
    if (mounted) setState(() => _loading = false);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 4),
            child: TextField(
              controller: _searchCtrl,
              decoration: InputDecoration(
                hintText: 'Jelajahi topik, pengguna, atau tag...',
                prefixIcon: const Icon(Icons.search),
                isDense: true,
                border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
              ),
              onSubmitted: (v) {
                _q = v.trim();
                _load();
              },
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : RefreshIndicator(
                    onRefresh: _load,
                    child: ListView(
                      padding: const EdgeInsets.only(bottom: 24),
                      children: [
                        if (_hashtags.isNotEmpty) ...[
                          const Padding(
                            padding: EdgeInsets.fromLTRB(14, 12, 14, 8),
                            child: Text(
                              'Tagar Populer',
                              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                            ),
                          ),
                          Padding(
                            padding: const EdgeInsets.symmetric(horizontal: 12),
                            child: Wrap(
                              spacing: 8,
                              runSpacing: 6,
                              children: _hashtags
                                  .map((h) => ActionChip(
                                        label: Text('#${h.name} (${h.postsCount})'),
                                        onPressed: () {
                                          _searchCtrl.text = h.name;
                                          _q = h.name;
                                          _load();
                                        },
                                      ))
                                  .toList(),
                            ),
                          ),
                        ],
                        if (_users.isNotEmpty) ...[
                          const Padding(
                            padding: EdgeInsets.fromLTRB(14, 16, 14, 8),
                            child: Text(
                              'Tokoh & Alumni Aktif',
                              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                            ),
                          ),
                          SizedBox(
                            height: 112,
                            child: ListView.separated(
                              padding: const EdgeInsets.symmetric(horizontal: 12),
                              scrollDirection: Axis.horizontal,
                              itemCount: _users.length,
                              separatorBuilder: (_, __) => const SizedBox(width: 10),
                              itemBuilder: (_, i) {
                                final u = _users[i];
                                return InkWell(
                                  borderRadius: BorderRadius.circular(14),
                                  onTap: () => Navigator.of(context).push(
                                    MaterialPageRoute(
                                      builder: (_) => ProfileScreen(usernameOrId: u.username),
                                    ),
                                  ),
                                  child: Container(
                                    width: 110,
                                    padding: const EdgeInsets.all(10),
                                    decoration: BoxDecoration(
                                      borderRadius: BorderRadius.circular(14),
                                      border: Border.all(color: Colors.grey.shade200),
                                    ),
                                    child: Column(
                                      mainAxisAlignment: MainAxisAlignment.center,
                                      children: [
                                        UserAvatar(url: u.avatarUrl, name: u.name, radius: 22),
                                        const SizedBox(height: 6),
                                        Text(
                                          u.name,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                              fontSize: 12, fontWeight: FontWeight.w600),
                                        ),
                                        Text(
                                          u.role,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: TextStyle(
                                              fontSize: 10, color: Colors.grey.shade600),
                                        ),
                                      ],
                                    ),
                                  ),
                                );
                              },
                            ),
                          ),
                        ],
                        const Padding(
                          padding: EdgeInsets.fromLTRB(14, 16, 14, 6),
                          child: Text(
                            'Diskusi Terpopuler',
                            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                          ),
                        ),
                        ..._popular.map(
                          (d) => DiscussionCard(
                            discussion: d,
                            onTap: () => Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => DiscussionDetailScreen(discussionId: d.id),
                              ),
                            ),
                          ),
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
