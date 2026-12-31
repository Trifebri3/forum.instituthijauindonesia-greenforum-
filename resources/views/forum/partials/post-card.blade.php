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
             editOpen: false,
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
        <!-- Avatar + Garis Thread Vertikal -->
        <div class="flex flex-col items-center shrink-0">
            <a href="{{ route('profile.show', $disc->user->username ?? $disc->user->id) }}">
                @if($disc->user->avatar_url)
                    <img src="{{ $disc->user->avatar_url }}" alt="{{ $disc->user->name }}" class="w-10 h-10 rounded-full object-cover border border-slate-200">
                @else
                    <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center border border-emerald-200">{{ $disc->user->initials() }}</div>
                @endif
            </a>
            <div class="w-[2px] flex-1 bg-slate-200/80 rounded-full mt-2 {{ $rootComments->count() > 0 ? 'min-h-[24px]' : 'hidden' }}"></div>
        </div>

        <div class="flex-1 min-w-0 space-y-2.5">
            <!-- Header Author & Badges -->
            <div class="flex items-start justify-between gap-2">
                <div class="flex items-center gap-1.5 flex-wrap">
                    <a href="{{ route('profile.show', $disc->user->username ?? $disc->user->id) }}" class="text-sm font-extrabold text-slate-900 hover:text-emerald-700">{{ $disc->user->name }}</a>
                    @if($disc->user->is_verified)
                        <svg class="w-4 h-4 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @endif
                    @if($disc->user->is_alumni)
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 border border-amber-200 text-[9px] font-black uppercase">Alumni</span>
                    @endif
                    <span class="text-xs text-slate-400">&bull; {{ $disc->created_at?->diffForHumans(null, true) }}</span>
                    @if($disc->community)
                        <a href="{{ route('communities.show', $disc->community->slug) }}" class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">{{ $disc->community->name }}</a>
                    @endif
                    @if($disc->is_pinned)
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">Disematkan</span>
                    @endif
                </div>

                <div class="relative">
                    <button type="button" @click="menuOpen = !menuOpen" class="p-1 text-slate-400 hover:text-slate-700 rounded-full cursor-pointer">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M6 12a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm7.5 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm7.5 0a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/></svg>
                    </button>
                    <div x-show="menuOpen" @click.away="menuOpen = false" style="display:none;" class="absolute right-0 mt-1 w-44 bg-white rounded-2xl shadow-lg border border-slate-200 py-1.5 z-30 text-xs">
                        <a href="{{ route('forum.public.show', $disc->slug) }}" class="block px-3.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-50">Buka Detail Topik</a>
                        @auth
                            @if(auth()->user()->isCommunityAdmin())
                                <form action="{{ route('forum.discussion.pin', $disc->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-1.5 font-semibold text-emerald-700 hover:bg-emerald-50 cursor-pointer">{{ $disc->is_pinned ? 'Lepas Sematkan' : 'Sematkan Topik' }}</button>
                                </form>
                            @endif
                            <button type="button" @click="reportOpen = !reportOpen; menuOpen = false" class="w-full text-left px-3.5 py-1.5 font-semibold text-amber-700 hover:bg-amber-50 cursor-pointer">Laporkan</button>
                            @if($disc->user_id === auth()->id() || auth()->user()->isCommunityAdmin())
                                <button type="button" @click="editOpen = !editOpen; menuOpen = false" class="w-full text-left px-3.5 py-1.5 font-semibold text-sky-700 hover:bg-sky-50 cursor-pointer">Edit Topik</button>
                                <form action="{{ route('forum.discussion.destroy', $disc->id) }}" method="POST" onsubmit="return confirm('Hapus topik ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="w-full text-left px-3.5 py-1.5 font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">Hapus Topik</button>
                                </form>
                            @endif
                            @if(auth()->user()->isCommunityAdmin() && $disc->user_id !== auth()->id())
                                <form action="{{ route('moderation.user.restrict', $disc->user_id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-1.5 font-semibold text-amber-700 hover:bg-amber-50 cursor-pointer">
                                        {{ $disc->user->is_forum_restricted ? 'Cabut Batasan Akun' : 'Batasi Akun' }}
                                    </button>
                                </form>
                                <form action="{{ route('moderation.user.block', $disc->user_id) }}" method="POST" onsubmit="return confirm('Blokir akun {{ $disc->user->name }} dari Green Forum?')">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-1.5 font-bold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                        {{ $disc->user->is_blocked ? 'Buka Blokir Akun' : 'Blokir Akun' }}
                                    </button>
                                </form>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>

            @if($disc->originalDiscussion)
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-600">
                    <span class="text-[10px] font-black uppercase text-slate-400 block mb-0.5">Repost dari {{ $disc->originalDiscussion->user->name }}</span>
                    <a href="{{ route('forum.public.show', $disc->originalDiscussion->slug) }}" class="font-bold text-slate-800 hover:underline">{{ $disc->originalDiscussion->title }}</a>
                </div>
            @endif

            <div class="space-y-1">
                <a href="{{ route('forum.public.show', $disc->slug) }}" class="block text-sm font-black text-slate-900 hover:text-emerald-700 transition">{{ $disc->title }}</a>
                <p class="text-[13px] text-slate-700 leading-relaxed whitespace-pre-line">{{ $disc->content }}</p>
            </div>

            @auth
                @if($disc->user_id === auth()->id() || auth()->user()->isCommunityAdmin())
                    <form x-show="editOpen" style="display:none;" action="{{ route('forum.discussion.update', $disc->id) }}" method="POST" class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-200 space-y-2 text-xs">
                        @csrf
                        @method('PATCH')
                        <input type="text" name="title" value="{{ $disc->title }}" required class="w-full px-3 py-2 rounded-xl border border-sky-200 bg-white font-bold">
                        <textarea name="content" rows="3" required class="w-full px-3 py-2 rounded-xl border border-sky-200 bg-white">{{ $disc->content }}</textarea>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="editOpen = false" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 font-semibold">Batal</button>
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-sky-700 text-white font-bold">Simpan Perubahan</button>
                        </div>
                    </form>
                @endif
            @endauth

            <!-- Hashtags -->
            @if($disc->hashtags->count() > 0)
                <div class="flex flex-wrap gap-1.5">
                    @foreach($disc->hashtags as $tag)
                        <a href="{{ route('hashtag.show', $tag->slug) }}" class="text-[11px] font-bold text-emerald-700 hover:underline">#{{ $tag->name }}</a>
                    @endforeach
                </div>
            @endif

            <!-- Media (Single / Multi-Image) -->
            @if($disc->media->count() > 0)
                <div class="grid {{ $disc->media->count() > 1 ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 pt-1">
                    @foreach($disc->media as $m)
                        <img src="{{ asset('storage/' . $m->file_path) }}" alt="{{ $disc->title }}" class="max-h-72 w-full object-cover rounded-2xl border border-slate-200">
                    @endforeach
                </div>
            @elseif($disc->image_path)
                <div class="pt-1">
                    <img src="{{ asset('storage/' . $disc->image_path) }}" alt="{{ $disc->title }}" class="max-h-80 w-full object-cover rounded-2xl border border-slate-200">
                </div>
            @endif

            <!-- Interactive Poll -->
            @if($disc->poll)
                @php
                    $pollTotal = max(1, $disc->poll->options->sum('votes_count'));
                    $votedOptionId = $disc->poll->userVotedOptionId();
                @endphp
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
                    <div class="text-xs font-extrabold text-slate-900">{{ $disc->poll->question }}</div>
                    @foreach($disc->poll->options as $opt)
                        @php $pct = $disc->poll->options->sum('votes_count') > 0 ? round(($opt->votes_count / $pollTotal) * 100) : 0; @endphp
                        @if(auth()->check() && !$votedOptionId)
                            <form action="{{ route('forum.poll.vote', $disc->poll->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="poll_option_id" value="{{ $opt->id }}">
                                <button type="submit" class="w-full text-left px-3 py-2 rounded-xl bg-white hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 text-xs font-bold text-slate-700 cursor-pointer transition">
                                    {{ $opt->label }}
                                </button>
                            </form>
                        @else
                            <div class="relative overflow-hidden rounded-xl border {{ $votedOptionId === $opt->id ? 'border-emerald-400 bg-emerald-50/40' : 'border-slate-200 bg-white' }} px-3 py-2 text-xs flex justify-between items-center">
                                <div class="absolute inset-y-0 left-0 bg-emerald-100/70" style="width: {{ $pct }}%"></div>
                                <span class="relative font-bold text-slate-800">{{ $opt->label }}</span>
                                <span class="relative font-extrabold text-emerald-700">{{ $pct }}%</span>
                            </div>
                        @endif
                    @endforeach
                    <div class="text-[10px] text-slate-400 font-semibold">{{ $disc->poll->options->sum('votes_count') }} suara</div>
                </div>
            @endif

            <!-- 5 Action Icons + Insights -->
            <div class="flex items-center justify-between pt-1 text-slate-500">
                <div class="flex items-center gap-4">
                    @auth
                        <button type="button" @click="toggleLike()" class="inline-flex items-center gap-1.5 text-xs font-semibold transition cursor-pointer" :class="liked ? 'text-rose-500' : 'hover:text-rose-500'">
                            <svg class="w-5 h-5" :fill="liked ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                            <span x-text="likesCount"></span>
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-rose-500">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/></svg>
                            <span>{{ $reactionsCount }}</span>
                        </a>
                    @endauth

                    <a href="{{ route('forum.public.show', $disc->slug) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-slate-800">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641a4.483 4.483 0 01-.923 1.785A5.969 5.969 0 006 21c1.282 0 2.47-.402 3.445-1.087.81.22 1.668.337 2.555.337z"/></svg>
                        <span>{{ $commentsCount }}</span>
                    </a>

                    @auth
                        <form action="{{ route('forum.discussion.repost', $disc->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-emerald-600 cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 00-3.7-3.7 48.678 48.678 0 00-7.324 0 4.006 4.006 0 00-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3l-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 003.7 3.7 48.656 48.656 0 007.324 0 4.006 4.006 0 003.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3l-3 3"/></svg>
                                <span>{{ $repostsCount }}</span>
                            </button>
                        </form>

                        <button type="button" @click="toggleFav()" class="inline-flex items-center gap-1.5 text-xs font-semibold transition cursor-pointer" :class="favorited ? 'text-amber-600' : 'hover:text-amber-600'">
                            <svg class="w-5 h-5" :fill="favorited ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0z"/></svg>
                            <span x-text="favCount"></span>
                        </button>
                    @endauth

                    <button type="button" @click="shareTopic()" class="inline-flex items-center gap-1.5 text-xs font-semibold hover:text-sky-600 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                        <span x-text="sharesCount"></span>
                    </button>
                </div>
                <span class="text-[10px] font-semibold text-slate-400">{{ $disc->views_count }} tayangan</span>
            </div>

            @auth
                <div x-show="reportOpen" style="display:none;" class="p-3 rounded-2xl bg-rose-50 border border-rose-200">
                    <form action="{{ route('forum.discussion.report', $disc->id) }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="reason" required placeholder="Alasan pelaporan konten..." class="flex-1 p-2 rounded-xl border border-rose-200 text-xs bg-white">
                        <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold cursor-pointer">Kirim</button>
                    </form>
                </div>
            @endauth

            @if($rootComments->count() > 0)
                <div class="space-y-2 pt-1">
                    @foreach($rootComments->take(2) as $comment)
                        <div class="flex items-start gap-2.5 p-3 rounded-2xl bg-slate-50/90 border border-slate-100">
                            @if($comment->user->avatar_url)
                                <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->user->name }}" class="w-6 h-6 rounded-full object-cover shrink-0 mt-0.5">
                            @else
                                <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-black flex items-center justify-center shrink-0 mt-0.5">{{ $comment->user->initials() }}</div>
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
                        <a href="{{ route('forum.public.show', $disc->slug) }}" class="block text-[11px] font-bold text-emerald-700 hover:underline pl-2">Lihat semua {{ $commentsCount }} balasan &rarr;</a>
                    @endif
                </div>
            @endif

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
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/></svg>
                            </button>
                        </div>
                    </form>
                @endif
            @endauth
        </div>
    </div>
</article>
