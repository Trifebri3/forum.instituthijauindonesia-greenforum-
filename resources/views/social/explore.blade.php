@extends('layouts.app')

@section('title', 'Explore & Trending — Green Forum')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3">
        <h1 class="text-base font-black text-slate-900">Explore, Trending &amp; Cari Rekan Se-Program</h1>
        <form action="{{ route('explore') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari topik, #hashtag, atau nama peserta..." class="sm:col-span-6 p-2.5 rounded-2xl border border-slate-200 text-xs outline-none focus:ring-2 focus:ring-emerald-500">
            <select name="program" class="sm:col-span-4 p-2.5 rounded-2xl border border-slate-200 text-xs font-bold text-slate-700 bg-slate-50">
                <option value="">Semua Program IHI</option>
                @foreach($availablePrograms as $progName)
                    <option value="{{ $progName }}" {{ $programFilter === $progName ? 'selected' : '' }}>{{ $progName }}</option>
                @endforeach
            </select>
            <button type="submit" class="sm:col-span-2 px-4 py-2 rounded-2xl bg-emerald-600 text-white text-xs font-extrabold cursor-pointer">Cari</button>
        </form>

        @if($trendingHashtags->count() > 0)
            <div class="flex flex-wrap gap-2 pt-1">
                @foreach($trendingHashtags as $tag)
                    <a href="{{ route('hashtag.show', $tag->slug) }}" class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-700 hover:bg-emerald-100">
                        #{{ $tag->name }} <span class="text-[10px] opacity-75">({{ $tag->posts_count }})</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Peserta & Alumni (Filter Se-Program) -->
    @if($suggestedUsers->count() > 0)
        <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-xs font-black uppercase tracking-wider text-slate-900">
                    {{ $programFilter !== '' ? 'Peserta & Alumni: ' . $programFilter : 'Anggota & Alumni Terverifikasi' }}
                </h2>
                @if($programFilter !== '')
                    <a href="{{ route('explore') }}" class="text-[11px] font-bold text-rose-600 hover:underline">Reset Filter</a>
                @endif
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                @foreach($suggestedUsers as $su)
                    <div class="p-3 rounded-2xl border border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
                        <a href="{{ route('profile.show', $su->username ?? $su->id) }}" class="flex items-center gap-2.5 min-w-0">
                            @if($su->avatar_url)
                                <img src="{{ $su->avatar_url }}" alt="{{ $su->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0">
                            @else
                                <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black flex items-center justify-center shrink-0">{{ $su->initials() }}</div>
                            @endif
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-slate-900 truncate flex items-center gap-1">
                                    <span class="truncate">{{ $su->name }}</span>
                                    @if($su->is_verified)
                                        <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1 flex-wrap mt-0.5">
                                    @if($su->is_alumni)
                                        <span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[9px] font-black uppercase">Alumni</span>
                                    @endif
                                    @if(!empty($su->program_badges))
                                        <span class="text-[10px] text-slate-500 truncate">{{ $su->program_badges[0]['program_name'] ?? '' }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                        @auth
                            <form action="{{ route('users.follow', $su->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3 py-1 rounded-full text-[10px] font-extrabold cursor-pointer {{ auth()->user()->isFollowing($su->id) ? 'bg-slate-200 text-slate-700' : 'bg-slate-900 text-white' }}">
                                    {{ auth()->user()->isFollowing($su->id) ? 'Following' : 'Follow' }}
                                </button>
                            </form>
                        @endauth
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="space-y-4">
        @forelse($popularDiscussions as $disc)
            @include('forum.partials.post-card', ['disc' => $disc])
        @empty
            <div class="bg-white rounded-3xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-400">Tidak ada diskusi ditemukan.</div>
        @endforelse
    </div>
</div>
@endsection
