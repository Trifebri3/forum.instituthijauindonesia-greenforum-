import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:provider/provider.dart';

import '../models/radar_peer_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/discussion_card.dart';
import 'chat_thread_screen.dart';
import 'login_screen.dart';
import 'profile_screen.dart';

class RadarScreen extends StatefulWidget {
  const RadarScreen({super.key});

  @override
  State<RadarScreen> createState() => _RadarScreenState();
}

class _RadarScreenState extends State<RadarScreen> {
  List<RadarPeerModel> _peers = [];
  double _radiusKm = 25;
  bool _loading = false;
  bool _radarEnabled = false;
  String _visibilityScope = 'everyone';
  String? _statusMessage;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (context.read<AuthProvider>().isAuthenticated) {
        _fetchNearby();
      }
    });
  }

  Future<void> _fetchNearby({double? lat, double? lng}) async {
    setState(() => _loading = true);
    try {
      final res = await context.read<AuthProvider>().api.get('/radar/nearby', query: {
        'radius_km': _radiusKm.round(),
        if (lat != null) 'lat': lat,
        if (lng != null) 'lng': lng,
      });
      final data = res['data'] ?? res['peers'] ?? [];
      if (data is List) {
        _peers = data
            .map((e) => RadarPeerModel.fromJson(Map<String, dynamic>.from(e)))
            .toList();
      }
    } catch (e) {
      _statusMessage = e.toString();
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _updateGpsLocation() async {
    final consent = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Izin Pindai Rekan'),
        content: const Text(
          'Lokasi Anda akan dienkripsi dan dibulatkan untuk menemukan rekan Green Forum di sekitar Anda sesuai pengaturan privasi.',
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: const Text('Batal')),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: const Text('Setuju & Pindai')),
        ],
      ),
    );
    if (consent != true || !mounted) return;

    setState(() => _loading = true);
    try {
      var perm = await Geolocator.checkPermission();
      if (perm == LocationPermission.denied) {
        perm = await Geolocator.requestPermission();
      }
      if (perm == LocationPermission.denied || perm == LocationPermission.deniedForever) {
        throw Exception('Izin lokasi ditolak. Aktifkan izin lokasi di Pengaturan Android.');
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(accuracy: LocationAccuracy.medium),
      );

      await context.read<AuthProvider>().api.post('/radar/location', body: {
        'consent_accepted': true,
        'latitude': pos.latitude,
        'longitude': pos.longitude,
        'visibility_scope': _visibilityScope,
      });

      _radarEnabled = true;
      await _fetchNearby(lat: pos.latitude, lng: pos.longitude);
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _updatePrivacy(bool enabled, String scope) async {
    await context.read<AuthProvider>().api.post('/radar/privacy', body: {
      'is_radar_enabled': enabled,
      'visibility_scope': scope,
    });
    setState(() {
      _radarEnabled = enabled;
      _visibilityScope = scope;
    });
    _fetchNearby();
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
              const Icon(Icons.radar, size: 64, color: Color(0xFF15803D)),
              const SizedBox(height: 12),
              const Text(
                'Pindai Rekan Terdekat',
                style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 6),
              const Text(
                'Masuk untuk menemukan anggota & alumni IHI di sekitar Anda.',
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 16),
              FilledButton(
                onPressed: () => Navigator.of(context).push(
                  MaterialPageRoute(builder: (_) => const LoginScreen()),
                ),
                child: const Text('Masuk Sekarang'),
              ),
            ],
          ),
        ),
      );
    }

    return Column(
      children: [
        Card(
          margin: const EdgeInsets.all(12),
          elevation: 0,
          color: const Color(0xFFECFDF5),
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Radar Pindai Rekan',
                      style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                    ),
                    Switch(
                      value: _radarEnabled,
                      onChanged: (v) => _updatePrivacy(v, _visibilityScope),
                    ),
                  ],
                ),
                Row(
                  children: [
                    Text('Radius: ${_radiusKm.round()} km'),
                    Expanded(
                      child: Slider(
                        min: 5,
                        max: 200,
                        divisions: 39,
                        value: _radiusKm,
                        onChanged: (v) => setState(() => _radiusKm = v),
                        onChangeEnd: (_) => _fetchNearby(),
                      ),
                    ),
                  ],
                ),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        value: _visibilityScope,
                        isDense: true,
                        decoration: const InputDecoration(
                          labelText: 'Privasi',
                          border: OutlineInputBorder(),
                        ),
                        items: const [
                          DropdownMenuItem(value: 'everyone', child: Text('Semua Anggota')),
                          DropdownMenuItem(value: 'followers', child: Text('Pengikut Saja')),
                          DropdownMenuItem(value: 'same_program', child: Text('Satu Program')),
                          DropdownMenuItem(value: 'hidden', child: Text('Sembunyikan')),
                        ],
                        onChanged: (v) {
                          if (v != null) _updatePrivacy(_radarEnabled, v);
                        },
                      ),
                    ),
                    const SizedBox(width: 10),
                    FilledButton.icon(
                      onPressed: _loading ? null : _updateGpsLocation,
                      icon: const Icon(Icons.my_location),
                      label: const Text('Perbarui GPS'),
                    ),
                  ],
                ),
              ],
            ),
          ),
        ),
        if (_statusMessage != null)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14),
            child: Text(_statusMessage!, style: const TextStyle(color: Colors.red)),
          ),
        Expanded(
          child: _loading
              ? const Center(child: CircularProgressIndicator())
              : _peers.isEmpty
                  ? const Center(child: Text('Belum ada rekan aktif dalam radius ini.'))
                  : RefreshIndicator(
                      onRefresh: _fetchNearby,
                      child: ListView.builder(
                        itemCount: _peers.length,
                        itemBuilder: (_, i) {
                          final p = _peers[i];
                          return ListTile(
                            leading: UserAvatar(url: p.avatarUrl, name: p.name),
                            title: Text(p.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                            subtitle: Text(
                              [
                                '@${p.username}',
                                if (p.city != null && p.city!.isNotEmpty) p.city!,
                                if (p.distanceKm != null)
                                  '${p.distanceKm!.toStringAsFixed(1)} km',
                              ].join(' · '),
                            ),
                            trailing: IconButton(
                              icon: const Icon(Icons.chat_outlined),
                              onPressed: () => Navigator.of(context).push(
                                MaterialPageRoute(
                                  builder: (_) =>
                                      ChatThreadScreen(peerId: p.id, peerName: p.name),
                                ),
                              ),
                            ),
                            onTap: () => Navigator.of(context).push(
                              MaterialPageRoute(
                                builder: (_) => ProfileScreen(usernameOrId: p.username),
                              ),
                            ),
                          );
                        },
                      ),
                    ),
        ),
      ],
    );
  }
}
