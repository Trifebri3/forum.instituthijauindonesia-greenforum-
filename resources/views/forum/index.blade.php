@extends('layouts.app')

@section('title', 'Green Forum — Ruang Diskusi Institut Hijau Indonesia')

@section('content')
<div class="space-y-6">
    <!-- Filter & Search Bar -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('forum.index', ['filter' => 'latest', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'latest' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Terbaru</a>
            <a href="{{ route('forum.index', ['filter' => 'trending', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'trending' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Trending</a>
            @auth
                <a href="{{ route('forum.index', ['filter' => 'bookmarked', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $filter === 'bookmarked' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">Tersimpan</a>
            @endauth
        </div>

        <form action="{{ route('forum.index') }}" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="filter" value="{{ $filter }}">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari topik diskusi..." class="w-full sm:w-60 px-3.5 py-2 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-emerald-500 outline-none">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-black text-white text-xs font-bold cursor-pointer">Cari</button>
        </form>
    </div>

    <!-- Composer Buat Diskusi Baru -->
    @auth
        @if(!auth()->user()->isForumRestricted())
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs">
                <h2 class="text-sm font-black text-slate-900 mb-3">Mulai Diskusi Baru</h2>
                <form action="{{ route('forum.discussion.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="Judul topik diskusi..." class="w-full p-3 rounded-xl border border-slate-200 text-xs font-bold focus:ring-1 focus:ring-emerald-500 outline-none">
                    <textarea name="content" rows="3" required placeholder="Bagikan gagasan, pertanyaan, atau pengalaman Anda..." class="w-full p-3 rounded-xl border border-slate-200 text-xs focus:ring-1 focus:ring-emerald-500 outline-none">{{ old('content') }}</textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer transition">
                            Publikasikan Topik
                        </button>
                    </div>
                </form>
            </div>
        @endif
    @endauth

    <!-- Daftar Diskusi -->
    <div class="space-y-4">
        @forelse($discussions as $disc)
            <article class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs space-y-4" x-data="{ showComments: false, showReport: false }">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        @if($disc->user->avatar_url)
                            <img src="{{ $disc->user->avatar_url }}" alt="{{ $disc->user->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                        @else
                            <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center">
                                {{ $disc->user->initials() }}
                            </div>
                        @endif
                        <div>
                            <div class="text-xs font-extrabold text-slate-900 flex items-center gap-1">
                                <span>{{ $disc->user->name }}</span>
                                @if($disc->user->is_verified)
                                    <svg class="w-3.5 h-3.5 text-sky-500" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400">{{ $disc->created_at?->diffForHumans() }}</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('forum.public.show', $disc->slug) }}" class="text-[11px] font-bold text-emerald-700 hover:underline">Buka Topik</a>
                        @auth
                            @if($disc->user_id === auth()->id() || auth()->user()->isAdmin())
                                <form action="{{ route('forum.discussion.destroy', $disc->id) }}" method="POST" onsubmit="return confirm('Hapus topik ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-bold text-rose-500 hover:text-rose-700 cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>

                @if($disc->originalDiscussion)
                    <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                        <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Repost dari {{ $disc->originalDiscussion->user->name }}</span>
                        <div class="font-bold text-slate-800">{{ $disc->originalDiscussion->title }}</div>
                    </div>
                @endif

                <div class="space-y-1.5">
                    <a href="{{ route('forum.public.show', $disc->slug) }}" class="block text-base font-black text-slate-900 hover:text-emerald-700 transition">
                        {{ $disc->title }}
                    </a>
                    <p class="text-xs text-slate-600 leading-relaxed whitespace-pre-line">{{ $disc->content }}</p>
                </div>

                <!-- Action Bar -->
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        @auth
                            <form action="{{ route('forum.discussion.reaction', $disc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl font-bold transition cursor-pointer {{ $disc->userReaction() ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    Dukung ({{ $disc->reactions_count ?? $disc->reactions->count() }})
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-xl font-bold bg-slate-100 text-slate-600">
                                Dukung ({{ $disc->reactions_count ?? $disc->reactions->count() }})
                            </a>
                        @endauth

                        <button type="button" @click="showComments = !showComments" class="px-3 py-1.5 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">
                            Komentar ({{ $disc->comments_count ?? $disc->comments->count() }})
                        </button>

                        @auth
                            <form action="{{ route('forum.discussion.repost', $disc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">
                                    Repost ({{ $disc->reposts_count ?? $disc->reposts->count() }})
                                </button>
                            </form>

                            <form action="{{ route('forum.discussion.favorite', $disc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1.5 rounded-xl font-bold cursor-pointer {{ $disc->isFavoritedBy() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $disc->isFavoritedBy() ? 'Tersimpan' : 'Simpan' }}
                                </button>
                            </form>
                        @endauth
                    </div>

                    @auth
                        <button type="button" @click="showReport = !showReport" class="text-[11px] font-bold text-slate-400 hover:text-rose-600 cursor-pointer">
                            Laporkan
                        </button>
                    @endauth
                </div>

                <!-- Form Laporan -->
                @auth
                    <div x-show="showReport" style="display:none;" class="p-3 rounded-2xl bg-rose-50 border border-rose-200">
                        <form action="{{ route('forum.discussion.report', $disc->id) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="text" name="reason" required placeholder="Alasan pelaporan konten..." class="flex-1 p-2 rounded-xl border border-rose-200 text-xs bg-white">
                            <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold cursor-pointer">Kirim</button>
                        </form>
                    </div>
                @endauth

                <!-- Komentar -->
                <div x-show="showComments" style="display:none;" class="pt-3 border-t border-slate-100 space-y-3">
                    @auth
                        <form action="{{ route('forum.comment.store', $disc->id) }}" method="POST" class="flex gap-2">
                            @csrf
                            <input type="text" name="content" required placeholder="Tulis komentar..." class="flex-1 p-2.5 rounded-xl border border-slate-200 text-xs">
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">Kirim</button>
                        </form>
                    @endauth

                    <div class="space-y-2">
                        @foreach($disc->comments->whereNull('parent_comment_id') as $comment)
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100 text-xs space-y-1">
                                <div class="flex justify-between">
                                    <span class="font-bold text-slate-800">{{ $comment->user->name }}</span>
                                    <span class="text-[10px] text-slate-400">{{ $comment->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="text-slate-600">{{ $comment->content }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </article>
        @empty
            <div class="bg-white rounded-3xl border border-dashed border-slate-200 p-10 text-center text-xs text-slate-400">
                Belum ada topik diskusi di Green Forum.
            </div>
        @endforelse

        <div>
            {{ $discussions->links() }}
        </div>
    </div>
</div>
@endsection
