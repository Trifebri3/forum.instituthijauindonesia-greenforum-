@extends('layouts.app')

@section('title', 'Green Forum | Institut Hijau Indonesia')

@section('content')
<div class="space-y-4">

    <!-- Inline Composer Pill (Persis Threads Style) -->
    @auth
        @if(!auth()->user()->isForumRestricted())
            <div @click="createModalOpen = true"
                 class="bg-white rounded-[1.75rem] border border-slate-200/90 shadow-[0_2px_10px_rgba(0,0,0,0.02)] px-4 py-3 flex items-center justify-between gap-3 cursor-pointer hover:border-emerald-300 transition">
                <div class="flex items-center gap-3 min-w-0">
                    @if(auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center shrink-0">
                            {{ auth()->user()->initials() }}
                        </div>
                    @endif
                    <span class="text-xs sm:text-sm text-slate-400 font-medium truncate">Ada yang ingin dibahas hari ini? Mulai topik...</span>
                </div>
                <button type="button" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 transition cursor-pointer">
                    + Posting
                </button>
            </div>
        @endif
    @endauth

    <!-- Filter Chips -->
    <div class="flex items-center justify-between gap-2 px-1">
        <div class="flex items-center gap-1.5 flex-wrap">
            <a href="{{ route('forum.index', ['filter' => 'latest', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $filter === 'latest' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Terbaru</a>
            <a href="{{ route('forum.index', ['filter' => 'trending', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $filter === 'trending' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Trending</a>
            @auth
                <a href="{{ route('forum.index', ['filter' => 'mine', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $filter === 'mine' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Topik Saya</a>
                <a href="{{ route('forum.index', ['filter' => 'bookmarked', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold transition {{ $filter === 'bookmarked' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Tersimpan</a>
            @endauth
        </div>

        @if($search !== '')
            <a href="{{ route('forum.index') }}" class="text-xs font-bold text-rose-600 hover:underline">Reset Cari: "{{ $search }}"</a>
        @endif
    </div>

    <!-- Threads-Style Feed -->
    <div class="space-y-4">
        @forelse($discussions as $disc)
            @php
                $reactionsCount = $disc->reactions_count ?? $disc->reactions->count();
                $commentsCount = $disc->comments_count ?? $disc->comments->count();
                $repostsCount = $disc->reposts_count ?? $disc->reposts->count();
                $favoritesCount = $disc->favorites->count();
                $isLiked = auth()->check() && (bool) $disc->userReaction();
                $isFavorited = auth()->check() && $disc->isFavoritedBy();
                $rootComments = $disc->comments->whereNull('parent_comment_id');
            @endphp

            <article class="bg-white rounded-[1.75rem] border border-slate-200/90 shadow-[0_2px_10px_rgba(0,0,0,0.02)] p-5"
                     x-data="{
                         menuOpen: false,
                         reportOpen: false,
                         liked: {{ $isLiked ? 'true' : 'false' }},
                         likesCount: {{ $reactionsCount }},
                         favorited: {{ $isFavorited ? 'true' : 'false' }},
                         favCount: {{ $favoritesCount }},
                         sharesCount: {{ (int) $disc->shares_count }},
                         replyParentId: '',
                         replyTargetName: '',
                         toggleLike() {
                             fetch('{{ route('forum.discussion.reaction', $disc->id) }}', {
                                 method: 'POST',
                                 headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                             }).then(r => r.json()).then(d => {
                                 if (d && d.status === 'success') {
                                     this.liked = d.active;
                                     this.likesCount = d.reactions_count;
                                 }
                             });
                         },
                         toggleFav() {
                             fetch('{{ route('forum.discussion.favorite', $disc->id) }}', {
                                 method: 'POST',
                                 headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                             }).then(r => r.json()).then(d => {
                                 if (d && d.status === 'success') {
                                     this.favorited = d.favorited;
                                     this.favCount += d.favorited ? 1 : -1;
                                     showForumToast(d.favorited ? 'Disimpan ke bookmark!' : 'Dihapus dari bookmark.');
                                 }
                             });
                         },
                         shareTopic() {
                             const url = '{{ route('forum.public.show', $disc->slug) }}';
                             navigator.clipboard?.writeText(url);
                             fetch('{{ route('forum.discussion.share', $disc->id) }}', {
                                 method: 'POST',
                                 headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                             }).then(r => r.json()).then(d => {
                                 if (d && typeof d.shares_count !== 'undefined') this.sharesCount = d.shares_count;
                             });
                             showForumToast('Tautan disalin ke papan klip!');
                         }
                     }">

                <div class="flex gap-3">
                    <!-- Kolom Kiri: Avatar + Garis Thread Vertikal -->
                    <div class="flex flex-col items-center shrink-0">
                        @if($disc->user->avatar_url)
                            <img src="{{ $disc->user->avatar_url }}" alt="{{ $disc->user->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                        @else
                            <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center border border-emerald-200">
                                {{ $disc->user->initials() }}
                            </div>
                        @endif
                        <div class="w-[2px] flex-1 bg-slate-200/80 rounded-full mt-2 {{ $rootComments->count() > 0 ? 'min-h-[24px]' : 'hidden' }}"></div>
                    </div>

                    <!-- Kolom Kanan: Header, Konten, Aksi, Replies -->
                    <div class="flex-1 min-w-0 space-y-2.5">
                        <!-- Header Author -->
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-sm font-extrabold text-slate-900">{{ $disc->user->name }}</span>
                                @if($disc->user->is_verified)
                                    <svg class="w-4 h-4 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @endif
                                <span class="text-xs text-slate-400">&bull; {{ $disc->created_at?->diffForHumans(null, true) }}</span>
                            </div>

                            <!-- Menu Titik Tiga (...) -->
                            <div class="relative">
                                <button type="button" @click="menuOpen = !menuOpen" class="p-1 text-slate-400 hover:text-slate-700 rounded-full cursor-pointer">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M6 12a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm7.5 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm7.5 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
                                    </svg>
                                </button>
                                <div x-show="menuOpen" @click.away="menuOpen = false" style="display:none;"
                                     class="absolute right-0 mt-1 w-40 bg-white rounded-2xl shadow-lg border border-slate-200 py-1.5 z-30 text-xs">
                                    <a href="{{ route('forum.public.show', $disc->slug) }}" class="block px-3.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">Buka Detail</a>
                                    @auth
                                        <button type="button" @click="reportOpen = !reportOpen; menuOpen = false" class="w-full text-left px-3.5 py-1.5 font-semibold text-amber-700 hover:bg-amber-50 cursor-pointer">Laporkan</button>
                                        @if($disc->user_id === auth()->id() || auth()->user()->isAdmin())
                                            <form action="{{ route('forum.discussion.destroy', $disc->id) }}" method="POST" onsubmit="return confirm('Hapus topik ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="w-full text-left px-3.5 py-1.5 font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus Topik</button>
                                            </form>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        </div>

                        <!-- Repost Quote -->
                        @if($disc->originalDiscussion)
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                                <span class="text-[10px] font-black uppercase text-slate-400 block mb-0.5">Repost dari {{ $disc->originalDiscussion->user->name }}</span>
                                <a href="{{ route('forum.public.show', $disc->originalDiscussion->slug) }}" class="font-bold text-slate-800 hover:underline">{{ $disc->originalDiscussion->title }}</a>
                            </div>
                        @endif

                        <!-- Judul & Isi -->
                        <div class="space-y-1">
                            <a href="{{ route('forum.public.show', $disc->slug) }}" class="block text-sm font-black text-slate-900 hover:text-emerald-700 transition">
                                {{ $disc->title }}
                            </a>
                            <p class="text-[13px] text-slate-700 leading-relaxed whitespace-pre-line">{{ $disc->content }}</p>
                        </div>

                        @if($disc->image_path)
                            <div class="pt-1">
                                <img src="{{ asset('storage/' . $disc->image_path) }}" alt="{{ $disc->title }}" class="max-h-80 w-full object-cover rounded-2xl border border-slate-200">
                            </div>
                        @endif

                        <!-- Baris 5 Ikon Aksi (Threads Style) -->
                        <div class="flex items-center gap-5 pt-1 text-slate-500">
                            @auth
                                <button type="button" @click="toggleLike()" class="inline-flex items-center gap-1.5 text-xs font-semibold transition cursor-pointer" :class="liked ? 'text-rose-500' : 'hover:text-rose-500'">
                                    <svg class="w-5 h-5" :fill="liked ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
                                    </svg>
                                    <span x-text="likesCount"></span>
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-rose-500">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                                    <span>{{ $reactionsCount }}</span>
                                </a>
                            @endauth

                            <a href="{{ route('forum.public.show', $disc->slug) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-slate-800">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641a4.483 4.483 0 01-.923 1.785A5.969 5.969 0 006 21c1.282 0 2.47-.402 3.445-1.087.81.22 1.668.337 2.555.337z"/>
                                </svg>
                                <span>{{ $commentsCount }}</span>
                            </a>

                            @auth
                                <form action="{{ route('forum.discussion.repost', $disc->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-emerald-600 cursor-pointer">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3"/>
                                        </svg>
                                        <span>{{ $repostsCount }}</span>
                                    </button>
                                </form>

                                <button type="button" @click="toggleFav()" class="inline-flex items-center gap-1.5 text-xs font-semibold transition cursor-pointer" :class="favorited ? 'text-amber-600' : 'hover:text-amber-600'">
                                    <svg class="w-5 h-5" :fill="favorited ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z"/>
                                    </svg>
                                    <span x-text="favCount"></span>
                                </button>
                            @endauth

                            <button type="button" @click="shareTopic()" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-sky-600 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/>
                                </svg>
                                <span x-text="sharesCount"></span>
                            </button>
                        </div>

                        <!-- Pill Reaksi -->
                        <div x-show="likesCount > 0" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-extrabold text-emerald-700">
                            <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 24 24"><path d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                            <span x-text="likesCount"></span>
                        </div>

                        <!-- Form Laporan -->
                        @auth
                            <div x-show="reportOpen" style="display:none;" class="p-3 rounded-2xl bg-rose-50 border border-rose-200">
                                <form action="{{ route('forum.discussion.report', $disc->id) }}" method="POST" class="flex gap-2">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="Alasan pelaporan konten..." class="flex-1 p-2 rounded-xl border border-rose-200 text-xs bg-white">
                                    <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold cursor-pointer">Kirim</button>
                                </form>
                            </div>
                        @endauth

                        <!-- Komentar Preview (Threads Nested Style) -->
                        @if($rootComments->count() > 0)
                            <div class="space-y-2 pt-1">
                                @foreach($rootComments->take(2) as $comment)
                                    <div class="flex items-start gap-2.5 p-3 rounded-2xl bg-slate-50/90 border border-slate-100">
                                        @if($comment->user->avatar_url)
                                            <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->user->name }}" class="w-6 h-6 rounded-full object-cover shrink-0 mt-0.5">
                                        @else
                                            <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-black flex items-center justify-center shrink-0 mt-0.5">
                                                {{ $comment->user->initials() }}
                                            </div>
                                        @endif
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-2 text-xs">
                                                <span class="font-bold text-slate-900 truncate">{{ $comment->user->name }}</span>
                                                <div class="flex items-center gap-2 text-[10px] text-slate-400 shrink-0">
                                                    <span>{{ $comment->created_at?->diffForHumans(null, true) }}</span>
                                                    @auth
                                                        <button type="button" @click="replyParentId = '{{ $comment->id }}'; replyTargetName = '{{ addslashes($comment->user->name) }}'" class="font-bold text-slate-500 hover:text-emerald-700 cursor-pointer">Balas</button>
                                                    @endauth
                                                </div>
                                            </div>
                                            <p class="text-xs text-slate-600 mt-0.5">{{ $comment->content }}</p>
                                        </div>
                                    </div>
                                @endforeach
                                @if($rootComments->count() > 2)
                                    <a href="{{ route('forum.public.show', $disc->slug) }}" class="block text-[11px] font-bold text-emerald-700 hover:underline pl-2">
                                        Lihat semua {{ $commentsCount }} balasan &rarr;
                                    </a>
                                @endif
                            </div>
                        @endif

                        <!-- Inline Quick Reply Pill (Persis Threads) -->
                        @auth
                            @if(!auth()->user()->isForumRestricted())
                                <form action="{{ route('forum.comment.store', $disc->id) }}" method="POST" class="pt-1">
                                    @csrf
                                    <input type="hidden" name="parent_comment_id" :value="replyParentId">
                                    <div x-show="replyTargetName !== ''" style="display:none;" class="mb-1.5 flex items-center gap-2 text-[10px] font-bold text-emerald-700">
                                        <span x-text="'Membalas ' + replyTargetName"></span>
                                        <button type="button" @click="replyParentId=''; replyTargetName=''" class="text-rose-500 cursor-pointer">Batal</button>
                                    </div>
                                    <div class="flex items-center gap-2 p-1.5 pl-4 rounded-full border border-slate-200 bg-white focus-within:border-emerald-400 transition">
                                        <input type="text" name="content" required placeholder="Balas ke {{ $disc->user->name }}..." class="flex-1 text-xs bg-transparent outline-none text-slate-700 placeholder:text-slate-400">
                                        <button type="submit" class="w-8 h-8 rounded-full bg-slate-900 hover:bg-black text-white flex items-center justify-center shrink-0 cursor-pointer transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                            </svg>
                                        </button>
                                    </div>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>
            </article>
        @empty
            <div class="bg-white rounded-[1.75rem] border border-dashed border-slate-200 p-10 text-center text-xs text-slate-400">
                Belum ada topik diskusi di Green Forum.
            </div>
        @endforelse

        @if($discussions->hasPages())
            <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3">
                {{ $discussions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
