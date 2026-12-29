@extends('layouts.analis')
@section('title', 'Rekonsiliasi & Interval Ketidakpastian (4.17 & 4.18)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Rekonsiliasi &amp; Ketidakpastian &bull; Bagian 4.17 &amp; 4.18</span>
            <h1 class="text-2xl font-bold text-slate-900">Rekonsiliasi Mingguan &rarr; Bulanan &amp; Validasi Interval</h1>
            <p class="text-xs text-slate-500">Rekonsiliasi dilakukan pada Mingguan ke Bulanan (untuk minggu lintas bulan menurut hari terbanyak / ISO week) tanpa menimpa hasil mentah model. Tahunan menggunakan Skenario Proyeksi terpisah.</p>
        </div>
    </div>

    @if ($selectedBatch)
        @php $rec = $selectedBatch->reconciliation; @endphp
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-wrap items-center justify-between gap-4 text-xs">
            <div class="space-y-1">
                <div class="font-bold text-slate-900 text-sm">
                    Batch: <span class="font-mono text-indigo-700">{{ $selectedBatch->batch_id }}</span> &bull;
                    Reconciliation ID: <span class="font-mono text-emerald-700">{{ $rec?->reconciliation_id ?? '-' }}</span>
                </div>
                <div class="text-slate-500">
                    Metode: <strong>{{ $rec?->method ?? '-' }}</strong> ({{ $rec?->version ?? 'REC-v1.0' }}) &bull;
                    Konsistensi Hierarkis: <strong class="text-emerald-700">{{ $rec?->is_consistent ? 'KONSISTEN' : 'PERLU REKONSILIASI' }}</strong>
                </div>
            </div>
            <form method="POST" action="{{ route('analis.rekonsiliasi-prediksi.run', $selectedBatch) }}" class="flex flex-wrap items-center gap-2">
                @csrf
                <select name="method" class="px-3 py-2 border border-slate-300 rounded-xl font-semibold">
                    <option value="Top-Down Proportional Scaling">Top-Down Proportional Scaling</option>
                    <option value="Bottom-Up Aggregation">Bottom-Up Aggregation</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold">Jalankan Ulang Rekonsiliasi</button>
            </form>
        </div>

        {{-- Tabel Sebelum vs Sesudah Rekonsiliasi (Mingguan -> Bulanan) --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
            <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">
                Perbandingan Sebelum &amp; Sesudah Rekonsiliasi (Jumlah Mingguan vs Total Model Bulanan &mdash; Nilai Mentah Dipertahankan)
            </div>
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-900 text-white uppercase text-[11px]">
                    <tr>
                        <th class="p-3">Bulan</th>
                        <th class="p-3 text-right">Sum Mingguan Mentah (LR)</th>
                        <th class="p-3 text-right">Model Bulanan Mentah (LR)</th>
                        <th class="p-3 text-right">Mingguan Terkonsiliasi (LR)</th>
                        <th class="p-3 text-right">Sum Mingguan Mentah (RF)</th>
                        <th class="p-3 text-right">Model Bulanan Mentah (RF)</th>
                        <th class="p-3 text-right">Mingguan Terkonsiliasi (RF)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-mono">
                    @foreach ($rec?->before_after_json['monthly_comparison'] ?? [] as $row)
                        <tr>
                            <td class="p-3 font-sans font-bold text-slate-900">{{ $row['bulan'] }}</td>
                            <td class="p-3 text-right text-slate-500">{{ number_format($row['weekly_sum_raw_lr'], 0, ',', '.') }}</td>
                            <td class="p-3 text-right">{{ number_format($row['monthly_model_raw_lr'], 0, ',', '.') }}</td>
                            <td class="p-3 text-right font-bold text-emerald-700">{{ number_format($row['weekly_sum_reconciled_lr'], 0, ',', '.') }}</td>
                            <td class="p-3 text-right text-slate-500">{{ number_format($row['weekly_sum_raw_rf'], 0, ',', '.') }}</td>
                            <td class="p-3 text-right">{{ number_format($row['monthly_model_raw_rf'], 0, ',', '.') }}</td>
                            <td class="p-3 text-right font-bold text-indigo-700">{{ number_format($row['weekly_sum_reconciled_rf'], 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Bagian 4.18: Status Validasi Interval Ketidakpastian per Granularitas --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
            <h2 class="font-bold text-sm text-slate-900">Validasi Interval Ketidakpastian (Bagian 4.18)</h2>
            <p class="text-slate-600">Batas bawah dan batas atas hanya ditampilkan sebagai interval ketidakpastian statistik bila metode estimasinya tersedia dan tervalidasi. Ketidakpastian meningkat pada horizon yang lebih jauh.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($selectedBatch->items->filter(fn ($i) => in_array($i->config_code, ['LR_WEEKLY', 'RF_WEEKLY', 'LR_MONTHLY', 'RF_MONTHLY'], true))->unique('granularity') as $gItem)
                    <div class="p-4 rounded-xl border {{ $gItem->uncertainty_validated ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-950' }}">
                        <div class="font-bold text-sm">{{ $gItem->granularity }}</div>
                        <div class="mt-1 font-semibold">Status: {{ $gItem->uncertainty_validated ? 'Tervalidasi (95% Empirical Residual CI)' : 'Tidak Tersedia (Belum Tervalidasi Statistik)' }}</div>
                        <div class="text-[11px] mt-1">{{ $gItem->uncertainty_method }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
