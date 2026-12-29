@extends('layouts.pimpinan')
@section('title', 'Laporan & Unduhan (Opsional)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Laporan &amp; Ekspor (Opsional)</span>
        <h1 class="text-2xl font-bold text-slate-900">Pusat Laporan &amp; Unduhan Eksekutif</h1>
        <p class="text-xs text-slate-500">Unduh laporan proyeksi resmi dalam format Excel multi-sheet (.xlsx), PDF, atau CSV per dataset (V1, V2, V3).</p>
    </div>

    <div class="grid md:grid-cols-2 gap-4 text-xs">
        <form method="POST" action="{{ route('pimpinan.laporan.generate') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
            @csrf
            <h2 class="text-sm font-bold text-slate-900">Unduh Ringkasan Proyeksi 2026–2035 (PDF / CSV)</h2>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Pilih Dataset</label>
                <select name="dataset_code" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                    @foreach ($datasetSpecs as $c => $sp)
                        <option value="{{ $c }}">{{ $sp['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Format Berkas</label>
                <select name="format" class="w-full px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                    <option value="PDF">PDF Eksekutif (.pdf)</option>
                    <option value="CSV">Tabel CSV (.csv)</option>
                </select>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold shadow">
                Hasilkan &amp; Unduh Laporan
            </button>
        </form>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between space-y-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Workbook Excel Lengkap (.xlsx)</h2>
                <p class="text-slate-500 mt-1">Berisi metrik keandalan 12 model, proyeksi tahunan 2026–2035, dan rincian mingguan M1–M4 untuk ketiga dataset (V1, V2, V3) pada sheet terpisah.</p>
            </div>
            @if ($publishedBatch)
                <a href="{{ route('pimpinan.laporan.excel', $publishedBatch) }}" class="text-center py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold shadow">
                    Unduh Workbook Excel ({{ $publishedBatch->batch_id }})
                </a>
            @else
                <div class="text-slate-400">Belum ada batch terpublikasi.</div>
            @endif
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 font-bold text-sm text-slate-900">Riwayat Unduhan Terakhir</div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <th class="p-3">Kode</th>
                    <th class="p-3">Deskripsi Laporan</th>
                    <th class="p-3">Format</th>
                    <th class="p-3">Pengunduh</th>
                    <th class="p-3">Waktu</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($downloadHistory as $h)
                    <tr>
                        <td class="p-3 font-mono font-bold text-blue-700">{{ $h->kode }}</td>
                        <td class="p-3">{{ $h->apa }}</td>
                        <td class="p-3 font-semibold">{{ $h->format }}</td>
                        <td class="p-3">{{ $h->siapa }}</td>
                        <td class="p-3 font-mono text-slate-500">{{ $h->kapan }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
