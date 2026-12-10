@extends('layouts.app')

@section('title', 'Komunitas — Green Forum')

@section('content')
<div class="space-y-5">
    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-2">
        <h1 class="text-lg font-black text-slate-900">Ruang Komunitas Green Forum</h1>
        <p class="text-xs text-slate-500">Bergabunglah dengan komunitas tematik untuk berkolaborasi dan berdiskusi lebih mendalam.</p>
    </div>

    @auth
        @if(auth()->user()->isCommunityAdmin())
            <div class="bg-white rounded-3xl border border-emerald-200 p-5 space-y-3">
                <h2 class="text-xs font-black uppercase text-emerald-800">Buat Komunitas Baru (Khusus Admin Program / Super Admin)</h2>
                <form action="{{ route('communities.store') }}" method="POST" class="space-y-2.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <input type="text" name="name" required placeholder="Nama komunitas..." class="p-2.5 rounded-xl border border-slate-200 text-xs font-bold">
                        <input type="text" name="category" required placeholder="Kategori (cth: Climate & Environment)" class="p-2.5 rounded-xl border border-slate-200 text-xs">
                    </div>
                    <textarea name="description" rows="2" placeholder="Deskripsi singkat komunitas..." class="w-full p-2.5 rounded-xl border border-slate-200 text-xs"></textarea>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">+ Buat Komunitas</button>
                </form>
            </div>
        @endif
    @endauth

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @foreach($communities as $comm)
            <div class="bg-white rounded-3xl border border-slate-200/80 p-4 flex flex-col justify-between space-y-3">
                <div>
                    <span class="text-[10px] font-bold uppercase text-emerald-700">{{ $comm->category }}</span>
                    <a href="{{ route('communities.show', $comm->slug) }}" class="block text-sm font-black text-slate-900 hover:text-emerald-700 mt-0.5">{{ $comm->name }}</a>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $comm->description }}</p>
                </div>
                <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                    <span class="text-slate-400 font-semibold">{{ $comm->members_count }} anggota &bull; {{ $comm->discussions_count }} topik</span>
                    @auth
                        <form action="{{ route('communities.join', $comm->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-3 py-1 rounded-full text-[11px] font-extrabold cursor-pointer {{ $comm->hasMember() ? 'bg-slate-100 text-slate-700' : 'bg-emerald-600 text-white' }}">
                                {{ $comm->hasMember() ? 'Tergabung' : 'Gabung' }}
                            </button>
                        </form>
                    @endauth
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
