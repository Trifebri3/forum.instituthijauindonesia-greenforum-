@extends('layouts.app')

@section('title', 'Explore & Trending — Green Forum')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-3">
        <h1 class="text-base font-black text-slate-900">Explore &amp; Trending Topics</h1>
        <form action="{{ route('explore') }}" method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ $q }}" placeholder="Cari topik, #hashtag, atau akun..." class="flex-1 p-2.5 rounded-2xl border border-slate-200 text-xs outline-none focus:ring-2 focus:ring-emerald-500">
            <button type="submit" class="px-4 py-2 rounded-2xl bg-emerald-600 text-white text-xs font-extrabold cursor-pointer">Cari</button>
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

    <div class="space-y-4">
        @forelse($popularDiscussions as $disc)
            @include('forum.partials.post-card', ['disc' => $disc])
        @empty
            <div class="bg-white rounded-3xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-400">Tidak ada diskusi ditemukan.</div>
        @endforelse
    </div>
</div>
@endsection
