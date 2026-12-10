@extends('layouts.app')

@section('title', 'Notifikasi — Green Forum')

@section('content')
<div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4">
    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
        <h1 class="text-base font-black text-slate-900">Notifikasi Green Forum</h1>
        <form action="{{ route('notifications.markAllRead') }}" method="POST">
            @csrf
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 cursor-pointer">Tandai Semua Dibaca</button>
        </form>
    </div>

    <div class="space-y-2">
        @forelse($notifs as $notif)
            <a href="{{ $notif->discussion ? route('forum.public.show', $notif->discussion->slug) : route('forum.index') }}" class="block p-3.5 rounded-2xl border {{ $notif->read_at ? 'bg-white border-slate-100' : 'bg-emerald-50/60 border-emerald-200' }} text-xs hover:bg-slate-50 transition">
                <span class="font-bold text-slate-900">{{ $notif->actor?->name ?? 'Pengguna' }}</span>
                <span class="text-slate-600">{{ $notif->formatted_message }}</span>
                <span class="block text-[10px] text-slate-400 mt-1">{{ $notif->created_at?->diffForHumans() }}</span>
            </a>
        @empty
            <p class="text-xs text-slate-400 text-center py-8">Belum ada notifikasi.</p>
        @endforelse
    </div>
</div>
@endsection
