@extends('layouts.app')

@section('title', 'Pesan Langsung (DM) — Green Forum')

@section('content')
@php $showChatOnMobile = !empty($isThreadView) && $activePeer; @endphp
<div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden grid grid-cols-1 md:grid-cols-3 min-h-[520px]">
    <!-- Daftar Kontak (Sembunyi di mobile saat sedang membuka chat seseorang) -->
    <div class="{{ $showChatOnMobile ? 'hidden md:block' : 'block' }} border-b md:border-b-0 md:border-r border-slate-100 p-3 space-y-2 max-h-[560px] overflow-y-auto"
         x-data="{ contactQuery: '' }">
        <div class="px-2 py-1 text-[10px] font-black uppercase text-slate-400 flex items-center justify-between">
            <span>Pesan Masuk &amp; Kontak</span>
            @php $totalUnread = $contacts->sum('unread_dm_count'); @endphp
            @if($totalUnread > 0)
                <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[9px] font-black">{{ $totalUnread }} baru</span>
            @endif
        </div>

        <input type="text" x-model="contactQuery" placeholder="Cari nama anggota..." class="w-full px-3 py-2 rounded-xl border border-slate-200 text-xs outline-none focus:border-emerald-500">

        <div class="space-y-1">
            @foreach($contacts as $contact)
                @php
                    $isActive = $activePeer && $activePeer->id === $contact->id;
                    $hasUnread = ($contact->unread_dm_count ?? 0) > 0;
                @endphp
                <a href="{{ route('messages.thread', $contact->id) }}"
                   x-show="contactQuery === '' || {{ json_encode(strtolower($contact->name)) }}.includes(contactQuery.toLowerCase())"
                   class="flex items-center justify-between gap-2 p-2.5 rounded-2xl text-xs transition {{ $isActive ? 'bg-emerald-50 border border-emerald-200 text-emerald-950 font-bold' : ($hasUnread ? 'bg-emerald-50/50 border border-emerald-100 hover:bg-emerald-50 font-bold' : 'hover:bg-slate-50 text-slate-700') }}">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="relative shrink-0">
                            @if($contact->avatar_url)
                                <img src="{{ $contact->avatar_url }}" alt="{{ $contact->name }}" class="w-9 h-9 rounded-full object-cover border border-slate-200">
                            @else
                                <div class="w-9 h-9 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black flex items-center justify-center">{{ $contact->initials() }}</div>
                            @endif
                            @if($hasUnread)
                                <span class="absolute -top-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-500 border-2 border-white"></span>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="truncate flex items-center gap-1 text-slate-900">
                                <span class="truncate">{{ $contact->name }}</span>
                                @if($contact->is_verified)
                                    <svg class="w-3.5 h-3.5 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </div>
                            @if($contact->last_dm)
                                <div class="text-[10px] truncate {{ $hasUnread ? 'text-emerald-700 font-bold' : 'text-slate-400 font-normal' }}">
                                    {{ $contact->last_dm->sender_id === auth()->id() ? 'Anda: ' : '' }}{{ $contact->last_dm->body }}
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($hasUnread)
                        <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-black shrink-0">{{ $contact->unread_dm_count }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <!-- Thread Pesan (Tampil penuh di mobile saat kontak diklik) -->
    <div class="{{ $showChatOnMobile ? 'flex' : 'hidden md:flex' }} md:col-span-2 flex-col justify-between p-4 min-h-[520px]">
        @if($activePeer)
            <div class="border-b border-slate-100 pb-2.5 mb-3 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <a href="{{ route('messages.index') }}" class="md:hidden p-1.5 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 shrink-0" title="Daftar Kontak">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
                    </a>
                    @if($activePeer->avatar_url)
                        <img src="{{ $activePeer->avatar_url }}" alt="{{ $activePeer->name }}" class="w-8 h-8 rounded-full object-cover border border-slate-200 shrink-0">
                    @endif
                    <span class="text-sm font-black text-slate-900 truncate">{{ $activePeer->name }}</span>
                    @if($activePeer->is_verified)
                        <svg class="w-4 h-4 text-sky-500 shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @endif
                </div>
                <a href="{{ route('profile.show', $activePeer->username ?: $activePeer->id) }}" class="text-[11px] font-bold text-emerald-700 hover:underline shrink-0">Lihat Profil</a>
            </div>

            <div id="dm-thread-box" class="flex-1 space-y-3 overflow-y-auto max-h-[380px] pr-1">
                @forelse($thread as $msg)
                    @php $isMine = $msg->sender_id === auth()->id(); @endphp
                    <div class="flex {{ $isMine ? 'justify-end' : 'justify-start' }}" x-data="{ editing: false }">
                        <div class="max-w-[82%] space-y-1">
                            <div class="px-3.5 py-2.5 rounded-2xl text-xs {{ $isMine ? 'bg-emerald-600 text-white rounded-br-sm' : 'bg-slate-100 text-slate-800 rounded-bl-sm' }}">
                                <div x-show="!editing" class="whitespace-pre-line">{{ $msg->body }}</div>

                                @if($isMine)
                                    <form x-show="editing" style="display:none;" action="{{ route('messages.update', $msg->id) }}" method="POST" class="space-y-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <input type="text" name="body" value="{{ $msg->body }}" required class="w-full px-2.5 py-1.5 rounded-xl text-xs text-slate-900 bg-white outline-none">
                                        <div class="flex justify-end gap-1.5">
                                            <button type="button" @click="editing = false" class="px-2 py-0.5 rounded-lg bg-emerald-700 text-white text-[10px] font-bold cursor-pointer">Batal</button>
                                            <button type="submit" class="px-2.5 py-0.5 rounded-lg bg-white text-emerald-800 text-[10px] font-extrabold cursor-pointer">Simpan</button>
                                        </div>
                                    </form>
                                @endif

                                <div class="flex items-center justify-end gap-1.5 mt-1 text-[9px] {{ $isMine ? 'text-emerald-100' : 'text-slate-400' }}">
                                    @if($msg->edited_at)
                                        <span class="italic px-1.5 py-0.2 rounded bg-black/15">Diedit</span>
                                    @endif
                                    <span>{{ $msg->created_at?->format('H:i') }}</span>
                                    @if($isMine)
                                        @if($msg->read_at)
                                            <span title="Dibaca {{ $msg->read_at->format('H:i') }}" class="inline-flex items-center text-sky-200 font-black">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 13l4 4L14 7M9 13l4 4L21 7"/></svg>
                                            </span>
                                        @else
                                            <span title="Diterima" class="inline-flex items-center opacity-75">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2 13l4 4L14 7M9 13l4 4L21 7"/></svg>
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            @if($isMine)
                                <div class="flex justify-end gap-2 px-1 text-[10px] font-bold text-slate-400">
                                    <button type="button" @click="editing = !editing" class="hover:text-emerald-700 cursor-pointer">Edit</button>
                                    <form action="{{ route('messages.destroy', $msg->id) }}" method="POST" onsubmit="return confirm('Hapus pesan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="hover:text-rose-600 cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            @endif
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const box = document.getElementById('dm-thread-box');
        if (box) box.scrollTop = box.scrollHeight;
    });
</script>
@endsection
