@extends('layouts.admin')
@section('title', 'Ekspor Data Teknis (F-ADM-19)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Agregasi &amp; Ekspor &bull; F-ADM-19</span>
        <h1 class="text-2xl font-bold text-slate-900">Ekspor Data Teknis &amp; Jejak Unduhan</h1>
        <p class="text-xs text-slate-500">Ekspor dataset bersih, tabel agregasi, antrean karantina, maupun log perubahan sel. Setiap pengunduhan otomatis tercatat ke <code>report_export</code> dan Audit Log.</p>
    </div>

    <div class="p-3.5 rounded-xl bg-slate-800 text-slate-100 text-xs flex flex-wrap items-center justify-between gap-2">
        <span><strong>Catatan Metadata Sumber (Revisi Terpadu F-ADM-19):</strong> Ekspor ini berisi data sumber bersih/agregat beserta versi &amp; checksum — <em>bukan</em> file split TRAIN/TEST sebelum Analis membentuk manifest split.</span>
        <span class="font-mono text-indigo-300">Checksum: {{ $activeDataset?->checksum ?? '-' }}</span>
    </div>

    <form method="POST" action="{{ route('admin.ekspor.run') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-4 text-xs">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">Pilih Objek Data yang Diekspor (Versi Aktif: {{ $activeDataset?->versi ?? '-' }})</label>
                <select name="objek" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    <option value="Dataset Bersih (CLEAN CSV 15 Kolom) {{ $activeDataset?->versi }}">Dataset Bersih (CLEAN CSV 15 Kolom) &mdash; 5.000 Sampel</option>
                    <option value="Tabel Agregat Harian {{ $activeDataset?->versi }}">Tabel Agregat Harian (daily_aggregates + ada_celah_data)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Format Berkas</label>
                <select name="format" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold">
                    <option value="CSV">CSV (UTF-8 Kompatibel Excel)</option>
                    <option value="XLSX">XLSX (Spreadsheet)</option>
                </select>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100">
            <span class="text-slate-500">Pelaksana: <strong class="text-slate-800">{{ auth()->user()->username }}</strong> &bull; Seluruh ekspor diaudit permanen.</span>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                Unduh Data Sekarang &amp; Catat Jejak
            </button>
        </div>
    </form>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <div class="p-4 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
            <h2 class="font-bold text-sm text-slate-900">Riwayat Ekspor Data Teknis (<code>report_export</code>)</h2>
            <span class="text-xs text-slate-500">{{ $exportHistory->count() }} aktivitas tercatat</span>
        </div>
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3.5">Kode</th>
                    <th class="p-3.5">Pengunduh</th>
                    <th class="p-3.5">Objek &amp; Deskripsi Data</th>
                    <th class="p-3.5">Format</th>
                    <th class="p-3.5">Waktu Ekspor (WIB)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($exportHistory as $exp)
                    <tr>
                        <td class="p-3.5 font-mono font-bold text-indigo-700">{{ $exp->kode }}</td>
                        <td class="p-3.5 font-semibold text-slate-800">{{ $exp->siapa }}</td>
                        <td class="p-3.5 text-slate-700">{{ $exp->apa }}</td>
                        <td class="p-3.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold">{{ $exp->format }}</span></td>
                        <td class="p-3.5 font-mono text-slate-500">{{ $exp->kapan?->format('d M Y, H:i') }} WIB</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-6 text-center text-slate-400">Belum ada riwayat ekspor teknis.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
