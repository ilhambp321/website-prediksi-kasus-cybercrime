@extends('layouts.analis')
@section('title', 'Pengujian TEST & Baseline Naive')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Evaluasi Out-of-Sample &bull; Cek Otomatis Nol-Overlap</span>
            <h1 class="text-2xl font-bold text-slate-900">Pengujian Data TEST (30%) vs Baseline Naive</h1>
            <p class="text-xs text-slate-500">Menampilkan metrik MAE, RMSE, sMAPE, R&sup2;, dan Bias pada data Testing, beserta pemeriksaan otomatis bahwa tidak ada baris tumpang tindih antara Train &amp; Test.</p>
        </div>
        <form method="POST" action="{{ route('analis.pengujian-test.run') }}" class="flex gap-2">
            @csrf
            <select name="split_mode" class="px-3 py-2 border border-slate-300 rounded-xl text-xs font-semibold bg-white">
                <option value="csv">Uji pada Split CSV Bawaan</option>
                <option value="chronological">Uji pada Split Kronologis</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow">
                Jalankan Ulang Evaluasi &amp; Cek Overlap
            </button>
        </form>
    </div>

    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
        <div><strong>Catatan Metodologis Split CSV:</strong> Berkas training &amp; testing bawaan dibagi <strong>secara acak per minggu</strong>, sehingga skor TEST bawaan mengukur kemampuan generalisasi antar-kombinasi minggu pada periode 2023–2025, bukan ukuran murni kemampuan peramalan masa depan (<em>temporal forecasting</em>).</div>
        <div><strong>Perilaku Algoritma Target Kerugian (log1p):</strong> Target <code>Jumlah_Kerugian_Rp</code> memiliki sebaran sangat miring dan bernilai besar sehingga sMAPE pada level agregat mingguan dapat berbeda jauh dibanding target <code>Total_Kasus</code>.</div>
    </div>

    {{-- Filter Dataset --}}
    <div class="flex flex-wrap gap-2 text-xs">
        @foreach (['Semua', 'V1', 'V2', 'V3'] as $c)
            <a href="{{ route('analis.pengujian-test', ['dataset' => $c]) }}"
               class="px-3.5 py-1.5 rounded-lg border font-bold {{ $datasetCode === $c ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-200' }}">
                {{ $c === 'Semua' ? 'Semua Dataset (12 Model)' : $c }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-900 text-white text-[11px] uppercase">
                    <th class="p-3">Model</th>
                    <th class="p-3">Dataset &amp; Target</th>
                    <th class="p-3 text-center">Overlap Train/Test</th>
                    <th class="p-3 text-right">MAE (TEST)</th>
                    <th class="p-3 text-right">RMSE (TEST)</th>
                    <th class="p-3 text-right">sMAPE (%)</th>
                    <th class="p-3 text-right">Naive sMAPE (%)</th>
                    <th class="p-3 text-right">R&sup2;</th>
                    <th class="p-3 text-right">Bias (%)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($models as $m)
                    @php
                        $tm = $m->training_metrics_json['test_period_level'] ?? [];
                        $nm = $m->training_metrics_json['naive_period_level'] ?? [];
                        $beats = $m->training_metrics_json['beats_naive'] ?? false;
                    @endphp
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3">
                            <div class="font-mono font-bold text-indigo-700">{{ $m->kode }}</div>
                            <div class="text-[11px] text-slate-500">{{ $m->jenis }}</div>
                        </td>
                        <td class="p-3">
                            <span class="font-bold">{{ $m->dataset_code }}</span> &bull; <code>{{ $m->target_metric }}</code>
                        </td>
                        <td class="p-3 text-center">
                            <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ ($m->overlap_count ?? 0) === 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $m->overlap_count ?? 0 }} Overlap
                            </span>
                        </td>
                        <td class="p-3 text-right font-mono">{{ number_format($tm['mae'] ?? $m->mae, 2, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono">{{ number_format($tm['rmse'] ?? $m->rmse, 2, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono font-bold {{ $beats ? 'text-emerald-700' : 'text-amber-700' }}">{{ number_format($tm['smape'] ?? $m->smape, 2, ',', '.') }}%</td>
                        <td class="p-3 text-right font-mono text-slate-500">{{ number_format($nm['smape'] ?? ($m->naive_smape ?? 0), 2, ',', '.') }}%</td>
                        <td class="p-3 text-right font-mono">{{ number_format($tm['r2'] ?? $m->r2, 2, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono">{{ number_format($tm['bias'] ?? $m->bias, 2, ',', '.') }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
