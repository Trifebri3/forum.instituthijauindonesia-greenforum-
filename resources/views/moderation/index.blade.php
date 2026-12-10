@extends('layouts.app')

@section('title', 'Moderasi & Analitik — Green Forum')

@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-black text-slate-900">Meja Moderasi &amp; Analitik Green Forum</h1>
            <p class="text-xs text-slate-500">Pantau interaksi, laporan konten, dan pembatasan akun secara independen.</p>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Total Topik</span>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalDiscussions }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Total Komentar</span>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ $totalComments }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Laporan Pending</span>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ $pendingReports }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
            <span class="text-[10px] font-bold uppercase text-slate-400">Akun Dibatasi</span>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ $restrictedUsersCount }}</div>
        </div>
    </div>

    <div class="bg-white rounded-3xl border border-slate-200/80 p-5 space-y-4">
        <h2 class="text-sm font-black text-slate-900">Laporan Pengguna</h2>
        <div class="space-y-2.5">
            @forelse($reports as $rep)
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="space-y-1">
                        <div class="font-bold text-slate-900">{{ $rep->discussion?->title ?? 'Topik Dihapus' }}</div>
                        <div class="text-slate-600">Alasan: {{ $rep->reason }}</div>
                        <div class="text-[11px] text-slate-400">Pelapor: {{ $rep->user?->name }} &bull; Status: <span class="font-bold uppercase">{{ $rep->status }}</span></div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($rep->status === 'pending')
                            <form action="{{ route('moderation.report.resolve', $rep->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="resolved">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-emerald-600 text-white font-bold cursor-pointer">Selesaikan</button>
                            </form>
                            <form action="{{ route('moderation.report.resolve', $rep->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="status" value="dismissed">
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-slate-200 text-slate-700 font-bold cursor-pointer">Abaikan</button>
                            </form>
                        @endif
                        @if($rep->discussion)
                            <form action="{{ route('moderation.discussion.takedown', $rep->discussion->id) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-rose-600 text-white font-bold cursor-pointer">Takedown</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400 text-center py-6">Tidak ada laporan konten.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
