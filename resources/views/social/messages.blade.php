@extends('layouts.app')

@section('title', 'Pesan Langsung (DM) — Green Forum')

@section('content')
<div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden grid grid-cols-1 md:grid-cols-3 min-h-[460px]">
    <!-- Daftar Kontak -->
    <div class="border-b md:border-b-0 md:border-r border-slate-100 p-3 space-y-1 max-h-[460px] overflow-y-auto">
        <div class="px-2 py-1.5 text-[10px] font-black uppercase text-slate-400">Anggota Green Forum</div>
        @foreach($contacts as $contact)
            <a href="{{ route('messages.thread', $contact->id) }}" class="flex items-center gap-2.5 p-2 rounded-2xl text-xs transition {{ $activePeer && $activePeer->id === $contact->id ? 'bg-emerald-50 text-emerald-900 font-bold' : 'hover:bg-slate-50 text-slate-700' }}">
                @if($contact->avatar_url)
                    <img src="{{ $contact->avatar_url }}" alt="{{ $contact->name }}" class="w-8 h-8 rounded-full object-cover shrink-0">
                @else
                    <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black flex items-center justify-center shrink-0">{{ $contact->initials() }}</div>
                @endif
                <span class="truncate">{{ $contact->name }}</span>
            </a>
        @endforeach
    </div>

    <!-- Thread Pesan -->
    <div class="md:col-span-2 flex flex-col justify-between p-4">
        @if($activePeer)
            <div class="border-b border-slate-100 pb-2.5 mb-3 flex items-center justify-between">
                <span class="text-sm font-black text-slate-900">{{ $activePeer->name }}</span>
                <a href="{{ route('profile.show', $activePeer->username ?? $activePeer->id) }}" class="text-[11px] font-bold text-emerald-700 hover:underline">Lihat Profil</a>
            </div>

            <div class="flex-1 space-y-2.5 overflow-y-auto max-h-80 pr-1">
                @forelse($thread as $msg)
                    <div class="flex {{ $msg->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[80%] px-3.5 py-2 rounded-2xl text-xs {{ $msg->sender_id === auth()->id() ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-800' }}">
                            <div>{{ $msg->body }}</div>
                            <div class="text-[9px] opacity-75 mt-1">{{ $msg->created_at?->format('H:i') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-10">Mulai percakapan dengan {{ $activePeer->name }}.</p>
                @endforelse
            </div>

            <form action="{{ route('messages.send', $activePeer->id) }}" method="POST" class="pt-3 mt-3 border-t border-slate-100 flex gap-2">
                @csrf
                <input type="text" name="body" required placeholder="Tulis pesan..." class="flex-1 p-2.5 rounded-full border border-slate-200 text-xs outline-none focus:border-emerald-500">
                <button type="submit" class="px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">Kirim</button>
            </form>
        @else
            <div class="m-auto text-xs text-slate-400">Belum ada kontak tersedia.</div>
        @endif
    </div>
</div>
@endsection
