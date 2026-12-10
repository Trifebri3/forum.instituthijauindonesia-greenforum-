@extends('layouts.app')

@section('title', $profileUser->name . ' — Green Forum')

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
        <div class="flex items-start justify-between gap-4">
            <div class="flex items-center gap-3.5">
                @if($profileUser->avatar_url)
                    <img src="{{ $profileUser->avatar_url }}" alt="{{ $profileUser->name }}" class="w-16 h-16 rounded-full object-cover border-2 border-emerald-200">
                @else
                    <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-800 text-lg font-black flex items-center justify-center">{{ $profileUser->initials() }}</div>
                @endif
                <div>
                    <div class="text-lg font-black text-slate-900 flex items-center gap-1.5">
                        <span>{{ $profileUser->name }}</span>
                        @if($profileUser->is_verified)
                            <svg class="w-4 h-4 text-sky-500" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @endif
                    </div>
                    <div class="text-xs text-slate-400">{{ '@' . $profileUser->username }} &bull; {{ $profileUser->role }}</div>
                </div>
            </div>

            @auth
                @if(auth()->id() !== $profileUser->id)
                    <div class="flex items-center gap-2">
                        <form action="{{ route('users.follow', $profileUser->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-full text-xs font-extrabold cursor-pointer {{ $isFollowing ? 'bg-slate-100 text-slate-700' : 'bg-slate-900 text-white' }}">
                                {{ $isFollowing ? 'Following' : 'Follow' }}
                            </button>
                        </form>
                        <a href="{{ route('messages.thread', $profileUser->id) }}" class="px-4 py-2 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-extrabold">Kirim Pesan</a>
                    </div>
                @endif
            @endauth
        </div>

        @if($profileUser->bio)
            <p class="text-xs text-slate-700">{{ $profileUser->bio }}</p>
        @endif

        <div class="flex items-center gap-5 text-xs font-bold text-slate-600">
            <span><strong class="text-slate-900">{{ $followersCount }}</strong> Followers</span>
            <span><strong class="text-slate-900">{{ $followingCount }}</strong> Following</span>
            <span><strong class="text-slate-900">{{ $posts->total() }}</strong> Topik</span>
        </div>

        @auth
            @if(auth()->id() === $profileUser->id)
                <form action="{{ route('profile.update') }}" method="POST" class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row gap-2">
                    @csrf
                    <input type="text" name="bio" value="{{ $profileUser->bio }}" placeholder="Bio singkat..." class="flex-1 p-2 rounded-xl border border-slate-200 text-xs">
                    <input type="text" name="location" value="{{ $profileUser->location }}" placeholder="Kota / Domisili..." class="sm:w-40 p-2 rounded-xl border border-slate-200 text-xs">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">Simpan</button>
                </form>
            @endif
        @endauth
    </div>

    @foreach($posts as $disc)
        @include('forum.partials.post-card', ['disc' => $disc])
    @endforeach

    {{ $posts->links() }}
</div>
@endsection
