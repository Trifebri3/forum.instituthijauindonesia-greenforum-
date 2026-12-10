@extends('layouts.app')

@section('title', '#' . $hashtag->name . ' — Green Forum')

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 flex items-center justify-between">
        <div>
            <span class="text-[10px] font-black uppercase text-emerald-700">Topik Hashtag</span>
            <h1 class="text-xl font-black text-slate-900">#{{ $hashtag->name }}</h1>
        </div>
        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-extrabold">{{ $hashtag->posts_count }} postingan</span>
    </div>

    @foreach($discussions as $disc)
        @include('forum.partials.post-card', ['disc' => $disc])
    @endforeach

    {{ $discussions->links() }}
</div>
@endsection
