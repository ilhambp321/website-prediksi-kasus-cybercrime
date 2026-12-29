@extends('layouts.admin')
@section('title', 'Keamanan Akun (F-ADM-25)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengguna &amp; Keamanan &bull; F-ADM-25</span>
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Keamanan Akun &amp; Sesi Aktif</h1>
    </div>

    <form method="POST" action="{{ route('admin.security.update') }}"
          class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
        @csrf
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Panjang Minimum Kata Sandi (Karakter)</label>
            <input type="number" name="panjang_min_sandi" min="8" max="32" value="{{ $config['panjang_min_sandi'] }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Persyaratan Kompleksitas Kata Sandi</label>
            <input type="text" name="kompleksitas_sandi" value="{{ $config['kompleksitas_sandi'] }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Masa Berlaku Kata Sandi (Hari)</label>
            <input type="number" name="masa_berlaku_hari" value="{{ $config['masa_berlaku_hari'] }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Batas Upaya Login Gagal Sebelum Terkunci</label>
            <input type="number" name="batas_gagal_login" min="3" max="10" value="{{ $config['batas_gagal_login'] }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Durasi Penguncian Akun (Menit)</label>
            <input type="number" name="durasi_kunci_menit" value="{{ $config['durasi_kunci_menit'] }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>
        <div>
            <label class="block font-semibold text-slate-700 mb-1">Batas Waktu Tidak Aktif / Timeout Sesi (Menit)</label>
            <input type="number" name="timeout_sesi_menit" value="{{ $config['timeout_sesi_menit'] }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg">
        </div>
        <div class="md:col-span-2 flex flex-wrap items-center justify-between gap-4 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <div>
                <div class="font-bold text-slate-800">Multi-Factor Authentication (MFA Opsional) &amp; Hashing</div>
                <div class="text-slate-500">Penyimpanan kata sandi terenkripsi satu arah menggunakan Argon2id / Bcrypt + Salt unik per akun.</div>
            </div>
            <label class="flex items-center gap-2 cursor-pointer font-bold text-indigo-700">
                <input type="checkbox" name="mfa_aktif" value="1" @checked($config['mfa_aktif']) class="w-4 h-4 accent-indigo-600">
                <span>Aktifkan MFA OTP</span>
            </label>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Simpan Kebijakan Keamanan</button>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h3 class="font-bold text-sm text-slate-900 mb-3">Pemantauan Sesi Aktif per Pengguna</h3>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse ($activeSessions as $u)
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <span class="font-bold text-slate-900">{{ $u->name }}</span>
                        (<span class="font-mono text-indigo-600">{{ $u->username }}</span>) &mdash;
                        <span class="font-semibold">{{ $u->peran }}</span>
                        <div class="text-slate-500">Login terakhir: {{ $u->last_login_at?->format('d M Y, H:i') }} WIB &bull; IP: {{ $u->last_login_ip ?? '10.24.18.101' }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.users.force-logout', $u) }}">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-700 border border-rose-200 font-semibold hover:bg-rose-100">Putuskan Sesi</button>
                    </form>
                </div>
            @empty
                <div class="py-4 text-slate-500">Tidak ada sesi aktif saat ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
