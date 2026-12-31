@extends('layouts.app')

@section('title', 'Moderasi & Analitik — Green Forum')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-black text-slate-900">Meja Moderasi &amp; Analitik Green Forum</h1>
            <p class="text-xs text-slate-500">Pantau semua topik, laporan konten, anti-spam, dan pembatasan/blokir akun.</p>
        </div>
        <form method="GET" action="{{ route('moderation.index') }}" class="flex items-center gap-2">
            <input type="text" name="q" value="{{ $search ?? '' }}"
                placeholder="Cari judul, isi, nama, atau email..."
                class="rounded-xl border border-slate-300 px-3 py-2 text-xs w-64 focus:border-emerald-600 focus:outline-none">
            <button type="submit" class="px-3 py-2 rounded-xl bg-emerald-700 text-white text-xs font-bold cursor-pointer">Cari</button>
            @if(!empty($search))
                <a href="{{ route('moderation.index') }}" class="px-3 py-2 rounded-xl bg-slate-200 text-slate-700 text-xs font-bold">Reset</a>
            @endif
        </form>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Total Topik</span>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalDiscussions }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Total Komentar</span>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ $totalComments }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Laporan Pending</span>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ $pendingReports }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Akun Dibatasi</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $restrictedUsersCount }}</div>
        </div>
    </div>

    {{-- Semua Topik Terbaru (Agar admin langsung lihat semua postingan termasuk spam yang belum dilaporkan) --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-black text-slate-900">Semua Topik Diskusi Terbaru</h2>
            <span class="text-[11px] text-slate-400">Menampilkan {{ $discussions->count() }} dari {{ $discussions->total() }} topik</span>
        </div>
        <div class="space-y-2.5">
            @forelse($discussions as $disc)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="space-y-1 min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ route('forum.public.show', $disc->slug) }}" target="_blank"
                                class="font-bold text-slate-900 hover:text-emerald-700 underline">
                                {{ $disc->title }}
                            </a>
                            @if($disc->community)
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">{{ $disc->community->name }}</span>
                            @endif
                            @if($disc->user?->is_blocked)
                                <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">USER DIBLOKIR</span>
                            @endif
                        </div>
                        <p class="text-slate-600 line-clamp-2">{{ \Illuminate\Support\Str::limit($disc->content, 160) }}</p>
                        <div class="text-[11px] text-slate-400">
                            Penulis: <strong class="text-slate-700">{{ $disc->user?->name ?? 'Unknown' }}</strong>
                            ({{ $disc->user?->email ?? '-' }})
                            &bull; {{ $disc->created_at?->diffForHumans() }}
                            &bull; {{ $disc->comments_count }} komentar &bull; {{ $disc->reports_count }} laporan
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0 flex-wrap">
                        <form action="{{ route('moderation.discussion.takedown', $disc->id) }}" method="POST"
                            onsubmit="return confirm('Takedown topik ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 text-white font-bold cursor-pointer">
                                Takedown Topik
                            </button>
                        </form>
                        @if($disc->user && !$disc->user->isAdmin())
                            <form action="{{ route('moderation.user.ban-purge', $disc->user->id) }}" method="POST"
                                onsubmit="return confirm('Blokir permanen {{ $disc->user->name }} dan hapus SEMUA postingannya?')">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">
                                    Blokir &amp; Hapus Semua Postingan
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 text-center py-6">Tidak ada topik ditemukan.</p>
            @endforelse
        </div>
        <div>
            {{ $discussions->links() }}
        </div>
    </div>

    {{-- Laporan Pengguna --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4">
        <h2 class="text-sm font-black text-slate-900">Laporan Pengguna</h2>
        <div class="space-y-2.5">
            @forelse($reports as $rep)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="space-y-1">
                        <div class="font-bold text-slate-900">{{ $rep->discussion?->title ?? 'Topik Dihapus' }}</div>
                        <div class="text-slate-600">Alasan: {{ $rep->reason }}</div>
                        <div class="text-[11px] text-slate-400">Pelapor: {{ $rep->user?->name }} &bull; Status: <span class="font-bold uppercase">{{ $rep->status }}</span></div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($rep->status === 'pending')
                            <form action="{{ route('moderation.report.resolve', $rep->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer">Selesaikan</button>
                            </form>
                            <form action="{{ route('moderation.report.resolve', $rep->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="dismissed">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-200 text-slate-700 font-bold cursor-pointer">Abaikan</button>
                            </form>
                        @endif
                        @if($rep->discussion)
                            <form action="{{ route('moderation.discussion.takedown', $rep->discussion->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 text-white font-bold cursor-pointer">Takedown</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 text-center py-6">Tidak ada laporan konten.</p>
            @endforelse
        </div>
    </div>

    {{-- Manajemen Pengguna Terbaru & Akun Dibatasi --}}
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4">
        <h2 class="text-sm font-black text-slate-900">Pengguna Terbaru &amp; Status Moderasi</h2>
        <div class="space-y-2">
            @foreach($recentUsers as $u)
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-bold text-slate-900">{{ $u->name }}</span>
                        <span class="text-slate-500">({{ $u->email }}) &bull; {{ $u->role }} &bull; {{ $u->discussions_count }} topik</span>
                        @if($u->is_blocked)
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold">DIBLOKIR</span>
                        @endif
                        @if($u->is_forum_restricted)
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-bold">DIBATASI</span>
                        @endif
                    </div>
                    @if(!$u->isAdmin())
                        <div class="flex items-center gap-2">
                            <form action="{{ route('moderation.user.restrict', $u->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-800 font-bold cursor-pointer">
                                    {{ $u->is_forum_restricted ? 'Buka Pembatasan' : 'Batasi Posting' }}
                                </button>
                            </form>
                            <form action="{{ route('moderation.user.block', $u->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-2.5 py-1 rounded-xl {{ $u->is_blocked ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }} font-bold cursor-pointer">
                                    {{ $u->is_blocked ? 'Buka Blokir' : 'Blokir Akun' }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
