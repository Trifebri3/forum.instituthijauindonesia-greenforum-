import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/community_model.dart';
import '../models/discussion_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'create_discussion_screen.dart';
import 'discussion_detail_screen.dart';
import 'login_screen.dart';

class CommunityDetailScreen extends StatefulWidget {
  final String slug;

  const CommunityDetailScreen({super.key, required this.slug});

  @override
  State<CommunityDetailScreen> createState() => _CommunityDetailScreenState();
}

class _CommunityDetailScreenState extends State<CommunityDetailScreen> {
  CommunityModel? _community;
  List<DiscussionModel> _discussions = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await context.read<AuthProvider>().api.get('/communities/${widget.slug}');
      final data = Map<String, dynamic>.from(res['data'] ?? {});
      _community = CommunityModel.fromJson(Map<String, dynamic>.from(data['community'] ?? {}));
      _discussions = (data['discussions']?['data'] as List? ?? [])
          .map((e) => DiscussionModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (_) {}
    if (mounted) setState(() => _loading = false);
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final c = _community;

    return Scaffold(
      appBar: AppBar(title: Text(c?.name ?? 'Komunitas')),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : c == null
              ? const Center(child: Text('Komunitas tidak ditemukan.'))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(16),
                        color: const Color(0xFFECFDF5),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              c.name,
                              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
                            ),
                            if (c.category != null) ...[
                              const SizedBox(height: 4),
                              Text(c.category!, style: const TextStyle(color: Color(0xFF15803D))),
                            ],
                            if (c.description != null) ...[
                              const SizedBox(height: 8),
                              Text(c.description!),
                            ],
                            const SizedBox(height: 12),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text('${c.membersCount} anggota · ${c.discussionsCount} topik'),
                                FilledButton(
                                  onPressed: () async {
                                    if (!auth.isAuthenticated) {
                                      await Navigator.of(context).push(
                                        MaterialPageRoute(builder: (_) => const LoginScreen()),
                                      );
                                      if (!mounted || !auth.isAuthenticated) return;
                                    }
                                    await auth.api.post('/communities/${c.id}/join');
                                    _load();
                                  },
                                  child: Text(c.isMember ? 'Keluar' : 'Gabung Komunitas'),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: 8),
                      ..._discussions.map(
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
      floatingActionButton: c != null && auth.isAuthenticated
          ? FloatingActionButton(
              onPressed: () async {
                final created = await Navigator.of(context).push<bool>(
                  MaterialPageRoute(
                    builder: (_) => CreateDiscussionScreen(initialCommunityId: c.id),
                  ),
                );
                if (created == true) _load();
              },
              child: const Icon(Icons.add),
            )
          : null,
    );
  }
}
