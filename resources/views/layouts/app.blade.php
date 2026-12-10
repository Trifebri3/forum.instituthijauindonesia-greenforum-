<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#059669">
    <title>@yield('title', 'Green Forum | Institut Hijau Indonesia')</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/favicon-32.png') }}?v=2">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/icon-192.png') }}?v=2">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}?v=2">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    </style>
</head>
<body class="bg-[#fbfbfb] text-slate-900 antialiased min-h-full flex flex-col pb-16 lg:pb-0 selection:bg-emerald-600 selection:text-white"
      x-data="{
          createModalOpen: false,
          searchModalOpen: false,
          profileMenuOpen: false,
          mobileMenuOpen: false,
          showPollBuilder: false,
          imagePreviews: []
      }">

    <!-- Smooth Page Transition & Loading Overlay -->
    <div id="gf-page-loader" class="fixed inset-0 z-50 bg-white/95 backdrop-blur-sm flex flex-col items-center justify-center gap-3 transition-opacity duration-300 opacity-0 pointer-events-none">
        <img src="{{ asset('images/logogreenforum.webp') }}?v=2" alt="Green Forum" width="64" height="64" class="w-16 h-16 rounded-2xl object-contain animate-pulse">
        <div class="text-center leading-tight">
            <div class="text-base font-black tracking-tight text-slate-900">Green Forum</div>
            <div class="text-[11px] font-bold text-emerald-700 tracking-wide mt-0.5">Connect · Discuss · Collaborate</div>
        </div>
        <div class="w-28 h-1 bg-slate-100 rounded-full overflow-hidden mt-1">
            <div class="h-full w-1/2 bg-emerald-600 rounded-full animate-[pulse_1s_ease-in-out_infinite]"></div>
        </div>
    </div>

    <!-- Floating Toast -->
    <div id="thread-toast" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 pointer-events-none opacity-0 transition-all duration-300 transform -translate-y-2">
        <div class="bg-slate-950/95 backdrop-blur-md text-white text-xs font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-800">
            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
            </svg>
            <span id="toast-message">Berhasil!</span>
        </div>
    </div>

    <!-- TOP BAR -->
    <header class="sticky top-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-[0_1px_4px_rgba(0,0,0,0.03)]">
        <div class="max-w-7xl mx-auto h-16 px-4 sm:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <button type="button" @click="mobileMenuOpen = true" class="lg:hidden p-2 -ml-1 rounded-xl text-slate-600 hover:bg-slate-100 hover:text-emerald-700 transition-colors cursor-pointer" title="Menu Lengkap">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>
                <a href="{{ route('forum.index') }}" class="flex items-center group" title="Green Forum">
                    <img src="{{ asset('images/logogreenforum.webp') }}?v=2" alt="Green Forum" width="40" height="40" class="h-10 w-10 rounded-xl object-contain transition-transform duration-200 group-hover:scale-105" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display: none;" class="w-10 h-10 rounded-xl bg-emerald-700 text-white font-black text-xs items-center justify-center">GF</div>
                </a>

                <a href="{{ config('services.portal.url') }}/dashboard"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold text-slate-600 bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 transition-all ml-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
                    </svg>
                    <span>My Program</span>
                </a>
            </div>

            <!-- Search Bar Tengah Desktop -->
            <form action="{{ route('explore') }}" method="GET" class="hidden md:flex items-center w-80 bg-slate-100 rounded-full px-3.5 py-1.5 border border-transparent focus-within:border-emerald-400 focus-within:bg-white transition">
                <svg class="w-4 h-4 text-slate-400 mr-2 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari diskusi, #hashtag, atau akun..." class="w-full bg-transparent text-xs outline-none text-slate-700 placeholder:text-slate-400">
            </form>

            <!-- Kanan: Bell + DM + Avatar -->
            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('messages.index') }}" class="relative p-2 rounded-full text-slate-600 hover:text-emerald-700 hover:bg-slate-100 transition" title="Pesan Langsung">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                        </svg>
                        @php $unreadDm = auth()->user()->unreadMessagesCount(); @endphp
                        @if($unreadDm > 0)
                            <span class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 rounded-full bg-emerald-600 text-white text-[9px] font-black flex items-center justify-center border-2 border-white">{{ $unreadDm }}</span>
                        @endif
                    </a>

                    <!-- Bell Dropdown -->
                    <div class="relative"
                         x-data="{
                             open: false,
                             loading: false,
                             unread: {{ auth()->user()->unreadNotificationsCount() }},
                             items: [],
                             load() {
                                 this.loading = true;
                                 fetch('{{ route('notifications.index') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                                     .then(r => r.json())
                                     .then(d => { this.items = d.notifications || []; this.unread = d.unread_count ?? this.unread; })
                                     .finally(() => { this.loading = false; });
                             }
                         }"
                         x-init="setInterval(() => {
                             fetch('{{ route('notifications.unreadCount') }}', { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                                 .then(r => r.ok ? r.json() : null)
                                 .then(d => { if (d && typeof d.unread_count !== 'undefined') unread = d.unread_count; })
                                 .catch(() => {});
                         }, 30000);">
                        <button type="button" @click="open = !open; if (open) load();" class="relative p-2 rounded-full text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer" title="Notifikasi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                            <span x-show="unread > 0" x-text="unread > 99 ? '99+' : unread" style="display:none;" class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-black flex items-center justify-center border-2 border-white"></span>
                        </button>

                        <div x-show="open" @click.away="open = false" style="display:none;" class="absolute right-0 mt-2 w-80 bg-white rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-xs font-black text-slate-900">Notifikasi</span>
                                <form action="{{ route('notifications.markAllRead') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">Tandai dibaca</button>
                                </form>
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="loading"><div class="p-6 text-center text-xs text-slate-400">Memuat notifikasi...</div></template>
                                <template x-if="!loading && items.length === 0"><div class="p-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</div></template>
                                <template x-for="item in items" :key="item.id">
                                    <a :href="item.url" class="block px-4 py-3 hover:bg-slate-50 transition text-xs" :class="item.is_read ? 'opacity-75' : 'bg-emerald-50/40'">
                                        <span class="font-bold text-slate-900" x-text="item.actor_name"></span>
                                        <span class="text-slate-600" x-text="' ' + item.message"></span>
                                        <span class="block text-[10px] text-slate-400 mt-0.5" x-text="item.created_at"></span>
                                    </a>
                                </template>
                            </div>
                            <a href="{{ route('notifications.index') }}" class="block text-center py-2.5 bg-slate-50 text-[11px] font-bold text-slate-600 hover:text-emerald-700 border-t border-slate-100">Lihat Semua Notifikasi</a>
                        </div>
                    </div>

                    <!-- Avatar Dropdown -->
                    <div class="relative">
                        <button type="button" @click="profileMenuOpen = !profileMenuOpen" class="flex items-center gap-1.5 p-1 rounded-full hover:bg-slate-100 transition cursor-pointer">
                            @if(auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                            @else
                                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center border border-emerald-200">{{ auth()->user()->initials() }}</div>
                            @endif
                        </button>
                        <div x-show="profileMenuOpen" @click.away="profileMenuOpen = false" style="display:none;" class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200/80 py-2 z-50 text-xs">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <div class="font-extrabold text-slate-900 truncate flex items-center gap-1">
                                    <span>{{ auth()->user()->name }}</span>
                                    @if(auth()->user()->is_verified)
                                        <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-400 truncate">{{ '@' . auth()->user()->username }} &bull; {{ auth()->user()->role }}</div>
                            </div>
                            <a href="{{ route('profile.show', auth()->user()->username ?: auth()->id()) }}" class="block px-4 py-2 font-bold text-slate-700 hover:bg-slate-50">Profil Saya</a>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('moderation.index') }}" class="block px-4 py-2 font-bold text-slate-700 hover:bg-slate-50">Meja Moderasi Admin</a>
                            @endif
                            <a href="{{ config('services.portal.url') }}/dashboard" class="block px-4 py-2 font-semibold text-slate-600 hover:bg-slate-50">Kembali ke My Program</a>
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Keluar</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-full text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-xs">Masuk SSO</a>
                @endauth
            </div>
        </div>
    </header>

    <!-- 3-COLUMN DESKTOP + CENTER MOBILE SHELL -->
    <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT SIDEBAR (Desktop) -->
        <aside class="hidden lg:block lg:col-span-3 sticky top-22 space-y-2">
            <nav class="bg-white rounded-3xl border border-slate-200/80 p-3 space-y-1 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
                <a href="{{ route('forum.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('forum.index') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z"/><path d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.432z"/></svg>
                    <span>Home / Feed</span>
                </a>
                <a href="{{ route('explore') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('explore', 'hashtag.show') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <span>Explore &amp; Trending</span>
                </a>
                <a href="{{ route('communities.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('communities.*') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/></svg>
                    <span>Komunitas</span>
                </a>
                @auth
                    <a href="{{ route('radar.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('radar.*') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                        <span>Pindai Rekan</span>
                    </a>
                    <a href="{{ route('messages.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('messages.*') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                        <span>Pesan (DM)</span>
                    </a>
                    <a href="{{ route('notifications.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('notifications.*') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                        <span>Notifikasi</span>
                    </a>
                    <a href="{{ route('profile.show', auth()->user()->username ?: auth()->id()) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-2xl text-xs font-extrabold transition {{ request()->routeIs('profile.show') ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-50' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Profil Saya</span>
                    </a>
                    <button type="button" @click="createModalOpen = true" class="w-full mt-2 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer transition shadow-sm">
                        + Mulai Diskusi
                    </button>
                @endauth
            </nav>
        </aside>

        <!-- CENTER FEED -->
        <main class="lg:col-span-6 space-y-4 min-w-0">
            @if(session('success'))
                <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                    <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if(session('error') || $errors->any())
                <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1">
                    @if(session('error'))<div>{{ session('error') }}</div>@endif
                    @foreach($errors->all() as $err)<div>- {{ $err }}</div>@endforeach
                </div>
            @endif

            @auth
                <div id="pwa-notif-prompt" class="hidden p-3 rounded-2xl bg-emerald-50/90 border border-emerald-200 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 text-emerald-900 font-bold">
                        <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                        <span>Aktifkan notifikasi aplikasi agar balasan &amp; DM muncul langsung!</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" onclick="enableAppNotifications()" class="px-3 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-extrabold cursor-pointer">Aktifkan</button>
                        <button type="button" id="pwa-install-btn" onclick="installGreenForumPwa()" class="hidden px-3 py-1.5 rounded-full bg-slate-900 hover:bg-black text-white text-[11px] font-extrabold cursor-pointer">Install App</button>
                    </div>
                </div>
            @endauth

            @yield('content')
        </main>

        <!-- RIGHT SIDEBAR (Desktop: Trending Hashtags, Communities, Suggested Users) -->
        <aside class="hidden lg:block lg:col-span-3 sticky top-22 space-y-4">
            @yield('right_sidebar')
        </aside>
    </div>

    <!-- MOBILE BOTTOM NAVIGATION -->
    <nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur border-t border-slate-200 h-14 px-3 flex items-center justify-around">
        <a href="{{ route('forum.index') }}" class="p-2 {{ request()->routeIs('forum.index') ? 'text-emerald-700' : 'text-slate-400' }}" title="Home / Feed">
            <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z"/><path d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.432z"/></svg>
        </a>
        <a href="{{ route('explore') }}" class="p-2 {{ request()->routeIs('explore') ? 'text-emerald-700' : 'text-slate-400' }}" title="Explore & Trending">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
        </a>
        @auth
            <button type="button" @click="createModalOpen = true" class="w-10 h-10 rounded-full bg-emerald-600 text-white flex items-center justify-center shadow-md cursor-pointer" title="Mulai Diskusi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            </button>
            <a href="{{ route('communities.index') }}" class="p-2 {{ request()->routeIs('communities.*') ? 'text-emerald-700' : 'text-slate-400' }}" title="Komunitas">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </a>
            <a href="{{ route('radar.index') }}" class="p-2 {{ request()->routeIs('radar.*') ? 'text-emerald-700' : 'text-slate-400' }}" title="Pindai Rekan">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
            </a>
        @else
            <a href="{{ route('radar.index') }}" class="p-2 {{ request()->routeIs('radar.*') ? 'text-emerald-700' : 'text-slate-400' }}" title="Pindai Rekan">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
            </a>
            <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-full bg-emerald-600 text-white text-xs font-bold">Masuk</a>
        @endauth
    </nav>

    <!-- MOBILE FULL MENU DRAWER (ALL DESKTOP FEATURES) -->
    <div x-show="mobileMenuOpen" style="display: none;" class="lg:hidden fixed inset-0 z-50 flex">
        <div @click="mobileMenuOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"></div>
        <div class="relative w-72 max-w-[85vw] bg-white h-full shadow-2xl border-r border-slate-200 flex flex-col z-10 overflow-y-auto">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/logogreenforum.webp') }}?v=2" alt="Green Forum" width="32" height="32" class="h-8 w-8 rounded-lg object-contain">
                    <span class="text-sm font-black text-slate-900">Green Forum</span>
                </div>
                <button type="button" @click="mobileMenuOpen = false" class="p-1.5 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <nav class="p-3 space-y-1 flex-1">
                <a href="{{ route('forum.index') }}" @click="mobileMenuOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('forum.index') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z"/><path d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.432z"/></svg>
                    Home / Feed
                </a>
                <a href="{{ route('explore') }}" @click="mobileMenuOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('explore') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    Explore &amp; Trending
                </a>
                <a href="{{ route('communities.index') }}" @click="mobileMenuOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('communities.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Komunitas
                </a>
                <a href="{{ route('radar.index') }}" @click="mobileMenuOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('radar.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                    Pindai Rekan
                </a>

                @auth
                    @php
                        $drawerUnreadDm = auth()->user()->unreadMessagesCount();
                        $drawerUnreadNotif = auth()->user()->unreadNotificationsCount();
                    @endphp
                    <a href="{{ route('messages.index') }}" @click="mobileMenuOpen = false" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('messages.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/></svg>
                            Pesan (DM)
                        </span>
                        @if($drawerUnreadDm > 0)
                            <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-bold">{{ $drawerUnreadDm }}</span>
                        @endif
                    </a>
                    <a href="{{ route('notifications.index') }}" @click="mobileMenuOpen = false" class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('notifications.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                            Notifikasi
                        </span>
                        @if($drawerUnreadNotif > 0)
                            <span class="px-2 py-0.5 rounded-full bg-rose-500 text-white text-[10px] font-bold">{{ $drawerUnreadNotif }}</span>
                        @endif
                    </a>
                    <a href="{{ route('profile.show', auth()->user()->username ?: auth()->id()) }}" @click="mobileMenuOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('profile.show') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Profil Saya
                    </a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('moderation.index') }}" @click="mobileMenuOpen = false" class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold {{ request()->routeIs('moderation.*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-700 hover:bg-slate-50' }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                            Meja Moderasi Admin
                        </a>
                    @endif

                    <div class="pt-3">
                        <button type="button" @click="mobileMenuOpen = false; createModalOpen = true" class="w-full py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm shadow-sm transition-all cursor-pointer">
                            + Mulai Diskusi
                        </button>
                    </div>
                @endauth
            </nav>

            <div class="p-4 border-t border-slate-100 space-y-2">
                <a href="{{ config('services.portal.url') }}/dashboard" class="flex items-center justify-center gap-2 w-full py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50">
                    Kembali ke My Program
                </a>
            </div>
        </div>
    </div>

    <!-- MODAL COMPOSE (Multi-Foto + Komunitas + Polling + Hashtag) -->
    @auth
        @php $modalCommunities = \App\Models\Community::orderBy('name')->get(); @endphp
        <div x-show="createModalOpen" style="display:none;" class="fixed inset-0 z-50 flex items-center justify-center px-4 bg-slate-900/50 backdrop-blur-xs">
            <div @click.away="createModalOpen = false" class="w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 space-y-4 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900">Mulai Topik di Green Forum</h3>
                    <button type="button" @click="createModalOpen = false" class="text-xs font-bold text-slate-400 hover:text-slate-700 cursor-pointer">Batal</button>
                </div>
                <form action="{{ route('forum.discussion.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div>
                        <select name="community_id" class="w-full p-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-700 bg-slate-50">
                            <option value="">Feed Umum (Semua Pengguna)</option>
                            @foreach($modalCommunities as $mc)
                                <option value="{{ $mc->id }}">Komunitas: {{ $mc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <input type="text" name="title" required placeholder="Judul topik diskusi..." class="w-full p-3 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none">
                    <textarea name="content" rows="4" required placeholder="Tulis gagasan Anda... Gunakan #hashtag atau @username untuk mention." class="w-full p-3 rounded-2xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>

                    <!-- Polling Builder -->
                    <div x-show="showPollBuilder" style="display:none;" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2">
                        <span class="block text-[10px] font-black uppercase text-slate-500">Jajak Pendapat / Polling</span>
                        <input type="text" name="poll_question" placeholder="Pertanyaan polling..." class="w-full p-2.5 rounded-xl border border-slate-200 text-xs bg-white">
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" name="poll_options[]" placeholder="Opsi 1..." class="p-2 rounded-xl border border-slate-200 text-xs bg-white">
                            <input type="text" name="poll_options[]" placeholder="Opsi 2..." class="p-2 rounded-xl border border-slate-200 text-xs bg-white">
                            <input type="text" name="poll_options[]" placeholder="Opsi 3 (opsional)" class="p-2 rounded-xl border border-slate-200 text-xs bg-white">
                            <input type="text" name="poll_options[]" placeholder="Opsi 4 (opsional)" class="p-2 rounded-xl border border-slate-200 text-xs bg-white">
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-1 flex-wrap">
                        <div class="flex items-center gap-2">
                            <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/></svg>
                                <span>Foto</span>
                                <input type="file" name="images[]" accept="image/*" multiple class="hidden" @change="imagePreviews=[]; Array.from($event.target.files).slice(0,4).forEach(f=>{ const r=new FileReader(); r.onload=e=>imagePreviews.push(e.target.result); r.readAsDataURL(f); })">
                            </label>
                            <button type="button" @click="showPollBuilder = !showPollBuilder" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                                <span>Polling</span>
                            </button>
                        </div>
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer transition">+ Posting</button>
                    </div>

                    <div x-show="imagePreviews.length > 0" class="grid grid-cols-2 gap-2 pt-1">
                        <template x-for="(src, idx) in imagePreviews" :key="idx">
                            <img :src="src" class="h-32 w-full rounded-2xl object-cover border border-slate-200">
                        </template>
                    </div>
                </form>
            </div>
        </div>
    @endauth

    <script>
        function showForumToast(msg) {
            const toast = document.getElementById('thread-toast');
            const label = document.getElementById('toast-message');
            if (!toast || !label) return;
            label.textContent = msg;
            toast.classList.remove('opacity-0', '-translate-y-2');
            setTimeout(() => toast.classList.add('opacity-0', '-translate-y-2'), 2600);
        }
        // Smooth page transition loader saat berpindah halaman atau submit form
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link) return;
            const href = link.getAttribute('href') || '';
            if (href.startsWith('#') || link.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey) return;
            if (href.startsWith('/') || href.startsWith(window.location.origin)) {
                const loader = document.getElementById('gf-page-loader');
                if (loader) {
                    loader.classList.remove('opacity-0', 'pointer-events-none');
                }
            }
        });
        window.addEventListener('pageshow', () => {
            const loader = document.getElementById('gf-page-loader');
            if (loader) loader.classList.add('opacity-0', 'pointer-events-none');
        });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }

        // PWA Install Prompt & Native App Notification Poller
        let deferredInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredInstallPrompt = e;
            const installBtn = document.getElementById('pwa-install-btn');
            if (installBtn) installBtn.classList.remove('hidden');
        });

        async function installGreenForumPwa() {
            if (!deferredInstallPrompt) return;
            deferredInstallPrompt.prompt();
            await deferredInstallPrompt.userChoice;
            deferredInstallPrompt = null;
            const installBtn = document.getElementById('pwa-install-btn');
            if (installBtn) installBtn.classList.add('hidden');
        }

        async function enableAppNotifications() {
            if (!('Notification' in window)) return;
            const perm = await Notification.requestPermission();
            const btn = document.getElementById('pwa-notif-prompt');
            if (btn && perm !== 'default') btn.classList.add('hidden');
            if (perm === 'granted') {
                showForumToast('Notifikasi aplikasi Green Forum aktif!');
            }
        }

        @auth
        (function initAppPushNotifications() {
            if ('Notification' in window && Notification.permission === 'default') {
                const promptEl = document.getElementById('pwa-notif-prompt');
                if (promptEl) promptEl.classList.remove('hidden');
            }

            const LAST_NOTIF_KEY = 'gf_last_pushed_notif_id';
            async function checkAndPushNativeNotification() {
                if (!('Notification' in window) || Notification.permission !== 'granted') return;
                try {
                    const res = await fetch('{{ route('notifications.index') }}', {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const list = data.notifications || [];
                    const latestUnread = list.find(n => !n.is_read);
                    if (!latestUnread) return;

                    const lastId = parseInt(localStorage.getItem(LAST_NOTIF_KEY) || '0', 10);
                    if (latestUnread.id > lastId) {
                        localStorage.setItem(LAST_NOTIF_KEY, String(latestUnread.id));
                        const reg = await navigator.serviceWorker?.ready;
                        const title = 'Green Forum — ' + (latestUnread.actor_name || 'Notifikasi Baru');
                        const options = {
                            body: latestUnread.message,
                            icon: '/images/icon-192.png',
                            badge: '/images/favicon-32.png',
                            tag: 'gf-notif-' + latestUnread.id,
                            vibrate: [120, 60, 120],
                            data: { url: latestUnread.url || '/' }
                        };
                        if (reg && reg.showNotification) {
                            reg.showNotification(title, options);
                        } else {
                            new Notification(title, options);
                        }
                    }
                } catch (e) {}
            }

            setInterval(checkAndPushNativeNotification, 15000);
        })();
        @endauth
    </script>
</body>
</html>
