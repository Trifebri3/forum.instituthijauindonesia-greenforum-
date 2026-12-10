<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Green Forum | Institut Hijau Indonesia')</title>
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
<body class="bg-[#fbfbfb] text-slate-900 antialiased min-h-full flex flex-col selection:bg-emerald-600 selection:text-white"
      x-data="{
          createModalOpen: false,
          searchModalOpen: false,
          profileMenuOpen: false,
          imagePreview: null
      }">

    <!-- Floating Toast Notification -->
    <div id="thread-toast" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 pointer-events-none opacity-0 transition-all duration-300 transform -translate-y-2">
        <div class="bg-slate-950/95 backdrop-blur-md text-white text-xs font-bold px-4 py-2.5 rounded-full shadow-2xl flex items-center gap-2 border border-slate-800">
            <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
            </svg>
            <span id="toast-message">Berhasil!</span>
        </div>
    </div>

    <!-- TOP NAVIGATION BAR (Threads-Style IHI) -->
    <header class="sticky top-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/80 shadow-[0_1px_4px_rgba(0,0,0,0.03)]">
        <div class="max-w-4xl mx-auto h-16 px-4 sm:px-6 flex items-center justify-between gap-3">

            <!-- Kiri: Logo IHI + Green Forum + My Program -->
            <div class="flex items-center gap-2.5">
                <a href="{{ route('forum.index') }}" class="flex items-center gap-2.5 group focus:outline-none">
                    <img src="{{ asset('images/logo.webp') }}"
                         alt="Logo Institut Hijau Indonesia"
                         class="h-9 w-auto object-contain transition-transform duration-200 group-hover:scale-105"
                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <div style="display: none;" class="w-9 h-9 rounded-xl bg-emerald-600 text-white font-black text-xs items-center justify-center">
                        IHI
                    </div>
                    <div class="leading-tight">
                        <div class="flex items-center gap-1.5">
                            <span class="text-sm sm:text-base font-black tracking-tight text-slate-900">Green Forum</span>
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-700 block tracking-wide">Institut Hijau Indonesia</span>
                    </div>
                </a>

                <a href="{{ config('services.portal.url') }}/dashboard"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold text-slate-600 bg-slate-100 hover:bg-emerald-50 hover:text-emerald-700 transition-all ml-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/>
                    </svg>
                    <span class="hidden sm:inline">My Program</span>
                </a>
            </div>

            <!-- Tengah: Navigasi Ikon Threads-Style -->
            @php $activeFilter = $filter ?? request()->query('filter', 'latest'); @endphp
            <nav class="hidden md:flex items-center justify-center gap-1">
                <a href="{{ route('forum.index') }}"
                   class="p-2.5 px-3.5 rounded-2xl transition-all {{ request()->routeIs('forum.index') && !in_array($activeFilter, ['mine', 'bookmarked']) ? 'bg-emerald-50 text-emerald-700' : 'text-slate-400 hover:text-slate-800 hover:bg-slate-50' }}"
                   title="Beranda Diskusi">
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M11.47 3.84a.75.75 0 011.06 0l8.69 8.69a.75.75 0 101.06-1.06l-8.689-8.69a2.25 2.25 0 00-3.182 0l-8.69 8.69a.75.75 0 001.061 1.06l8.69-8.69z" />
                        <path d="M12 5.432l8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 01-.75-.75v-4.5a.75.75 0 00-.75-.75h-3a.75.75 0 00-.75.75V21a.75.75 0 01-.75.75H5.625a1.875 1.875 0 01-1.875-1.875v-6.198a2.29 2.29 0 00.091-.086L12 5.432z" />
                    </svg>
                </a>

                <button type="button" @click="searchModalOpen = true"
                        class="p-2.5 px-3.5 rounded-2xl text-slate-400 hover:text-slate-800 hover:bg-slate-50 transition-all cursor-pointer"
                        title="Cari Topik">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                    </svg>
                </button>

                @auth
                    <button type="button" @click="createModalOpen = true"
                            class="p-2.5 px-3.5 rounded-2xl text-slate-400 hover:text-emerald-700 hover:bg-emerald-50 transition-all cursor-pointer"
                            title="Buat Topik Baru">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                    </button>

                    <a href="{{ route('forum.index', ['filter' => 'mine']) }}"
                       class="p-2.5 px-3.5 rounded-2xl transition-all {{ $activeFilter === 'mine' ? 'bg-emerald-50 text-emerald-700' : 'text-slate-400 hover:text-slate-800 hover:bg-slate-50' }}"
                       title="Topik Saya">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </a>

                    <a href="{{ route('forum.index', ['filter' => 'bookmarked']) }}"
                       class="p-2.5 px-3.5 rounded-2xl transition-all {{ $activeFilter === 'bookmarked' ? 'bg-emerald-50 text-emerald-700' : 'text-slate-400 hover:text-slate-800 hover:bg-slate-50' }}"
                       title="Tersimpan">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z"/>
                        </svg>
                    </a>
                @endauth
            </nav>

            <!-- Kanan: Bell Notifikasi + Profil User -->
            <div class="flex items-center gap-2">
                @auth
                    <!-- Real-time Notification Bell Dropdown -->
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
                        <button type="button" @click="open = !open; if (open) load();"
                                class="relative p-2 rounded-full text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition cursor-pointer"
                                title="Notifikasi">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                            <span x-show="unread > 0" x-text="unread > 99 ? '99+' : unread" style="display:none;"
                                  class="absolute -top-0.5 -right-0.5 min-w-[17px] h-[17px] px-1 rounded-full bg-rose-600 text-white text-[9px] font-black flex items-center justify-center border-2 border-white"></span>
                        </button>

                        <div x-show="open" @click.away="open = false" style="display:none;"
                             class="absolute right-0 mt-2 w-80 bg-white rounded-3xl shadow-xl border border-slate-200/80 overflow-hidden z-50">
                            <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                                <span class="text-xs font-black text-slate-900">Notifikasi</span>
                                <form action="{{ route('notifications.markAllRead') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">Tandai dibaca</button>
                                </form>
                            </div>
                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                <template x-if="loading">
                                    <div class="p-6 text-center text-xs text-slate-400">Memuat notifikasi...</div>
                                </template>
                                <template x-if="!loading && items.length === 0">
                                    <div class="p-6 text-center text-xs text-slate-400">Belum ada notifikasi baru.</div>
                                </template>
                                <template x-for="item in items" :key="item.id">
                                    <a :href="item.url" class="block px-4 py-3 hover:bg-slate-50 transition text-xs" :class="item.is_read ? 'opacity-75' : 'bg-emerald-50/40'">
                                        <span class="font-bold text-slate-900" x-text="item.actor_name"></span>
                                        <span class="text-slate-600" x-text="' ' + item.message"></span>
                                        <span class="block text-[10px] text-slate-400 mt-0.5" x-text="item.created_at"></span>
                                    </a>
                                </template>
                            </div>
                            <a href="{{ route('notifications.index') }}" class="block text-center py-2.5 bg-slate-50 text-[11px] font-bold text-slate-600 hover:text-emerald-700 border-t border-slate-100">
                                Lihat Semua Notifikasi
                            </a>
                        </div>
                    </div>

                    <!-- User Avatar Menu -->
                    <div class="relative">
                        <button type="button" @click="profileMenuOpen = !profileMenuOpen" class="flex items-center gap-1.5 p-1 rounded-full hover:bg-slate-100 transition cursor-pointer">
                            @if(auth()->user()->avatar_url)
                                <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                            @else
                                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center border border-emerald-200">
                                    {{ auth()->user()->initials() }}
                                </div>
                            @endif
                        </button>

                        <div x-show="profileMenuOpen" @click.away="profileMenuOpen = false" style="display:none;"
                             class="absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200/80 py-2 z-50 text-xs">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <div class="font-extrabold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[10px] text-slate-400 truncate">{{ auth()->user()->email }}</div>
                            </div>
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
                    <a href="{{ route('login') }}" class="px-4 py-2 rounded-full text-xs font-extrabold bg-emerald-600 hover:bg-emerald-700 text-white transition shadow-xs">
                        Masuk SSO
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Feed Container -->
    <main class="flex-1 max-w-2xl w-full mx-auto px-4 py-6 space-y-4">
        @if(session('success'))
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1">
                @if(session('error'))
                    <div>{{ session('error') }}</div>
                @endif
                @foreach($errors->all() as $err)
                    <div>- {{ $err }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
    </main>

    <!-- MODAL SEARCH -->
    <div x-show="searchModalOpen" style="display:none;" class="fixed inset-0 z-50 flex items-start justify-center pt-20 px-4 bg-slate-900/40 backdrop-blur-xs">
        <div @click.away="searchModalOpen = false" class="w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200 p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-black text-slate-900">Cari Topik di Green Forum</h3>
                <button type="button" @click="searchModalOpen = false" class="text-xs font-bold text-slate-400 hover:text-slate-700 cursor-pointer">Tutup</button>
            </div>
            <form action="{{ route('forum.index') }}" method="GET" class="flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Ketik kata kunci judul atau isi diskusi..." class="flex-1 p-3 rounded-2xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 outline-none" autofocus>
                <button type="submit" class="px-5 py-2.5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Cari</button>
            </form>
        </div>
    </div>

    <!-- MODAL COMPOSE NEW TOPIC (Dengan Upload Foto!) -->
    @auth
        <div x-show="createModalOpen" style="display:none;" class="fixed inset-0 z-50 flex items-center justify-center px-4 bg-slate-900/40 backdrop-blur-xs">
            <div @click.away="createModalOpen = false" class="w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200 p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-slate-900">Mulai Topik Baru</h3>
                    <button type="button" @click="createModalOpen = false" class="text-xs font-bold text-slate-400 hover:text-slate-700 cursor-pointer">Batal</button>
                </div>
                <form action="{{ route('forum.discussion.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <input type="text" name="title" required placeholder="Judul topik diskusi..." class="w-full p-3 rounded-2xl border border-slate-200 text-xs font-bold focus:ring-2 focus:ring-emerald-500 outline-none">
                    <textarea name="content" rows="4" required placeholder="Ada yang ingin dibahas hari ini? Tulis gagasan atau pertanyaan Anda..." class="w-full p-3 rounded-2xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"></textarea>

                    <div class="flex items-center justify-between gap-3 pt-1">
                        <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                            </svg>
                            <span>Lampirkan Foto</span>
                            <input type="file" name="image" accept="image/*" class="hidden" @change="const f=$event.target.files[0]; if(f){ const r=new FileReader(); r.onload=e=>imagePreview=e.target.result; r.readAsDataURL(f); }">
                        </label>

                        <button type="submit" class="px-5 py-2.5 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer transition">
                            + Posting
                        </button>
                    </div>

                    <template x-if="imagePreview">
                        <div class="relative mt-2">
                            <img :src="imagePreview" class="max-h-48 rounded-2xl object-cover border border-slate-200">
                            <button type="button" @click="imagePreview = null" class="absolute top-2 right-2 px-2 py-1 rounded-lg bg-slate-900/75 text-white text-[10px] font-bold cursor-pointer">Hapus</button>
                        </div>
                    </template>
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
    </script>
</body>
</html>
