@extends('layouts.app')

@section('title', $discussion->title . ' — Green Forum')

@section('content')
<div class="space-y-5">
    <a href="{{ route('forum.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-emerald-700">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
        <span>Kembali ke Daftar Diskusi</span>
    </a>

    <article class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-xs space-y-5">
        <div class="flex items-center gap-3">
            @if($discussion->user->avatar_url)
                <img src="{{ $discussion->user->avatar_url }}" alt="{{ $discussion->user->name }}" class="w-11 h-11 rounded-full object-cover border border-slate-200">
            @else
                <div class="w-11 h-11 rounded-full bg-emerald-100 text-emerald-800 text-sm font-black flex items-center justify-center">
                    {{ $discussion->user->initials() }}
                </div>
            @endif
            <div>
                <div class="text-sm font-extrabold text-slate-900">{{ $discussion->user->name }}</div>
                <span class="text-xs text-slate-400">{{ $discussion->created_at?->format('d M Y, H:i') }} WIB</span>
            </div>
        </div>

        <h1 class="text-xl font-black text-slate-900">{{ $discussion->title }}</h1>
        <div class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $discussion->content }}</div>

        @if($discussion->image_path)
            <div>
                <img src="{{ asset('storage/' . $discussion->image_path) }}" alt="{{ $discussion->title }}" class="max-h-96 w-full object-cover rounded-2xl border border-slate-200">
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center gap-2 text-xs">
            @auth
                <form action="{{ route('forum.discussion.reaction', $discussion->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl font-bold cursor-pointer {{ $discussion->userReaction() ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                        Dukung ({{ $discussion->reactions->count() }})
                    </button>
                </form>
                <form action="{{ route('forum.discussion.favorite', $discussion->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-xl font-bold cursor-pointer {{ $discussion->isFavoritedBy() ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $discussion->isFavoritedBy() ? 'Tersimpan' : 'Simpan' }}
                    </button>
                </form>
            @endauth
            <button type="button" onclick="fetch('{{ route('forum.discussion.share', $discussion->id) }}', {method:'POST', headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}'}}); navigator.clipboard?.writeText(window.location.href);" class="px-3.5 py-2 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200 cursor-pointer">
                Salin Tautan ({{ $discussion->shares_count }})
            </button>
        </div>
    </article>

    <section class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
        <h2 class="text-sm font-black text-slate-900">Komentar ({{ $discussion->comments->count() }})</h2>

        @auth
            <form action="{{ route('forum.comment.store', $discussion->id) }}" method="POST" class="flex gap-2">
                @csrf
                <input type="text" name="content" required placeholder="Tulis tanggapan Anda..." class="flex-1 p-3 rounded-xl border border-slate-200 text-xs">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-extrabold cursor-pointer">Kirim</button>
            </form>
        @else
            <p class="text-xs text-slate-500">Silakan <a href="{{ route('login') }}" class="text-emerald-700 font-bold underline">masuk melalui SSO</a> untuk ikut berkomentar.</p>
        @endauth

        <div class="space-y-3">
            @foreach($discussion->comments->whereNull('parent_comment_id') as $comment)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-2.5">
                    <div class="flex items-start gap-2.5">
                        <a href="{{ route('profile.show', $comment->user->username ?: $comment->user->id) }}" class="shrink-0">
                            @if($comment->user->avatar_url)
                                <img src="{{ $comment->user->avatar_url }}" alt="{{ $comment->user->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200">
                            @else
                                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black flex items-center justify-center">{{ $comment->user->initials() }}</div>
                            @endif
                        </a>
                        <div class="flex-1 min-w-0">
                            <div class="flex justify-between items-center gap-2 text-xs">
                                <a href="{{ route('profile.show', $comment->user->username ?: $comment->user->id) }}" class="font-bold text-slate-900 hover:text-emerald-700 inline-flex items-center gap-1 truncate">
                                    <span class="truncate">{{ $comment->user->name }}</span>
                                    @if($comment->user->is_verified)
                                        <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </a>
                                <span class="text-slate-400 shrink-0 text-[11px]">{{ $comment->created_at?->diffForHumans() }}</span>
                            </div>
                            <p class="text-xs text-slate-700 mt-1">{{ $comment->content }}</p>
                        </div>
                    </div>

                    @foreach($comment->replies as $reply)
                        <div class="ml-8 pl-3 border-l-2 border-emerald-200 pt-1.5 flex items-start gap-2 text-xs">
                            <a href="{{ route('profile.show', $reply->user->username ?: $reply->user->id) }}" class="shrink-0">
                                @if($reply->user->avatar_url)
                                    <img src="{{ $reply->user->avatar_url }}" alt="{{ $reply->user->name }}" class="w-6 h-6 rounded-full object-cover border border-slate-200">
                                @else
                                    <div class="w-6 h-6 rounded-full bg-emerald-100 text-emerald-800 text-[9px] font-black flex items-center justify-center">{{ $reply->user->initials() }}</div>
                                @endif
                            </a>
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-slate-800 inline-flex items-center gap-1 flex-wrap">
                                    <a href="{{ route('profile.show', $reply->user->username ?: $reply->user->id) }}" class="hover:text-emerald-700">{{ $reply->user->name }}</a>
                                    @if($reply->user->is_verified)
                                        <svg class="w-3 h-3 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                    <span class="font-normal text-slate-400 text-[11px]">&bull; {{ $reply->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="text-slate-600 mt-0.5">{{ $reply->content }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection
