@extends('layouts.app')

@section('title', 'Pindai Rekan (Nearby Peers Radar) — Green Forum')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<div class="space-y-4">
    <!-- Header & Status Privasi -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-black uppercase tracking-wider text-emerald-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                    <span>Nearby Peers Radar</span>
                </div>
                <h1 class="text-lg font-black text-slate-900 mt-1">Pindai Rekan &amp; Alumni Terdekat</h1>
                <p class="text-xs text-slate-500">Temukan rekan gerakan hijau di sekitar Anda atau di kota yang sama secara aman &amp; terenkripsi.</p>
            </div>

            <button type="button" onclick="detectAndUpdateLocation()" class="px-4 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer transition shadow-xs shrink-0">
                Pindai Lokasi Saya
            </button>
        </div>

        <!-- Opt-In Consent & Privacy Control -->
        <div class="p-4 rounded-2xl {{ $myLocation->is_radar_enabled ? 'bg-emerald-50/70 border border-emerald-200' : 'bg-amber-50/70 border border-amber-200' }} space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="text-xs space-y-1">
                    <div class="font-extrabold text-slate-900">
                        Status Radar Anda: {{ $myLocation->is_radar_enabled ? 'Aktif (' . ($myLocation->city ?: 'Lokasi Terenkripsi') . ')' : 'Nonaktif (Lokasi Disembunyikan)' }}
                    </div>
                    <p class="text-[11px] text-slate-600">
                        Privasi Human-First: koordinat presisi Anda dienkripsi AES-256, hanya jarak perkiraan &amp; kota yang tampil sesuai kontrol visibilitas Anda.
                    </p>
                </div>
            </div>

            <form action="{{ route('radar.privacy.update') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                @csrf
                <select name="is_radar_enabled" class="sm:col-span-4 p-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700">
                    <option value="1" {{ $myLocation->is_radar_enabled ? 'selected' : '' }}>Radar Aktif (Terlihat)</option>
                    <option value="0" {{ !$myLocation->is_radar_enabled ? 'selected' : '' }}>Nonaktifkan &amp; Hapus Lokasi</option>
                </select>
                <select name="visibility_scope" class="sm:col-span-5 p-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700">
                    <option value="everyone" {{ ($myLocation->visibility_scope ?? 'everyone') === 'everyone' ? 'selected' : '' }}>Siapa saja di Green Forum</option>
                    <option value="same_program" {{ $myLocation->visibility_scope === 'same_program' ? 'selected' : '' }}>Hanya Rekan Se-Program</option>
                    <option value="followers" {{ $myLocation->visibility_scope === 'followers' ? 'selected' : '' }}>Hanya Pengikut &amp; Diikuti</option>
                    <option value="hidden" {{ $myLocation->visibility_scope === 'hidden' ? 'selected' : '' }}>Sembunyikan Sepenuhnya</option>
                </select>
                <button type="submit" class="sm:col-span-3 py-2 px-3 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-extrabold cursor-pointer">
                    Simpan Privasi
                </button>
            </form>
        </div>

        <!-- Filter Radius & Kota -->
        <form action="{{ route('radar.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
            <select name="radius" class="sm:col-span-4 p-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-700">
                @foreach([5, 10, 25, 50, 100] as $r)
                    <option value="{{ $r }}" {{ $radiusKm === $r ? 'selected' : '' }}>Radius {{ $r }} km</option>
                @endforeach
            </select>
            <input type="text" name="city" value="{{ $cityFilter }}" list="radar-cities" placeholder="Filter berdasarkan kota (opsional)..." class="sm:col-span-6 p-2.5 rounded-xl border border-slate-200 text-xs outline-none focus:ring-2 focus:ring-emerald-500">
            <datalist id="radar-cities">
                @foreach($availableCities as $c)
                    <option value="{{ $c }}">
                @endforeach
            </datalist>
            <button type="submit" class="sm:col-span-2 py-2.5 px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Filter</button>
        </form>
    </div>

    <!-- Peta Radar Interaktif -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-3 overflow-hidden">
        <div id="radar-map" class="w-full h-72 rounded-2xl z-10"></div>
    </div>

    <!-- Daftar Rekan Terdekat -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-xs font-black uppercase tracking-wider text-slate-900">Rekan Terdeteksi ({{ $peers->count() }})</h2>
            <span class="text-[11px] text-slate-400">Hanya menampilkan akun dengan izin lokasi aktif</span>
        </div>

        <div class="space-y-2.5">
            @forelse($peers as $peer)
                <div class="p-3.5 rounded-2xl border border-slate-100 bg-slate-50/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ route('profile.show', $peer['username']) }}" class="flex items-center gap-3 min-w-0">
                        <div class="relative shrink-0">
                            @if($peer['avatar_url'])
                                <img src="{{ $peer['avatar_url'] }}" alt="{{ $peer['name'] }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                            @else
                                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center">{{ $peer['initials'] }}</div>
                            @endif
                            @if($peer['is_online'])
                                <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-500 border-2 border-white" title="Aktif"></span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1 flex-wrap">
                                <span class="truncate">{{ $peer['name'] }}</span>
                                @if($peer['is_verified'])
                                    <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                                @if($peer['is_alumni'])
                                    <span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[9px] font-black uppercase">Alumni</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                {{ $peer['city'] ?: 'Indonesia' }}
                                @if($peer['distance_km'] !== null)
                                    &bull; <strong class="text-emerald-700">~{{ $peer['distance_km'] }} km</strong>
                                @endif
                                &bull; {{ $peer['last_active_human'] }}
                            </div>
                        </div>
                    </a>

                    <div class="flex items-center gap-2 shrink-0">
                        <form action="{{ route('users.follow', $peer['user_id']) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-full text-[11px] font-extrabold cursor-pointer {{ auth()->user()->isFollowing($peer['user_id']) ? 'bg-slate-200 text-slate-700' : 'bg-slate-900 text-white' }}">
                                {{ auth()->user()->isFollowing($peer['user_id']) ? 'Following' : 'Follow' }}
                            </button>
                        </form>
                        <a href="{{ route('messages.thread', $peer['user_id']) }}" class="px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-extrabold inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
                            <span>Ajak Ngobrol</span>
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-2xl">
                    Belum ada rekan terdeteksi di radius/kota ini. Coba perluas radius atau klik <strong>Pindai Lokasi Saya</strong>.
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Form tersembunyi untuk Opt-In Geolokasi HTML5 -->
<form id="geo-update-form" action="{{ route('radar.location.update') }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="consent_accepted" value="1">
    <input type="hidden" name="latitude" id="geo-lat">
    <input type="hidden" name="longitude" id="geo-lng">
    <input type="hidden" name="city" id="geo-city">
    <input type="hidden" name="province" id="geo-province">
</form>

<script>
    const mapLat = {{ $lat ?? -6.2088 }};
    const mapLng = {{ $lng ?? 106.8456 }};
    const radiusMeters = {{ $radiusKm * 1000 }};
    const peersData = @json($peers);

    const radarMap = L.map('radar-map').setView([mapLat, mapLng], 11);
    const streetLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    }).addTo(radarMap);

    const satLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri'
    });

    L.control.layers({ 'Peta Jalan': streetLayer, 'Satelit': satLayer }).addTo(radarMap);

    L.circle([mapLat, mapLng], {
        color: '#059669',
        fillColor: '#10b981',
        fillOpacity: 0.12,
        radius: radiusMeters
    }).addTo(radarMap);

    const chatBaseUrl = @json(url('/messages'));
    const profileBaseUrl = @json(url('/u'));

    peersData.forEach((p) => {
        if (p.lat_rounded && p.lng_rounded) {
            const distLabel = p.distance_km !== null ? ('~' + p.distance_km + ' km') : '';
            const popupHtml =
                '<div style="font-family:Plus Jakarta Sans,sans-serif;min-width:160px;">' +
                    '<div style="font-weight:800;font-size:13px;color:#0f172a;">' + p.name + '</div>' +
                    '<div style="font-size:11px;color:#64748b;margin:2px 0 8px;">' + (p.city || 'Indonesia') + ' ' + distLabel + '</div>' +
                    '<div style="display:flex;gap:6px;">' +
                        '<a href="' + chatBaseUrl + '/' + p.user_id + '" style="flex:1;text-align:center;background:#059669;color:#fff;padding:5px 10px;border-radius:9999px;font-size:11px;font-weight:700;text-decoration:none;">Ajak Ngobrol</a>' +
                        '<a href="' + profileBaseUrl + '/' + p.username + '" style="text-align:center;background:#f1f5f9;color:#334155;padding:5px 10px;border-radius:9999px;font-size:11px;font-weight:700;text-decoration:none;">Profil</a>' +
                    '</div>' +
                '</div>';
            L.marker([p.lat_rounded, p.lng_rounded])
                .addTo(radarMap)
                .bindPopup(popupHtml);
        }
    });

    function detectAndUpdateLocation() {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung HTML5 Geolocation.');
            return;
        }
        if (!confirm('Izinkan Green Forum mengakses lokasi perkiraan Anda untuk fitur Pindai Rekan? Koordinat Anda akan dienkripsi dan dapat dimatikan kapan saja.')) {
            return;
        }
        navigator.geolocation.getCurrentPosition(async (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;
            let city = '';
            let province = '';
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`);
                const geo = await res.json();
                city = geo.address?.city || geo.address?.town || geo.address?.county || '';
                province = geo.address?.state || '';
            } catch (e) {}

            document.getElementById('geo-lat').value = lat;
            document.getElementById('geo-lng').value = lng;
            document.getElementById('geo-city').value = city;
            document.getElementById('geo-province').value = province;
            document.getElementById('geo-update-form').submit();
        }, () => {
            alert('Izin lokasi ditolak atau tidak tersedia.');
        }, { enableHighAccuracy: false, timeout: 10000 });
    }
</script>
@endsection
