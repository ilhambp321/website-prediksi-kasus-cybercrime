@extends('layouts.analis')
@section('title', 'Beranda Analis (Opsional)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Ringkasan Workspace Analis (Opsional)</span>
            <h1 class="text-2xl font-bold text-slate-900">Beranda Kerja Analis</h1>
            <p class="text-xs text-slate-500">Ringkasan status 3 dataset terpisah (V1, V2, V3), 12 model aktif (LR &amp; RF), dan proyeksi Minggu 1–4 (2026–2035).</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('analis.pelatihan-model') }}" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow">Pelatihan 12 Model</a>
            <a href="{{ route('analis.jalankan-prediksi') }}" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 text-xs font-bold">Jalankan Prediksi 2026–2035</a>
        </div>
    </div>

    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
        <strong>Aturan Domain:</strong> Dataset V1, V2, dan V3 tidak boleh dijumlahkan antar-dataset karena bersumber dari laporan dasar yang sama. Gunakan masing-masing dataset sebagai sudut pandang terpisah.
    </div>

    {{-- Status 3 Dataset --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
        @foreach ($datasetSummaries as $ds)
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="px-2 py-0.5 rounded bg-indigo-100 text-indigo-800 font-bold">{{ $ds['code'] }}</span>
                    <span class="font-mono text-slate-500">{{ $ds['version'] }}</span>
                </div>
                <div class="font-bold text-slate-900 text-sm">{{ $ds['label'] }}</div>
                <div class="grid grid-cols-2 gap-2 text-center pt-1">
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-extrabold text-slate-900">{{ number_format($ds['train_rows'], 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500">Train (70%)</div>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-50 border border-slate-200">
                        <div class="font-extrabold text-slate-900">{{ number_format($ds['test_rows'], 0, ',', '.') }}</div>
                        <div class="text-[10px] text-slate-500">Test (30%)</div>
                    </div>
                </div>
                <div class="flex justify-between text-[11px] text-slate-600 border-t border-slate-100 pt-2">
                    <span>Kasus: <strong>{{ number_format($ds['total_kasus'], 0, ',', '.') }}</strong></span>
                    <a href="{{ route('analis.eda-ts', ['dataset' => $ds['code']]) }}" class="text-indigo-600 font-semibold hover:underline">Eksplorasi &rarr;</a>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Ringkasan 12 Model Aktif --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h2 class="font-bold text-slate-900 text-sm">Status 12 Model Terlatih (3 Dataset &times; 2 Target &times; 2 Algoritma)</h2>
                <p class="text-[11px] text-slate-500">Metrik diukur pada data Test CSV terhadap Baseline Naive.</p>
            </div>
            <a href="{{ route('analis.evaluasi-model') }}" class="text-indigo-600 font-semibold hover:underline">Buka Evaluasi &amp; Registri &rarr;</a>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase text-slate-500">
                    <th class="p-3">Dataset</th>
                    <th class="p-3">Target</th>
                    <th class="p-3">Algoritma</th>
                    <th class="p-3 text-right">sMAPE Period (%)</th>
                    <th class="p-3 text-right">Baseline Naive (%)</th>
                    <th class="p-3 text-right">R&sup2;</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($models as $m)
                    <tr>
                        <td class="p-3 font-bold text-indigo-700">{{ $m->dataset_code }}</td>
                        <td class="p-3 font-mono">{{ $m->target_metric }} {!! $m->use_log1p ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">log1p</span>' : '' !!}</td>
                        <td class="p-3 font-semibold text-slate-800">{{ $m->jenis }}</td>
                        <td class="p-3 text-right font-mono font-bold">{{ number_format($m->smape, 2, ',', '.') }}%</td>
                        <td class="p-3 text-right font-mono text-slate-500">{{ number_format($m->naive_smape ?? 0, 2, ',', '.') }}%</td>
                        <td class="p-3 text-right font-mono">{{ number_format($m->r2, 2, ',', '.') }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[10px]">{{ $m->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Pintasan ke Hasil Proyeksi & Publikasi --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
        <a href="{{ route('analis.rekayasa-fitur') }}" class="bg-white p-4 rounded-2xl border border-slate-200 hover:border-indigo-400 shadow-sm">
            <div class="font-bold text-slate-900">Rekayasa Fitur</div>
            <p class="text-slate-500 mt-1">Katalog dimensi V1/V2/V3, fitur waktu &amp; transformasi log1p.</p>
        </a>
        <a href="{{ route('analis.prediksi-mingguan') }}" class="bg-white p-4 rounded-2xl border border-slate-200 hover:border-indigo-400 shadow-sm">
            <div class="font-bold text-slate-900">Prediksi Mingguan M1–M4</div>
            <p class="text-slate-500 mt-1">Januari–Desember dengan pemilih tahun 2026–2035.</p>
        </a>
        <a href="{{ route('analis.prediksi-tahunan') }}" class="bg-white p-4 rounded-2xl border border-slate-200 hover:border-indigo-400 shadow-sm">
            <div class="font-bold text-slate-900">Skenario Proyeksi 2026–2035</div>
            <p class="text-slate-500 mt-1">Proyeksi 5–10 tahun kasus &amp; kerugian LR vs RF.</p>
        </a>
        <a href="{{ route('analis.review-publikasi') }}" class="bg-white p-4 rounded-2xl border border-slate-200 hover:border-indigo-400 shadow-sm">
            <div class="font-bold text-slate-900">Publikasi Pimpinan</div>
            <p class="text-slate-500 mt-1">Status batch aktif: <strong>{{ $publishedBatch?->publication_status ?? 'Draft' }}</strong></p>
        </a>
    </div>
</div>
@endsection
