@extends('layouts.admin')
@section('title', 'Peran & Hak Akses (F-ADM-24)')

@section('content')
<div class="space-y-5" x-data="{ modalOpen: false, newVal: '{{ $analisEkspor }}' }">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pengguna &amp; Keamanan &bull; F-ADM-24</span>
        <h1 class="text-2xl font-bold text-slate-900">Matriks Peran &amp; Hak Akses (RBAC)</h1>
        <p class="text-xs text-slate-500">Aturan tetap keamanan data mentah (khusus Admin) dan pembatasan agregat Pimpinan terkunci permanen.</p>
    </div>

    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-xs text-amber-900 flex items-start gap-2.5">
        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
        <div>
            <strong>Aturan Tetap RBAC (Tidak Dapat Diubah):</strong> (1) Data mentah per baris hanya dapat diakses oleh Admin; (2) Pimpinan hanya melihat data agregat tanpa ID laporan; (3) Admin tidak memiliki akses eksekusi EDA, pelatihan Linear Regression / Random Forest, atau publikasi model.
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px]">
                    <th class="p-3.5">Kelompok Hak Akses / Fungsi</th>
                    <th class="p-3.5">Admin</th>
                    <th class="p-3.5">Analis</th>
                    <th class="p-3.5">Pimpinan</th>
                    <th class="p-3.5 text-right">Status Aturan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($matrix as $row)
                    <tr class="hover:bg-slate-50">
                        <td class="p-3.5 font-semibold text-slate-800">{{ $row['kelompok'] }}</td>
                        <td class="p-3.5">
                            <span class="px-2 py-0.5 rounded font-bold {{ $row['admin'] === 'Dilarang' ? 'bg-rose-100 text-rose-700' : 'bg-indigo-100 text-indigo-800' }}">{{ $row['admin'] }}</span>
                        </td>
                        <td class="p-3.5">
                            @if ($row['terkunci'])
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $row['analis'] }}</span>
                            @else
                                <select x-model="newVal" @change="modalOpen = true" class="px-2 py-1 border border-indigo-300 rounded bg-indigo-50 text-indigo-900 font-semibold">
                                    <option value="Terbatas">Terbatas</option>
                                    <option value="Penuh (Dengan Persetujuan)">Penuh (Dengan Persetujuan)</option>
                                </select>
                            @endif
                        </td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-medium">{{ $row['pimpinan'] }}</span></td>
                        <td class="p-3.5 text-right">
                            @if ($row['terkunci'])
                                <span class="inline-flex items-center gap-1 text-slate-400 font-medium">Aturan Tetap</span>
                            @else
                                <span class="text-indigo-600 font-semibold">Dapat Dikonfigurasi</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold uppercase tracking-wider text-slate-600">Uji Verifikasi Proteksi Endpoint RBAC (Server-Side)</h3>
                <p class="text-slate-500">Uji langsung aturan middleware/policy server terhadap setiap peran dan catat hasilnya ke Audit Log.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.rbac.test') }}" class="flex flex-wrap gap-2 items-center">
            @csrf
            <select name="target_role" class="px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                <option value="Admin">Peran: Admin</option>
                <option value="Analis">Peran: Analis</option>
                <option value="Pimpinan">Peran: Pimpinan</option>
            </select>
            <select name="action_scope" class="px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                <option value="raw_row_access">Akses Data RAW Per Baris</option>
                <option value="ml_training">Eksekusi Training / Testing LR &amp; RF</option>
                <option value="publish_forecast">Publikasi / Penarikan Forecast</option>
                <option value="user_management">Manajemen Pengguna &amp; Audit Global</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-semibold">Uji Akses Endpoint</button>
        </form>
        @if (session('rbac_test_result'))
            @php $res = session('rbac_test_result'); @endphp
            <div class="p-3 rounded-xl border {{ $res['allowed'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-rose-50 border-rose-200 text-rose-900' }}">
                <strong>{{ $res['allowed'] ? 'DIIZINKAN' : 'DITOLAK (403)' }}:</strong> {{ $res['message'] }}
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Riwayat Perubahan &amp; Percobaan Akses RBAC (Audit Log)</h3>
        <div class="space-y-2 text-xs">
            @foreach ($rbacLogs as $log)
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 flex flex-wrap justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-900">{{ $log->aksi }}</span> &mdash; <span class="text-slate-600">{{ $log->objek }}</span>
                        <div class="text-slate-500 mt-0.5">Pelaksana: <strong>{{ $log->pengguna }}</strong> | Perubahan: {{ $log->sebelum }} &rarr; {{ $log->sesudah }}</div>
                    </div>
                    <span class="text-slate-400">{{ $log->waktu?->format('d M Y, H:i:s') }} WIB</span>
                </div>
            @endforeach
        </div>
    </div>

    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="modalOpen = false" class="bg-white rounded-2xl max-w-md w-full p-5 shadow-2xl space-y-3 text-xs">
            <h3 class="font-bold text-sm text-slate-900">Konfirmasi Perubahan Hak Akses (Wajib Alasan)</h3>
            <p class="text-slate-600">Objek: <strong>Ekspor laporan teknis Analis tambahan</strong> ({{ $analisEkspor }} &rarr; <span x-text="newVal"></span>)</p>
            <form method="POST" action="{{ route('admin.rbac.update') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="new_val" :value="newVal">
                <textarea name="alasan" rows="3" required placeholder="Tuliskan alasan resmi perubahan hak akses untuk dicatat di Audit Log..." class="w-full p-2.5 border border-slate-300 rounded-lg"></textarea>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="modalOpen = false" class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">Batal</button>
                    <button type="submit" class="px-3 py-2 rounded-lg bg-indigo-600 text-white font-semibold">Simpan &amp; Catat Audit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
