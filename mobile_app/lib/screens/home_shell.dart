import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'communities_screen.dart';
import 'explore_screen.dart';
import 'feed_screen.dart';
import 'login_screen.dart';
import 'messages_screen.dart';
import 'notifications_screen.dart';
import 'profile_screen.dart';
import 'radar_screen.dart';

class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  static const _titles = [
    'Green Forum IHI',
    'Jelajah',
    'Komunitas',
    'Pindai Rekan',
    'Pesan',
  ];

  final _pages = const [
    FeedScreen(),
    ExploreScreen(),
    CommunitiesScreen(),
    RadarScreen(),
    MessagesScreen(),
  ];

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthProvider>();
    final user = auth.user;

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            const Icon(Icons.eco, color: Color(0xFF15803D)),
            const SizedBox(width: 8),
            Text(_titles[_index], style: const TextStyle(fontWeight: FontWeight.bold)),
          ],
        ),
        actions: [
          if (user != null) ...[
            IconButton(
              icon: Badge(
                isLabelVisible: user.unreadNotifications > 0,
                label: Text('${user.unreadNotifications}'),
                child: const Icon(Icons.notifications_outlined),
              ),
              onPressed: () async {
                await Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const NotificationsScreen()),
                );
                if (mounted) auth.refreshMe();
              },
            ),
            Padding(
              padding: const EdgeInsets.only(right: 10),
              child: GestureDetector(
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute(
                    builder: (_) => ProfileScreen(usernameOrId: user.username),
                  ),
                ),
                child: UserAvatar(url: user.avatarUrl, name: user.name, radius: 16),
              ),
            ),
          ] else
            TextButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(builder: (_) => const LoginScreen()),
              ),
              child: const Text('Masuk'),
            ),
        ],
      ),
      body: IndexedStack(index: _index, children: _pages),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: [
          const NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home),
            label: 'Beranda',
          ),
          const NavigationDestination(
            icon: Icon(Icons.explore_outlined),
            selectedIcon: Icon(Icons.explore),
            label: 'Jelajah',
          ),
          const NavigationDestination(
            icon: Icon(Icons.groups_outlined),
            selectedIcon: Icon(Icons.groups),
            label: 'Komunitas',
          ),
          const NavigationDestination(
            icon: Icon(Icons.radar),
            label: 'Radar',
          ),
          NavigationDestination(
            icon: Badge(
              isLabelVisible: (user?.unreadMessages ?? 0) > 0,
              label: Text('${user?.unreadMessages ?? 0}'),
              child: const Icon(Icons.chat_bubble_outline),
            ),
            selectedIcon: const Icon(Icons.chat_bubble),
            label: 'Pesan',
          ),
        ],
      ),
    );
  }
}
