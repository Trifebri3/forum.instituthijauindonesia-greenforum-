@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 md:p-8 space-y-4">
        <h1 class="text-2xl font-bold text-gray-900">Kebijakan Privasi — Green Forum IHI</h1>
        <p class="text-sm text-gray-500">Terakhir diperbarui: {{ date('d M Y') }}</p>

        <p class="text-gray-700 leading-relaxed">
            <strong>Green Forum IHI</strong> (<code>id.or.instituthijauindonesia.forum</code>) dikelola oleh
            <strong>Institut Hijau Indonesia (IHI)</strong>. Kebijakan Privasi ini menjelaskan bagaimana kami
            mengumpulkan, menggunakan, dan melindungi data pengguna pada situs web
            <code>https://forum.instituthijauindonesia.or.id</code> dan aplikasi Android resmi kami.
        </p>

        <h2 class="text-lg font-semibold text-gray-900 pt-2">1. Data yang Kami Kumpulkan</h2>
        <ul class="list-disc pl-5 text-gray-700 space-y-1">
            <li><strong>Identitas Akun:</strong> Nama, alamat email, username, foto profil, bio, dan peran keanggotaan (disinkronkan melalui SSO Portal IHI atau login email).</li>
            <li><strong>Konten Pengguna (UGC):</strong> Topik diskusi, komentar, gambar lampiran, polling, dan pesan langsung (DM).</li>
            <li><strong>Lokasi (Opsional):</strong> Koordinat lokasi perkiraan/akurat hanya dikumpulkan apabila Anda mengaktifkan fitur <em>Radar Pindai Rekan</em> secara eksplisit. Koordinat disimpan terenkripsi dan dibulatkan.</li>
        </ul>

        <h2 class="text-lg font-semibold text-gray-900 pt-2">2. Penggunaan & Keamanan Data</h2>
        <p class="text-gray-700 leading-relaxed">
            Seluruh pertukaran data antara aplikasi Android dan server kami dilindungi enkripsi HTTPS/TLS.
            Kami tidak menjual data pribadi pengguna kepada pihak ketiga.
        </p>

        <h2 class="text-lg font-semibold text-gray-900 pt-2">3. Moderasi & Keamanan Komunitas</h2>
        <p class="text-gray-700 leading-relaxed">
            Pengguna dapat melaporkan konten yang melanggar pedoman komunitas dan memblokir pengguna lain
            secara langsung dari dalam aplikasi maupun web.
        </p>

        <h2 class="text-lg font-semibold text-gray-900 pt-2">4. Penghapusan Akun & Data</h2>
        <p class="text-gray-700 leading-relaxed">
            Anda dapat menghapus atau menonaktifkan akun langsung melalui menu <strong>Profil → Hapus / Nonaktifkan Akun</strong>
            di aplikasi Android, atau melalui halaman <a href="{{ route('legal.delete-account') }}" class="text-green-700 underline">Permintaan Hapus Akun</a>.
        </p>
    </div>
</div>
@endsection
