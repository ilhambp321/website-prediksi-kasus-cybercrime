@extends('layouts.admin')
@section('title', 'Dashboard Admin (Opsional)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Ringkasan Operasional (Opsional)</span>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Administrasi Sistem</h1>
            <p class="text-xs text-slate-500 mt-0.5">Ringkasan status layanan, 3 pasang dataset ringkasan mingguan (V1, V2, V3), akun pengguna, dan jejak audit terbaru.</p>
        </div>
        <a href="{{ route('admin.upload') }}" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm self-start">
            Kelola Unggah &amp; Versi Dataset &rarr;
        </a>
    </div>

    {{-- Aturan Penting Domain --}}
    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
        <strong>Catatan Penting Struktur Data:</strong> Dataset <strong>V1</strong>, <strong>V2</strong>, dan <strong>V3</strong> berasal dari laporan dasar yang sama dalam tiga sudut pandang pengelompokan yang berbeda. Masing-masing dataset <strong>tidak boleh dijumlahkan</strong> lintas dataset dan digunakan secara terpisah.
    </div>

    {{-- Status Layanan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        @foreach ($serviceStatuses as $svc)
            <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="text-[11px] font-semibold text-slate-500 truncate">{{ $svc['nama'] }}</div>
                    <div class="font-bold text-slate-900 truncate">{{ $svc['status'] }}</div>
                    <div class="text-[10px] text-slate-400 truncate">{{ $svc['detail'] }}</div>
                </div>
                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $svc['ok'] ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
            </div>
        @endforeach
    </div>

    {{-- 3 Pasang Dataset V1, V2, V3 Terpisah --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
        @foreach ($datasetSummaries as $ds)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold text-[10px]">{{ $ds['code'] }}</span>
                        <h2 class="font-bold text-slate-900 mt-1 text-sm">{{ $ds['label'] }}</h2>
                    </div>
                    <a href="{{ route('admin.upload', ['dataset' => $ds['code']]) }}" class="text-indigo-600 font-semibold hover:underline shrink-0">Detail</a>
                </div>
                <div class="flex flex-wrap gap-1">
                    @foreach ($ds['dims'] as $dim)
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px]">{{ $dim }}</span>
                    @endforeach
                </div>
                <div class="grid grid-cols-2 gap-2 text-center pt-1">
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-sm font-extrabold text-slate-900">{{ number_format($ds['train_rows'], 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500">Baris Train (70%)</div>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="text-sm font-extrabold text-slate-900">{{ number_format($ds['test_rows'], 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500">Baris Test (30%)</div>
                    </div>
                </div>
                <div class="border-t border-slate-100 pt-2 flex justify-between text-[11px] text-slate-600">
                    <span>Total Kasus: <strong>{{ number_format($ds['total_kasus'], 0, ',', '.') }}</strong></span>
                    <span>Versi: <strong class="font-mono text-indigo-700">{{ $ds['version']?->versi ?? '-' }}</strong></span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Ringkasan Pengguna & Model Aktif --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-900 text-sm">Ringkasan Pengguna</h2>
                <a href="{{ route('admin.users') }}" class="text-indigo-600 font-semibold hover:underline">Kelola Pengguna &rarr;</a>
            </div>
            <div class="grid grid-cols-5 gap-2 text-center">
                <div class="p-2.5 rounded-lg bg-indigo-50 border border-indigo-200"><div class="text-base font-extrabold text-indigo-700">{{ $userStats['admin'] }}</div><div class="text-[10px] text-indigo-700">Admin</div></div>
                <div class="p-2.5 rounded-lg bg-emerald-50 border border-emerald-200"><div class="text-base font-extrabold text-emerald-700">{{ $userStats['analis'] }}</div><div class="text-[10px] text-emerald-700">Analis</div></div>
                <div class="p-2.5 rounded-lg bg-blue-50 border border-blue-200"><div class="text-base font-extrabold text-blue-700">{{ $userStats['pimpinan'] }}</div><div class="text-[10px] text-blue-700">Pimpinan</div></div>
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200"><div class="text-base font-extrabold text-slate-900">{{ $userStats['aktif'] }}</div><div class="text-[10px] text-slate-600">Aktif</div></div>
                <div class="p-2.5 rounded-lg bg-rose-50 border border-rose-200"><div class="text-base font-extrabold text-rose-700">{{ $userStats['nonaktif'] }}</div><div class="text-[10px] text-rose-700">Nonaktif</div></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="font-bold text-slate-900 text-sm">Status Pemodelan Aktif (Dikelola Analis)</h2>
                <p class="text-slate-500 mt-1">Sistem menjalankan <strong>{{ $modelsCount }}</strong> model aktif (3 dataset &times; 2 target: <code>Total_Kasus</code> &amp; <code>Jumlah_Kerugian_Rp</code> &times; 2 algoritma: Linear Regression &amp; Random Forest).</p>
            </div>
            <div class="flex flex-wrap gap-2 mt-3">
                <a href="{{ route('admin.rbac') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Lihat Matriks RBAC</a>
                <a href="{{ route('admin.backup-restore') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Backup &amp; Restore</a>
                <a href="{{ route('admin.audit-log') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">Audit Log</a>
            </div>
        </div>
    </div>

    {{-- Audit Log Terbaru --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <h2 class="font-bold text-slate-900 text-sm">Aktivitas Audit Terbaru</h2>
            <a href="{{ route('admin.audit-log') }}" class="text-indigo-600 font-semibold hover:underline">Lihat Semua &rarr;</a>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <th class="p-3">Waktu</th>
                    <th class="p-3">Pengguna (Peran)</th>
                    <th class="p-3">Aksi</th>
                    <th class="p-3">Objek</th>
                    <th class="p-3">Keterangan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($recentAudits as $a)
                    <tr>
                        <td class="p-3 font-mono text-slate-500 whitespace-nowrap">{{ $a->waktu?->format('d M Y H:i') }}</td>
                        <td class="p-3 font-semibold text-slate-800">{{ $a->pengguna }} <span class="text-slate-400">({{ $a->peran }})</span></td>
                        <td class="p-3 font-bold text-indigo-700">{{ $a->aksi }}</td>
                        <td class="p-3 text-slate-700">{{ $a->objek }}</td>
                        <td class="p-3 text-slate-600">{{ $a->sesudah }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="p-4 text-center text-slate-400">Belum ada catatan audit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
