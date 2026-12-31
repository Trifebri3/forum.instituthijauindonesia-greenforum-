@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 md:p-8 space-y-4">
        <h1 class="text-2xl font-bold text-gray-900">Syarat & Ketentuan serta Pedoman Komunitas</h1>
        <p class="text-sm text-gray-500">Terakhir diperbarui: {{ date('d M Y') }}</p>

        <p class="text-gray-700 leading-relaxed">
            Dengan menggunakan layanan <strong>Green Forum IHI</strong> (web & aplikasi Android), Anda setuju untuk
            mematuhi pedoman komunitas berikut:
        </p>

        <ul class="list-disc pl-5 text-gray-700 space-y-2">
            <li>Dilarang mengunggah konten ujaran kebencian, pelecehan, pornografi, kekerasan, penipuan, spam, atau pelanggaran hak cipta.</li>
            <li>Hormati sesama anggota, alumni, dan narasumber Institut Hijau Indonesia.</li>
            <li>Tim moderator berhak menurunkan konten atau menangguhkan akun yang melanggar pedoman komunitas tanpa pemberitahuan sebelumnya.</li>
            <li>Pengguna dapat menggunakan fitur <strong>Laporkan</strong> dan <strong>Blokir Pengguna</strong> untuk menjaga kenyamanan berdiskusi.</li>
        </ul>
    </div>
</div>
@endsection
