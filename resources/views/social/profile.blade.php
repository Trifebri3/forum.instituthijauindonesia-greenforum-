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
                    <div class="text-lg font-black text-slate-900 flex items-center gap-1.5 flex-wrap">
                        <span>{{ $profileUser->name }}</span>
                        @if($profileUser->is_verified)
                            <svg class="w-4 h-4 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        @endif
                        @if($profileUser->is_alumni)
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-100 border border-amber-300 text-amber-900 text-[10px] font-black uppercase tracking-wider">
                                <svg class="w-3 h-3 text-amber-700" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342"/></svg>
                                <span>Alumni Program IHI</span>
                            </span>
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

        @if(!empty($profileUser->program_badges))
            <div class="pt-2 border-t border-slate-100 space-y-2">
                <span class="block text-[10px] font-black uppercase tracking-wider text-slate-400">Keanggotaan &amp; Lulusan Program (Klik untuk cari rekan se-program)</span>
                <div class="flex flex-wrap gap-2">
                    @foreach($profileUser->program_badges as $badge)
                        <a href="{{ route('explore', ['program' => $badge['program_name']]) }}"
                           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-2xl border text-xs font-bold transition hover:shadow-xs {{ !empty($badge['is_alumni']) ? 'bg-amber-50/90 border-amber-200 text-amber-900 hover:bg-amber-100' : 'bg-emerald-50/70 border-emerald-200 text-emerald-900 hover:bg-emerald-100' }}">
                            <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $badge['theme_color'] ?? '#059669' }}"></span>
                            <span>{{ $badge['program_name'] }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[9px] font-black uppercase {{ !empty($badge['is_alumni']) ? 'bg-amber-200/80 text-amber-900' : 'bg-white text-emerald-700' }}">
                                {{ $badge['role_label'] }}{{ !empty($badge['graduation_year']) ? ' · ' . $badge['graduation_year'] : '' }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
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
