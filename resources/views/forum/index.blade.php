@extends('layouts.app')

@section('title', 'Green Forum | Institut Hijau Indonesia')

@section('content')
<div class="space-y-4">
    <!-- Inline Composer Pill -->
    @auth
        @if(!auth()->user()->isForumRestricted())
            <div @click="createModalOpen = true"
                 class="bg-white rounded-[1.75rem] border border-slate-200/90 shadow-[0_2px_10px_rgba(0,0,0,0.02)] px-4 py-3 flex items-center justify-between gap-3 cursor-pointer hover:border-emerald-300 transition">
                <div class="flex items-center gap-3 min-w-0">
                    @if(auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="{{ auth()->user()->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                    @else
                        <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 text-xs font-black flex items-center justify-center shrink-0">{{ auth()->user()->initials() }}</div>
                    @endif
                    <span class="text-xs sm:text-sm text-slate-400 font-medium truncate">Ada yang ingin dibahas hari ini? Mulai topik...</span>
                </div>
                <button type="button" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shrink-0 transition cursor-pointer">+ Posting</button>
            </div>
        @endif
    @endauth

    <!-- Feed Tabs: For You / Following / Trending / Topik Saya / Tersimpan -->
    <div class="flex items-center justify-between gap-2 px-1 overflow-x-auto">
        <div class="flex items-center gap-1.5">
            <a href="{{ route('forum.index', ['filter' => 'for_you', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition {{ in_array($filter, ['for_you', 'latest']) ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">For You</a>
            @auth
                <a href="{{ route('forum.index', ['filter' => 'following', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition {{ $filter === 'following' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Following</a>
            @endauth
            <a href="{{ route('forum.index', ['filter' => 'trending', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition {{ $filter === 'trending' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Trending</a>
            @auth
                <a href="{{ route('forum.index', ['filter' => 'mine', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition {{ $filter === 'mine' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Topik Saya</a>
                <a href="{{ route('forum.index', ['filter' => 'bookmarked', 'q' => $search]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition {{ $filter === 'bookmarked' ? 'bg-slate-900 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">Tersimpan</a>
            @endauth
        </div>
    </div>

    <div class="space-y-4">
        @forelse($discussions as $disc)
            @include('forum.partials.post-card', ['disc' => $disc])
        @empty
            <div class="bg-white rounded-[1.75rem] border border-dashed border-slate-200 p-10 text-center text-xs text-slate-400">
                Belum ada topik diskusi pada feed ini.
            </div>
        @endforelse

        @if($discussions->hasPages())
            <div class="bg-white rounded-2xl border border-slate-200/80 px-4 py-3">{{ $discussions->links() }}</div>
        @endif
    </div>
</div>
@endsection

@section('right_sidebar')
    <!-- Trending Hashtags -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-3 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Trending Hashtags</h3>
            <a href="{{ route('explore') }}" class="text-[11px] font-bold text-emerald-700 hover:underline">Explore</a>
        </div>
        <div class="space-y-2">
            @forelse($trendingHashtags as $tag)
                <a href="{{ route('hashtag.show', $tag->slug) }}" class="flex items-center justify-between p-2 rounded-xl hover:bg-slate-50 transition">
                    <span class="text-xs font-extrabold text-emerald-700">#{{ $tag->name }}</span>
                    <span class="text-[10px] font-bold text-slate-400">{{ $tag->posts_count }} posts</span>
                </a>
            @empty
                <p class="text-[11px] text-slate-400">Gunakan #topik pada diskusi agar muncul di tren.</p>
            @endforelse
        </div>
    </div>

    <!-- Komunitas Pilihan -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-3 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
        <div class="flex items-center justify-between">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Komunitas IHI</h3>
            <a href="{{ route('communities.index') }}" class="text-[11px] font-bold text-emerald-700 hover:underline">Semua</a>
        </div>
        <div class="space-y-2">
            @foreach($suggestedCommunities as $comm)
                <a href="{{ route('communities.show', $comm->slug) }}" class="flex items-center justify-between p-2 rounded-xl hover:bg-slate-50 transition">
                    <div class="min-w-0">
                        <div class="text-xs font-extrabold text-slate-800 truncate">{{ $comm->name }}</div>
                        <div class="text-[10px] text-slate-400">{{ $comm->members_count }} anggota</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold shrink-0">Buka</span>
                </a>
            @endforeach
        </div>
    </div>

    <!-- Suggested Users -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-4 space-y-3 shadow-[0_2px_10px_rgba(0,0,0,0.02)]">
        <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Disarankan Untuk Diikuti</h3>
        <div class="space-y-2.5">
            @foreach($suggestedUsers as $su)
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('profile.show', $su->username ?? $su->id) }}" class="flex items-center gap-2 min-w-0">
                        @if($su->avatar_url)
                            <img src="{{ $su->avatar_url }}" alt="{{ $su->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black flex items-center justify-center shrink-0">{{ $su->initials() }}</div>
                        @endif
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-slate-900 truncate flex items-center gap-1">
                                <span class="truncate">{{ $su->name }}</span>
                                @if($su->is_verified)
                                    <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </div>
                            <div class="text-[10px] text-slate-400 truncate">{{ '@' . $su->username }}</div>
                        </div>
                    </a>
                    @auth
                        <form action="{{ route('users.follow', $su->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-full text-[10px] font-extrabold cursor-pointer transition {{ auth()->user()->isFollowing($su->id) ? 'bg-slate-100 text-slate-700' : 'bg-slate-900 text-white hover:bg-black' }}">
                                {{ auth()->user()->isFollowing($su->id) ? 'Following' : 'Follow' }}
                            </button>
                        </form>
                    @endauth
                </div>
            @endforeach
        </div>
    </div>
@endsection
