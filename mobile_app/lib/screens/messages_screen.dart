import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/message_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'chat_thread_screen.dart';
import 'login_screen.dart';

class MessagesScreen extends StatefulWidget {
  const MessagesScreen({super.key});

  @override
  State<MessagesScreen> createState() => _MessagesScreenState();
}

class _MessagesScreenState extends State<MessagesScreen> {
  List<MessageContactModel> _contacts = [];
  bool _loading = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (context.read<AuthProvider>().isAuthenticated) {
        _load();
      }
    });
  }

  Future<void> _load() async {
    setState(() => _loading = true);
    try {
      final res = await context.read<AuthProvider>().api.get('/messages');
      _contacts = (res['data'] as List? ?? [])
          .map((e) => MessageContactModel.fromJson(Map<String, dynamic>.from(e)))
          .toList();
    } catch (_) {}
    if (mounted) setState(() => _loading = false);
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    if (!auth.isAuthenticated) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.chat_bubble_outline, size: 64, color: Color(0xFF15803D)),
              const SizedBox(height: 12),
              const Text(
                'Pesan Langsung (DM)',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 6),
              const Text(
                'Masuk untuk berkirim pesan dengan sesama anggota Green Forum.',
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () async {
                  final ok = await Navigator.of(context).push<bool>(
                    MaterialPageRoute(builder: (_) => const LoginScreen()),
                  );
                  if (ok == true) _load();
                },
                child: const Text('Masuk Sekarang'),
              ),
            ],
          ),
        ),
      );
    }

    return _loading
        ? const Center(child: CircularProgressIndicator())
        : RefreshIndicator(
            onRefresh: _load,
            child: ListView.separated(
              itemCount: _contacts.length,
              separatorBuilder: (_, __) => const Divider(height: 1),
              itemBuilder: (_, i) {
                final c = _contacts[i];
                return ListTile(
                  leading: UserAvatar(url: c.avatarUrl, name: c.name),
                  title: Text(c.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                  subtitle: Text(
                    c.lastMessageBody ?? '@${c.username} · ${c.role}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  trailing: c.unreadCount > 0
                      ? CircleAvatar(
                          radius: 11,
                          backgroundColor: const Color(0xFF16A34A),
                          child: Text(
                            '${c.unreadCount}',
                            style: const TextStyle(color: Colors.white, fontSize: 11),
                          ),
                        )
                      : null,
                  onTap: () async {
                    await Navigator.of(context).push(
                      MaterialPageRoute(
                        builder: (_) => ChatThreadScreen(peerId: c.id, peerName: c.name),
                      ),
                    );
                    await auth.refreshMe();
                    _load();
                  },
                );
              },
            ),
          );
  }
}
