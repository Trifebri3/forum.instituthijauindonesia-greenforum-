@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto px-4 py-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 md:p-8 space-y-4">
        <h1 class="text-2xl font-bold text-gray-900">Penghapusan Akun & Data</h1>
        <p class="text-gray-700 text-sm leading-relaxed">
            Anda dapat mengajukan penonaktifan atau penghapusan akun <strong>Green Forum IHI</strong> beserta data
            terkait (profil, pesan, dan riwayat aktivitas). Permintaan akan diproses maksimal dalam 7×24 jam.
        </p>

        @if(session('success'))
            <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('legal.delete-account.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email Akun</label>
                <input type="email" name="email" required value="{{ old('email', auth()->user()?->email) }}"
                    class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-green-600 focus:outline-none"
                    placeholder="nama@email.com">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Alasan (Opsional)</label>
                <textarea name="reason" rows="3"
                    class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-green-600 focus:outline-none"
                    placeholder="Tuliskan alasan penghapusan akun..."></textarea>
            </div>
            <button type="submit"
                class="w-full rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold py-2.5 text-sm transition">
                Ajukan Penghapusan Akun
            </button>
        </form>
    </div>
</div>
@endsection
