@extends('layouts.app')

@section('title', $community->name . ' — Green Forum')

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-3">
        <div class="flex items-start justify-between gap-3">
            <div>
                <span class="text-[10px] font-black uppercase text-emerald-700">{{ $community->category }}</span>
                <h1 class="text-xl font-black text-slate-900">{{ $community->name }}</h1>
                <p class="text-xs text-slate-500 mt-1">{{ $community->description }}</p>
            </div>
            @auth
                <form action="{{ route('communities.join', $community->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-full text-xs font-extrabold cursor-pointer {{ $community->hasMember() ? 'bg-slate-100 text-slate-700' : 'bg-emerald-600 text-white' }}">
                        {{ $community->hasMember() ? 'Keluar' : 'Gabung Komunitas' }}
                    </button>
                </form>
            @endauth
        </div>
        <div class="text-xs font-bold text-slate-400">{{ $community->members_count }} anggota aktif</div>
    </div>

    @forelse($discussions as $disc)
        @include('forum.partials.post-card', ['disc' => $disc])
    @empty
        <div class="bg-white rounded-3xl border border-dashed border-slate-200 p-8 text-center text-xs text-slate-400">Belum ada diskusi di komunitas ini.</div>
    @endforelse

    {{ $discussions->links() }}
</div>
@endsection
