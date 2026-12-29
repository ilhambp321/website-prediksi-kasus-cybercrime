@extends('layouts.pimpinan')
@section('title', 'Hasil Pengujian & Metrik Model pada Data Testing (FT-P-17)')

@section('content')
<div class="space-y-6" x-data="{ showDef: false }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-bold">FT-P-17</span>
                <span class="px-2 py-0.5 text-[11px] font-bold rounded bg-slate-900 text-white">EVALUASI OUT-OF-SAMPLE (READ-ONLY)</span>
                <span class="text-xs text-slate-500">Kemampuan Model pada Data Testing (Menguji), Terpisah dari Forecast Masa Depan</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Hasil Pengujian dan Metrik Model pada Data Testing</h1>
            <p class="text-xs text-slate-600 mt-0.5">
                Menyajikan evaluasi objektif Linear Regression &amp; Random Forest pada periode penahanan historis (TEST), bukan ramalan masa depan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <button type="button" @click="showDef = !showDef"
                    class="px-3.5 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 font-bold text-slate-700">
                Definisi Metrik &amp; Catatan N/A
            </button>
            <a href="{{ route('pimpinan.catatan', ['konteks' => 'Evaluasi TEST ' . $selectedSplitId . ' (FT-P-17)']) }}"
               class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">
                Tanya Analis (FT-P-13)
            </a>
        </div>
    </div>

    {{-- Definisi Metrik Panel (Collapsible) --}}
    <div x-show="showDef" x-cloak class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-xs text-blue-950 grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-3 bg-white rounded-xl border border-blue-100">
            <strong>MAE (Mean Absolute Error)</strong>
            <p class="text-slate-600 mt-1">Rata-rata selisih absolut jumlah kasus prediksi vs aktual pada Data Testing. Satuan: <em>kasus/periode</em>.</p>
        </div>
        <div class="p-3 bg-white rounded-xl border border-blue-100">
            <strong>RMSE (Root Mean Squared Error)</strong>
            <p class="text-slate-600 mt-1">Akar rata-rata kuadrat galat; lebih sensitif terhadap lonjakan error besar pada periode puncak. Satuan: <em>kasus/periode</em>.</p>
        </div>
        <div class="p-3 bg-white rounded-xl border border-blue-100">
            <strong>sMAPE (%)</strong>
            <p class="text-slate-600 mt-1">Persentase error simetris (0&ndash;200%), tetap terdefinisi walau ada nilai aktual kecil (target kebijakan &le; 20%).</p>
        </div>
        <div class="p-3 bg-white rounded-xl border border-blue-100">
            <strong>R&sup2; &amp; Gerbang Baseline Naive</strong>
            <p class="text-slate-600 mt-1">Setiap model wajib dibandingkan dengan <strong>Baseline Naive (nilai t-1)</strong>. Model dengan sMAPE lebih buruk dari Naive atau R&sup2; negatif tidak layak diberi lampu HIJAU.</p>
        </div>
    </div>

    {{-- Pemilih Split / Manifest Evaluasi (Read-Only) --}}
    <form method="GET" action="{{ route('pimpinan.hasil-pengujian') }}"
          class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-4 text-xs shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <label class="font-bold text-slate-700">Pilih Manifest Split Evaluasi:</label>
            <select name="split_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-xl font-bold bg-slate-50">
                @foreach ($splitIds as $sid)
                    <option value="{{ $sid }}" @selected($selectedSplitId === $sid)>{{ $sid }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600">
            <span>Target: <strong class="text-slate-900">{{ $selectedSplit?->target ?? 'case_count (Tanggal_Lapor)' }}</strong></span>
            <span>&bull;</span>
            <span>Granularitas: <strong class="text-slate-900">{{ $selectedSplit?->granularitas ?? 'Bulanan' }}</strong></span>
            <span>&bull;</span>
            <span>Rentang TEST: <strong class="font-mono text-amber-800">{{ $selectedSplit?->test_start?->format('d M Y') }} &ndash; {{ $selectedSplit?->test_end?->format('d M Y') }} ({{ $selectedSplit?->n_test ?? 0 }} obs)</strong></span>
            <span>&bull;</span>
            <span>Dataset: <strong class="font-mono text-slate-900">{{ $selectedSplit?->dataset_clean_version ?? $activeDataset?->versi }}</strong></span>
        </div>
    </form>

    @if (!empty($allBatchItems) && $allBatchItems->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
            <div class="p-4 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-sm text-slate-900">Evaluasi Gerbang Kelayakan 4 Konfigurasi Model (Tanpa Angka Forecast Diblokir)</h2>
                    <p class="text-[11px] text-slate-500">Hanya model dengan status <strong>Lolos</strong> (Lolos Baseline Naive &amp; sMAPE TEST &le; 20%) yang diizinkan terbit ke tampilan prediksi Pimpinan.</p>
                </div>
            </div>
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-900 text-white uppercase text-[11px]">
                    <tr>
                        <th class="p-3">Konfigurasi</th>
                        <th class="p-3 text-right">sMAPE TEST</th>
                        <th class="p-3 text-right">Baseline Naive</th>
                        <th class="p-3 text-right">MAE / RMSE / R&sup2; TEST</th>
                        <th class="p-3">Status Gerbang</th>
                        <th class="p-3">Keterangan / Alasan Penolakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($allBatchItems as $bi)
                        @php $bm = $bi->eval_metrics_json ?? []; @endphp
                        <tr>
                            <td class="p-3 font-bold text-slate-900">{{ $bi->algorithm }} &mdash; {{ $bi->granularity }} <span class="block text-[10px] font-mono text-slate-500">{{ $bi->config_code }}</span></td>
                            <td class="p-3 text-right font-mono font-bold">{{ $bi->smape_test ?? ($bm['test_smape'] ?? '-') }}%</td>
                            <td class="p-3 text-right font-mono">{{ $bm['baseline_naive_smape'] ?? '-' }}% ({{ $bi->lolos_baseline_naive ? 'Lolos' : 'Kalah' }})</td>
                            <td class="p-3 text-right font-mono">{{ $bm['test_mae'] ?? '-' }} / {{ $bm['test_rmse'] ?? '-' }} / {{ $bm['test_r2'] ?? '-' }}</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $bi->boleh_publikasi ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $bi->boleh_publikasi ? 'Lolos' : 'Diblokir' }}
                                </span>
                            </td>
                            <td class="p-3 text-[11px] {{ $bi->boleh_publikasi ? 'text-emerald-700 font-semibold' : 'text-rose-700' }}">
                                {{ $bi->boleh_publikasi ? 'Memenuhi syarat kelayakan (tampil di prediksi Pimpinan).' : implode('; ', $bi->alasan_penolakan ?? ['Tidak memenuhi syarat']) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if (!$hasValidTestForSplit)
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-xs text-rose-950 font-semibold">
            Peringatan: Belum ada pengujian valid pada <strong>Data Testing (menguji)</strong> untuk manifest <strong>{{ $selectedSplitId }}</strong>.
            Status: <strong>Belum diuji pada data testing</strong> &mdash; model tidak boleh dinyatakan andal atau terbaik.
        </div>
    @elseif (!$sameTestSplit)
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-xs text-amber-950">
            <strong>Peringatan Komparasi:</strong> Linear Regression dan Random Forest belum diuji pada <code>split_id</code> TEST yang identik. Bandingkan secara hati-hati!
        </div>
    @else
        <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-950 flex flex-wrap items-center justify-between gap-2">
            <span>
                <strong>Komparasi Adil (Setara):</strong> Kedua model (Linear Regression &amp; Random Forest) dievaluasi pada manifest
                <code class="font-bold">{{ $selectedSplitId }}</code>, target <strong>{{ $selectedSplit?->target }}</strong>, dan {{ $selectedSplit?->n_test ?? 8 }} periode Data Testing yang sama.
            </span>
            <span class="px-2 py-0.5 rounded bg-emerald-700 text-white font-bold text-[10px]">UJI SETARA</span>
        </div>
    @endif

    {{-- Panel Perbandingan LR vs RF (Metrik TEST & TRAIN vs TEST) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 text-xs">
        @foreach ([['title' => 'Random Forest Regressor', 'exp' => $rfExp, 'accent' => 'blue'], ['title' => 'Linear Regression (Pembanding)', 'exp' => $lrExp, 'accent' => 'emerald']] as $card)
            @php
                $exp = $card['exp'];
                $isTested = $exp && $exp->test_smape !== null;
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $card['accent'] === 'blue' ? 'bg-blue-100 text-blue-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $card['title'] }}
                        </span>
                        <h2 class="text-base font-bold text-slate-900 mt-1">
                            {{ $exp?->experiment_id ?? 'Belum Ada' }} &bull; Versi {{ $exp?->versi ?? '-' }}
                        </h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Split: <span class="font-mono font-bold">{{ $exp?->split_id ?? $selectedSplitId }}</span> &bull;
                            Jumlah TEST: <strong>{{ $selectedSplit?->n_test ?? 0 }} observasi</strong> &bull;
                            Dievaluasi: {{ $exp?->waktu_eksperimen ?? '-' }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full font-bold text-[11px] {{ $isTested ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $isTested ? 'TELAH DIUJI (TEST)' : 'Belum diuji pada data testing' }}
                    </span>
                </div>

                {{-- 4 Metrik Regresi TEST Wajib (MAE, RMSE, sMAPE, R²) --}}
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] text-slate-500 uppercase font-bold">TEST MAE</div>
                        <div class="text-base font-extrabold font-mono text-slate-900 mt-0.5">
                            {{ $isTested && $exp->test_mae !== null ? number_format((float) $exp->test_mae, 2, ',', '.') : 'Belum diuji' }}
                        </div>
                        <div class="text-[10px] text-slate-400">kasus/periode</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] text-slate-500 uppercase font-bold">TEST RMSE</div>
                        <div class="text-base font-extrabold font-mono text-slate-900 mt-0.5">
                            {{ $isTested && $exp->test_rmse !== null ? number_format((float) $exp->test_rmse, 2, ',', '.') : 'Belum diuji' }}
                        </div>
                        <div class="text-[10px] text-slate-400">kasus/periode</div>
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50 border border-blue-200">
                        <div class="text-[10px] text-blue-700 uppercase font-bold">TEST sMAPE</div>
                        <div class="text-base font-extrabold font-mono text-blue-900 mt-0.5">
                            {{ $isTested ? number_format((float) $exp->test_smape, 2, ',', '.') . '%' : 'Belum diuji' }}
                        </div>
                        <div class="text-[10px] text-blue-600">Target &le; 20%</div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] text-slate-500 uppercase font-bold">TEST R&sup2;</div>
                        <div class="text-base font-extrabold font-mono text-slate-900 mt-0.5">
                            {{ $isTested && $exp->test_r2 !== null ? number_format((float) $exp->test_r2, 2, ',', '.') : 'N/A' }}
                        </div>
                        <div class="text-[10px] text-slate-400">{{ $exp?->test_r2 === null ? 'Varians 0 / sampel kecil' : 'Koefisien determinasi' }}</div>
                    </div>
                </div>

                {{-- Generalisasi TRAIN vs TEST --}}
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-700">Perbandingan TRAIN vs TEST (Generalisasi):</span>
                        <span class="font-mono ml-1">
                            TRAIN sMAPE {{ $exp?->train_smape !== null ? number_format((float) $exp->train_smape, 2, ',', '.') . '%' : '-' }}
                            &rarr;
                            TEST sMAPE {{ $isTested ? number_format((float) $exp->test_smape, 2, ',', '.') . '%' : '-' }}
                        </span>
                    </div>
                    <span class="px-2 py-0.5 rounded font-bold {{ ($exp?->overfitting_level === 'Rendah') ? 'bg-emerald-100 text-emerald-800' : (($exp?->overfitting_level === 'Tinggi') ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                        Gap: {{ $exp?->gap_smape ?? '-' }} ({{ $exp?->overfitting_level ?? 'Belum Diuji' }})
                    </span>
                </div>

                <div class="text-[11px] text-slate-600 space-y-1">
                    <div><strong>Ringkasan Konfigurasi (Disederhanakan):</strong> <span class="font-mono">{{ $exp?->parameter_summary ?? '-' }}</span></div>
                    <div><strong>Catatan Keterbatasan:</strong> {{ $exp?->keterbatasan ?? 'Metrik TEST mengukur kinerja historis dan bukan jaminan akurasi masa depan.' }}</div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Grafik Aktual vs Prediksi TEST (DIBEDAKAN DARI FORECAST MASA DEPAN) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-3"
         x-data="pimpinanTestEvalChart({{ json_encode($testSeries) }})"
         x-init="init()">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900 font-bold text-[10px]">PERIODE UJI HISTORIS (DATA TESTING)</span>
                <h3 class="font-bold text-sm text-slate-900 mt-1">
                    Grafik Aktual vs Prediksi pada Data Testing (Menguji) &mdash; {{ $selectedSplitId }}
                </h3>
                <p class="text-slate-500">
                    Seluruh titik di bawah adalah periode historis penahanan ({{ $selectedSplit?->n_test ?? 8 }} periode TEST). Prediksi Masa Depan (forecast) disajikan terpisah di FT-P-02.
                </p>
            </div>
            <div class="text-right font-mono text-[11px] text-slate-500">
                Satuan: Kasus / Bulan<br>
                Sumber: {{ $selectedSplit?->dataset_clean_version ?? $activeDataset?->versi }}
            </div>
        </div>
        <div class="relative w-full h-72">
            <canvas x-ref="testCanvas"></canvas>
        </div>
    </div>

    {{-- Peringatan Khusus Periode Error Tinggi / Aktual Nol --}}
    @if ($highErrorPeriods->isNotEmpty() || $zeroActualPeriods->isNotEmpty())
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-950 space-y-1">
            @if ($highErrorPeriods->isNotEmpty())
                <div><strong>Sorotan Periode Error Tinggi (&gt; 10%):</strong> {{ $highErrorPeriods->implode(', ') }}.</div>
            @endif
            @if ($zeroActualPeriods->isNotEmpty())
                <div><strong>Periode Aktual Nol:</strong> {{ $zeroActualPeriods->implode(', ') }} (dapat memengaruhi interpretasi metrik persentase).</div>
            @endif
        </div>
    @endif

    {{-- Tabel Ringkas Per Periode TEST (Tanpa Baris Individual / ID_Laporan) --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-sm text-slate-900">Tabel Ringkas Per Periode Data Testing (Tanpa Baris Individual)</h3>
                <p class="text-slate-500">Nilai agregat per bulan selama rentang Data Testing beserta residual (Prediksi &minus; Aktual).</p>
            </div>
            <span class="px-2.5 py-1 rounded bg-slate-100 text-slate-700 font-semibold">Agregat Bulanan Resmi</span>
        </div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-900 text-white uppercase text-[11px]">
                <tr>
                    <th class="p-3">Periode (TEST)</th>
                    <th class="p-3 text-right">Aktual Agregat</th>
                    <th class="p-3 text-right">Prediksi RF</th>
                    <th class="p-3 text-right">Residual RF</th>
                    <th class="p-3 text-right">sMAPE RF</th>
                    <th class="p-3 text-right">Prediksi LR</th>
                    <th class="p-3 text-right">Residual LR</th>
                    <th class="p-3 text-right">sMAPE LR</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-mono">
                @forelse ($testSeries as $row)
                    <tr class="hover:bg-slate-50">
                        <td class="p-3 font-sans font-bold text-slate-900">{{ $row['periode'] }}</td>
                        <td class="p-3 text-right font-bold">{{ $row['aktual'] !== null ? number_format($row['aktual'], 0, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right text-blue-700 font-bold">{{ $row['rf_pred'] !== null ? number_format($row['rf_pred'], 0, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right {{ ($row['rf_err'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $row['rf_err'] !== null ? (($row['rf_err'] >= 0 ? '+' : '') . $row['rf_err']) : '-' }}
                        </td>
                        <td class="p-3 text-right">{{ $row['rf_smape'] !== null ? number_format($row['rf_smape'], 2, ',', '.') . '%' : '-' }}</td>
                        <td class="p-3 text-right text-emerald-700 font-bold">{{ $row['lr_pred'] !== null ? number_format($row['lr_pred'], 0, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right {{ ($row['lr_err'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                            {{ $row['lr_err'] !== null ? (($row['lr_err'] >= 0 ? '+' : '') . $row['lr_err']) : '-' }}
                        </td>
                        <td class="p-3 text-right">{{ $row['lr_smape'] !== null ? number_format($row['lr_smape'], 2, ',', '.') . '%' : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-6 text-center font-sans text-slate-400">Belum ada ringkasan per periode Data Testing untuk manifest ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
function pimpinanTestEvalChart(rawSeries) {
    const series = JSON.parse(JSON.stringify(rawSeries || []));
    let chart = null;
    return {
        init() {
            const boot = () => {
                if (!window.Chart) { setTimeout(boot, 60); return; }
                const canvas = this.$refs.testCanvas;
                if (!canvas) return;
                if (chart) chart.destroy();
                chart = new window.Chart(canvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: series.map(r => r.periode),
                        datasets: [
                            { label: 'Aktual Historis (TEST)', data: series.map(r => r.aktual), borderColor: '#0f172a', backgroundColor: 'rgba(15,23,42,0.08)', borderWidth: 3, tension: 0.25 },
                            { label: 'Prediksi Uji RF (TEST)', data: series.map(r => r.rf_pred), borderColor: '#1d4ed8', borderWidth: 2, tension: 0.25 },
                            { label: 'Prediksi Uji LR (TEST)', data: series.map(r => r.lr_pred), borderColor: '#059669', borderDash: [5,4], borderWidth: 2, tension: 0.25 }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'bottom' } },
                        scales: {
                            y: { title: { display: true, text: 'Jumlah Kasus (Laporan)' } },
                            x: { title: { display: true, text: 'Periode Data Testing (Menguji)' } }
                        }
                    }
                });
            };
            this.$nextTick(boot);
        }
    };
}
</script>
@endpush
@endsection
