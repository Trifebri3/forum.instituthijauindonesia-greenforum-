import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../config/app_config.dart';
import '../models/discussion_model.dart';
import '../models/user_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'chat_thread_screen.dart';
import 'discussion_detail_screen.dart';
import 'web_page_screen.dart';

class ProfileScreen extends StatefulWidget {
  final String usernameOrId;

  const ProfileScreen({super.key, required this.usernameOrId});

  @override
  State<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends State<ProfileScreen> {
  UserModel? _profileUser;
  List<DiscussionModel> _posts = [];
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final api = context.read<AuthProvider>().api;
      final res = await api.get('/u/${widget.usernameOrId}');
      final data = Map<String, dynamic>.from(res['data'] ?? {});
      _profileUser = UserModel.fromJson(Map<String, dynamic>.from(data['user'] ?? {}));
      final postsRaw = (data['posts']?['data'] as List? ?? []);
      _posts = postsRaw
          .map((e) => DiscussionModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (e) {
      _error = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _toggleFollow() async {
    final auth = context.read<AuthProvider>();
    if (!auth.isAuthenticated || _profileUser == null) return;
    try {
      await auth.api.post('/users/${_profileUser!.id}/follow');
      await _load();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _editProfile() async {
    if (_profileUser == null) return;
    final bioCtrl = TextEditingController(text: _profileUser!.bio ?? '');
    final locCtrl = TextEditingController(text: _profileUser!.location ?? '');
    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Edit Profil'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: bioCtrl,
              maxLines: 3,
              decoration: const InputDecoration(labelText: 'Bio', border: OutlineInputBorder()),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: locCtrl,
              decoration: const InputDecoration(labelText: 'Lokasi', border: OutlineInputBorder()),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Simpan')),
        ],
      ),
    );

    if (saved == true && mounted) {
      final auth = context.read<AuthProvider>();
      await auth.api.post('/profile', body: {
        'bio': bioCtrl.text.trim(),
        'location': locCtrl.text.trim(),
      });
      await auth.refreshMe();
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final isMe = auth.user != null && _profileUser != null && auth.user!.id == _profileUser!.id;

    return Scaffold(
      appBar: AppBar(
        title: Text(_profileUser?.name ?? 'Profil'),
        actions: [
          if (isMe)
            IconButton(
              icon: const Icon(Icons.logout),
              tooltip: 'Keluar',
              onPressed: () async {
                await auth.logout();
                if (mounted) Navigator.of(context).pop();
              },
            ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? Center(child: Text(_error!))
              : RefreshIndicator(
                  onRefresh: _load,
                  child: ListView(
                    children: [
                      if (_profileUser != null)
                        Padding(
                          padding: const EdgeInsets.all(16),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  UserAvatar(
                                    url: _profileUser!.avatarUrl,
                                    name: _profileUser!.name,
                                    radius: 34,
                                  ),
                                  const SizedBox(width: 16),
                                  Expanded(
                                    child: Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceAround,
                                      children: [
                                        _StatItem('Topik', '${_profileUser!.postsCount}'),
                                        _StatItem('Pengikut', '${_profileUser!.followersCount}'),
                                        _StatItem('Mengikuti', '${_profileUser!.followingCount}'),
                                      ],
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 12),
                              Row(
                                children: [
                                  Text(
                                    _profileUser!.name,
                                    style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                                  ),
                                  if (_profileUser!.isVerified) ...[
                                    const SizedBox(width: 4),
                                    const Icon(Icons.verified, size: 18, color: Color(0xFF16A34A)),
                                  ],
                                ],
                              ),
                              Text(
                                '@${_profileUser!.username} · ${_profileUser!.role}',
                                style: TextStyle(color: Colors.grey.shade600),
                              ),
                              if (_profileUser!.bio != null && _profileUser!.bio!.isNotEmpty) ...[
                                const SizedBox(height: 8),
                                Text(_profileUser!.bio!),
                              ],
                              if (_profileUser!.location != null &&
                                  _profileUser!.location!.isNotEmpty) ...[
                                const SizedBox(height: 6),
                                Row(
                                  children: [
                                    const Icon(Icons.location_on_outlined, size: 16),
                                    const SizedBox(width: 4),
                                    Text(_profileUser!.location!),
                                  ],
                                ),
                              ],
                              const SizedBox(height: 14),
                              Row(
                                children: [
                                  if (isMe)
                                    Expanded(
                                      child: OutlinedButton.icon(
                                        onPressed: _editProfile,
                                        icon: const Icon(Icons.edit_outlined),
                                        label: const Text('Edit Profil'),
                                      ),
                                    )
                                  else if (auth.isAuthenticated) ...[
                                    Expanded(
                                      child: FilledButton(
                                        onPressed: _toggleFollow,
                                        child: Text(
                                            _profileUser!.isFollowing ? 'Mengikuti' : 'Ikuti'),
                                      ),
                                    ),
                                    const SizedBox(width: 8),
                                    OutlinedButton.icon(
                                      onPressed: () {
                                        Navigator.of(context).push(
                                          MaterialPageRoute(
                                            builder: (_) => ChatThreadScreen(
                                              peerId: _profileUser!.id,
                                              peerName: _profileUser!.name,
                                            ),
                                          ),
                                        );
                                      },
                                      icon: const Icon(Icons.chat_outlined),
                                      label: const Text('Pesan'),
                                    ),
                                    const SizedBox(width: 4),
                                    IconButton(
                                      tooltip: _profileUser!.isBlockedByMe
                                          ? 'Buka Blokir'
                                          : 'Blokir Pengguna',
                                      icon: Icon(
                                        Icons.block,
                                        color: _profileUser!.isBlockedByMe
                                            ? Colors.red
                                            : Colors.grey,
                                      ),
                                      onPressed: () async {
                                        await auth.api.post('/users/${_profileUser!.id}/block');
                                        await _load();
                                      },
                                    ),
                                  ],
                                ],
                              ),
                              if (isMe) ...[
                                const SizedBox(height: 12),
                                Wrap(
                                  spacing: 8,
                                  children: [
                                    TextButton.icon(
                                      onPressed: () => Navigator.of(context).push(
                                        MaterialPageRoute(
                                          builder: (_) => const WebPageScreen(
                                            title: 'Kebijakan Privasi',
                                            url: AppConfig.privacyPolicyUrl,
                                          ),
                                        ),
                                      ),
                                      icon: const Icon(Icons.privacy_tip_outlined, size: 16),
                                      label: const Text('Privasi'),
                                    ),
                                    TextButton.icon(
                                      onPressed: () => Navigator.of(context).push(
                                        MaterialPageRoute(
                                          builder: (_) => const WebPageScreen(
                                            title: 'Syarat & Ketentuan',
                                            url: AppConfig.termsUrl,
                                          ),
                                        ),
                                      ),
                                      icon: const Icon(Icons.description_outlined, size: 16),
                                      label: const Text('Ketentuan'),
                                    ),
                                    TextButton.icon(
                                      style: TextButton.styleFrom(foregroundColor: Colors.red),
                                      onPressed: () async {
                                        final ok = await showDialog<bool>(
                                          context: context,
                                          builder: (ctx) => AlertDialog(
                                            title: const Text('Hapus / Nonaktifkan Akun?'),
                                            content: const Text(
                                              'Akun Anda akan dinonaktifkan dan dijadwalkan untuk penghapusan permanen.',
                                            ),
                                            actions: [
                                              TextButton(
                                                  onPressed: () => Navigator.pop(ctx, false),
                                                  child: const Text('Batal')),
                                              FilledButton(
                                                  style: FilledButton.styleFrom(
                                                      backgroundColor: Colors.red),
                                                  onPressed: () => Navigator.pop(ctx, true),
                                                  child: const Text('Nonaktifkan Akun')),
                                            ],
                                          ),
                                        );
                                        if (ok == true && mounted) {
                                          await auth.api.post('/account/delete');
                                          await auth.logout();
                                          if (mounted) Navigator.of(context).pop();
                                        }
                                      },
                                      icon: const Icon(Icons.delete_forever_outlined, size: 16),
                                      label: const Text('Hapus Akun'),
                                    ),
                                  ],
                                ),
                              ],
                            ],
                          ),
                        ),
                      const Divider(),
                      ..._posts.map(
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
    );
  }
}

class _StatItem extends StatelessWidget {
  final String label;
  final String value;
  const _StatItem(this.label, this.value);

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(value, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold)),
        Text(label, style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
      ],
    );
  }
}
