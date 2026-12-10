@extends('layouts.app')

@section('title', 'Masuk — Green Forum Institut Hijau Indonesia')

@section('content')
<div class="max-w-md mx-auto py-8">
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-2">
            <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-black uppercase tracking-wider text-emerald-700">
                Single Sign-On · Portal IHI
            </span>
            <h1 class="text-xl font-black text-slate-900">Masuk ke Green Forum</h1>
            <p class="text-xs text-slate-500 leading-relaxed">
                Akun Green Forum terintegrasi penuh dengan <strong>Portal Program Institut Hijau Indonesia</strong> (foto profil, centang biru, dan hak akses Admin Komunitas otomatis sinkron).
            </p>
        </div>

        <div class="space-y-3">
            <a href="{{ $portalSsoUrl }}" class="w-full py-3.5 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold flex items-center justify-center gap-2 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />
                </svg>
                <span>Masuk Otomatis via Portal Program IHI</span>
            </a>

            <a href="{{ $googleSsoUrl }}" class="w-full py-3.5 px-4 rounded-2xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-extrabold flex items-center justify-center gap-2 transition">
                <svg class="w-4 h-4" viewBox="0 0 24 24">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                </svg>
                <span>Masuk / Daftar via Google (Portal IHI)</span>
            </a>
        </div>

        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-[11px] text-slate-500 text-center leading-relaxed">
            Belum memiliki akun? Pendaftaran wajib dilakukan melalui
            <a href="{{ config('services.portal.url') }}/register" class="font-bold text-emerald-700 hover:underline">Portal Program IHI</a>
            agar identitas &amp; foto profil Anda terverifikasi.
        </div>
    </div>
</div>
@endsection
