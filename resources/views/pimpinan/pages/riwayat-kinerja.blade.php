@extends('layouts.pimpinan')
@section('title', 'Riwayat & Perbandingan Kinerja Model Antarversi (FT-P-18)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="px-2 py-0.5 text-[11px] font-mono bg-blue-100 text-blue-800 rounded font-bold">FT-P-18</span>
                <span class="px-2 py-0.5 text-[11px] font-bold rounded bg-slate-900 text-white">JEJAK AUDIT VERSI (READ-ONLY)</span>
                <span class="text-xs text-slate-500">Perbandingan Kinerja Antarversi Dataset, Split, Algoritma, dan Publikasi</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Riwayat dan Perbandingan Kinerja Model</h1>
            <p class="text-xs text-slate-600 mt-0.5">
                Menelusuri perubahan performa uji TEST antarversi model dan status publikasi resmi (tidak dapat diedit atau dihapus).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <a href="{{ route('pimpinan.riwayat-kinerja.export') }}"
               class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold shadow-sm">
                Unduh Ringkasan Kinerja (CSV)
            </a>
            <a href="{{ route('pimpinan.catatan', ['konteks' => 'Perbandingan Kinerja Antarversi (FT-P-18)']) }}"
               class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white font-bold">
                Kirim Arahan Evaluasi (FT-P-13)
            </a>
        </div>
    </div>

    @if (!empty($allBatchItems) && $allBatchItems->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
            <div class="p-4 border-b border-slate-200 bg-slate-50">
                <h2 class="font-bold text-sm text-slate-900">Evaluasi Gerbang Kelayakan 4 Konfigurasi Model (Tanpa Angka Forecast)</h2>
                <p class="text-[11px] text-slate-500">Status kelayakan dihitung per konfigurasi: wajib Lolos Baseline Naive &amp; sMAPE TEST &le; 20%.</p>
            </div>
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-900 text-white uppercase text-[11px]">
                    <tr>
                        <th class="p-3">Konfigurasi</th>
                        <th class="p-3 text-right">sMAPE TEST</th>
                        <th class="p-3 text-right">Baseline Naive</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Alasan Gerbang</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($allBatchItems as $bi)
                        @php $bm = $bi->eval_metrics_json ?? []; @endphp
                        <tr>
                            <td class="p-3 font-bold">{{ $bi->algorithm }} ({{ $bi->granularity }})</td>
                            <td class="p-3 text-right font-mono">{{ $bi->smape_test ?? ($bm['test_smape'] ?? '-') }}%</td>
                            <td class="p-3 text-right font-mono">{{ $bm['baseline_naive_smape'] ?? '-' }}%</td>
                            <td class="p-3">
                                <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $bi->boleh_publikasi ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ $bi->boleh_publikasi ? 'Lolos' : 'Diblokir' }}
                                </span>
                            </td>
                            <td class="p-3 text-[11px]">{{ $bi->boleh_publikasi ? 'Boleh dipublikasikan' : implode('; ', $bi->alasan_penolakan ?? []) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- Pemilih Dua Versi untuk Dibandingkan --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-4 text-xs">
        <form method="GET" action="{{ route('pimpinan.riwayat-kinerja') }}" class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Bandingkan Dua Versi Model / Eksperimen Resmi</h2>
                <p class="text-slate-500">Perbandingan hanya setara bila target, granularitas, dan periode TEST sama.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select name="exp_a" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-xl font-bold bg-slate-50">
                    @foreach ($versions as $v)
                        <option value="{{ $v->experiment_id }}" @selected($expA?->experiment_id === $v->experiment_id)>
                            {{ $v->experiment_id }} &mdash; {{ $v->algoritma }} ({{ $v->versi }}) [{{ $v->split_id }}]
                        </option>
                    @endforeach
                </select>
                <span class="font-bold text-slate-400">VS</span>
                <select name="exp_b" onchange="this.form.submit()" class="p-2 border border-slate-300 rounded-xl font-bold bg-slate-50">
                    @foreach ($versions as $v)
                        <option value="{{ $v->experiment_id }}" @selected($expB?->experiment_id === $v->experiment_id)>
                            {{ $v->experiment_id }} &mdash; {{ $v->algoritma }} ({{ $v->versi }}) [{{ $v->split_id }}]
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        @if (!$comparable)
            <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 font-semibold">
                Peringatan Komparasi Lintas Publikasi: Target, granularitas, atau rentang Data Testing (<code>split_id</code>) kedua versi berbeda
                ({{ $expA?->split_id }} vs {{ $expB?->split_id }}). Perubahan sumber/periode memengaruhi skor &mdash; jangan klaim salah satu lebih akurat secara mutlak!
            </div>
        @else
            <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950">
                <strong>Periode TEST Sebanding:</strong> Kedua versi menggunakan <code>split_id</code> <strong class="font-mono">{{ $expA?->split_id }}</strong>,
                target <strong>{{ $expA?->target }}</strong>, dan granularitas <strong>{{ $expA?->datasetSplit?->granularitas }}</strong> yang sama.
            </div>
        @endif

        @if ($expA && $expB)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ([$expA, $expB] as $idx => $item)
                    @php $sp = $item->datasetSplit; @endphp
                    <div class="p-4 rounded-2xl border space-y-2.5 {{ $idx === 0 ? 'bg-blue-50/40 border-blue-200' : 'bg-slate-50 border-slate-200' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-extrabold text-sm text-slate-900">{{ $item->experiment_id }} &bull; {{ $item->versi }}</span>
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $item->status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'RETIRED' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ $item->status === 'ACTIVE' ? 'AKTIF' : ($item->status === 'RETIRED' ? 'DIGANTIKAN' : $item->status) }}
                            </span>
                        </div>
                        <div class="font-bold text-slate-800">{{ $item->algoritma }}</div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                            <div class="p-2 bg-white rounded-xl border border-slate-200">
                                <div class="text-[10px] text-slate-400">TEST MAE</div>
                                <div class="font-mono font-bold">{{ $item->test_mae !== null ? number_format((float) $item->test_mae, 2, ',', '.') : 'Belum diuji' }}</div>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-slate-200">
                                <div class="text-[10px] text-slate-400">TEST RMSE</div>
                                <div class="font-mono font-bold">{{ $item->test_rmse !== null ? number_format((float) $item->test_rmse, 2, ',', '.') : 'Belum diuji' }}</div>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-slate-200">
                                <div class="text-[10px] text-slate-400">TEST sMAPE</div>
                                <div class="font-mono font-bold text-blue-700">{{ $item->test_smape !== null ? number_format((float) $item->test_smape, 2, ',', '.') . '%' : 'Belum diuji' }}</div>
                            </div>
                            <div class="p-2 bg-white rounded-xl border border-slate-200">
                                <div class="text-[10px] text-slate-400">TEST R&sup2;</div>
                                <div class="font-mono font-bold">{{ $item->test_r2 !== null ? number_format((float) $item->test_r2, 2, ',', '.') : 'N/A' }}</div>
                            </div>
                        </div>
                        <div class="text-[11px] text-slate-600 space-y-1">
                            <div><strong>Split &amp; Data:</strong> <span class="font-mono">{{ $item->split_id }}</span> ({{ $sp?->split_ratio ?? '70:30' }}, {{ $sp?->n_train ?? 16 }} TRAIN / {{ $sp?->n_test ?? 8 }} TEST) &bull; {{ $sp?->dataset_clean_version ?? '-' }}</div>
                            <div><strong>Fitur:</strong> {{ $item->fitur_summary }}</div>
                            <div><strong>Catatan Analis:</strong> {{ $item->alasan_rekomendasi }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Grafik Tren Metrik Antarversi (MAE / RMSE / sMAPE) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm text-xs space-y-3"
         x-data="pimpinanPerfTrendChart({{ json_encode($trendPayload) }})"
         x-init="init()">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-sm text-slate-900">Grafik Tren Kinerja Uji TEST Antarversi (MAE, RMSE, sMAPE)</h3>
                <p class="text-slate-500">Catatan: Perubahan sumber data, jumlah fitur, atau periode TEST antarversi memengaruhi perbandingan nilai metrik.</p>
            </div>
            <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                <button type="button" @click="setMetric('test_smape')" :class="metric === 'test_smape' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600'" class="px-2.5 py-1 rounded-lg font-bold">TEST sMAPE (%)</button>
                <button type="button" @click="setMetric('test_mae')" :class="metric === 'test_mae' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600'" class="px-2.5 py-1 rounded-lg font-bold">TEST MAE</button>
                <button type="button" @click="setMetric('test_rmse')" :class="metric === 'test_rmse' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600'" class="px-2.5 py-1 rounded-lg font-bold">TEST RMSE</button>
            </div>
        </div>
        <div class="relative w-full h-64">
            <canvas x-ref="trendCanvas"></canvas>
        </div>
    </div>

    {{-- Tabel Lengkap Riwayat Versi Evaluasi --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200">
            <h3 class="font-bold text-sm text-slate-900">Daftar Riwayat Versi Dataset, Split, Algoritma &amp; Metrik TEST (Read-Only)</h3>
        </div>
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-900 text-white uppercase text-[11px]">
                <tr>
                    <th class="p-3">ID / Versi</th>
                    <th class="p-3">Dataset / Split</th>
                    <th class="p-3">Rentang TEST</th>
                    <th class="p-3">Algoritma</th>
                    <th class="p-3 text-right">MAE</th>
                    <th class="p-3 text-right">RMSE</th>
                    <th class="p-3 text-right">sMAPE</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Alasan Perubahan / Catatan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($versions as $v)
                    @php $sp = $v->datasetSplit; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="p-3 font-mono font-bold text-slate-900">{{ $v->experiment_id }}<span class="block text-[10px] text-slate-400">{{ $v->versi }}</span></td>
                        <td class="p-3 font-mono">{{ $v->split_id }}<span class="block text-[10px] text-slate-500">{{ $sp?->split_ratio ?? '70:30' }} &bull; {{ $sp?->dataset_clean_version ?? '-' }}</span></td>
                        <td class="p-3 font-mono text-[11px]">{{ $sp?->test_start?->format('M Y') }} &ndash; {{ $sp?->test_end?->format('M Y') }}</td>
                        <td class="p-3 font-semibold">{{ $v->algoritma }}</td>
                        <td class="p-3 text-right font-mono">{{ $v->test_mae !== null ? number_format((float) $v->test_mae, 2, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right font-mono">{{ $v->test_rmse !== null ? number_format((float) $v->test_rmse, 2, ',', '.') : '-' }}</td>
                        <td class="p-3 text-right font-mono font-bold text-blue-700">{{ $v->test_smape !== null ? number_format((float) $v->test_smape, 2, ',', '.') . '%' : '-' }}</td>
                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $v->status === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : ($v->status === 'RETIRED' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800') }}">
                                {{ $v->status === 'ACTIVE' ? 'AKTIF' : ($v->status === 'RETIRED' ? 'DIGANTIKAN' : $v->status) }}
                            </span>
                        </td>
                        <td class="p-3 text-slate-600 max-w-xs">{{ $v->alasan_rekomendasi }}<span class="block text-[10px] text-slate-400 mt-0.5">{{ $v->waktu_eksperimen }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Jejak Publikasi Resmi (DIPUBLIKASI & DITARIK) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm space-y-3 text-xs">
        <h3 class="font-bold text-sm text-slate-900">Status Publikasi Terkait (DIPUBLIKASI &amp; DITARIK)</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            @foreach ($publications as $pub)
                <div class="p-3.5 rounded-xl border {{ $pub->status === 'DITARIK' ? 'bg-rose-50 border-rose-200' : 'bg-emerald-50/50 border-emerald-200' }}">
                    <div class="flex items-center justify-between gap-2">
                        <strong class="font-mono">{{ $pub->kode }} ({{ $pub->versi }})</strong>
                        <span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $pub->status === 'DITARIK' ? 'bg-rose-200 text-rose-900' : 'bg-emerald-200 text-emerald-900' }}">{{ $pub->status }}</span>
                    </div>
                    <div class="font-semibold text-slate-900 mt-1">{{ $pub->judul }}</div>
                    <div class="text-[11px] text-slate-600 mt-0.5">{{ $pub->sumber_data }} &bull; {{ $pub->waktu }}</div>
                    @if ($pub->status === 'DITARIK' && $pub->alasan_tarik)
                        <div class="text-[11px] text-rose-800 mt-1"><strong>Alasan Ditarik:</strong> {{ $pub->alasan_tarik }}</div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

@push('scripts')
<script>
function pimpinanPerfTrendChart(rawInput) {
    const rows = JSON.parse(JSON.stringify(rawInput || []));
    let chart = null;
    return {
        metric: 'test_smape',
        init() { this.$nextTick(() => this.render()); },
        setMetric(m) { this.metric = m; this.render(); },
        render() {
            if (!window.Chart) { setTimeout(() => this.render(), 60); return; }
            const canvas = this.$refs.trendCanvas;
            if (!canvas) return;
            if (chart) chart.destroy();
            const labelMap = { test_smape: 'TEST sMAPE (%)', test_mae: 'TEST MAE (Kasus)', test_rmse: 'TEST RMSE (Kasus)' };
            chart = new window.Chart(canvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: rows.map(r => r.kode + ' [' + r.split_id + ']'),
                    datasets: [
                        { label: labelMap[this.metric], data: rows.map(r => r[this.metric]), backgroundColor: '#1d4ed8', borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    };
}
</script>
@endpush
@endsection
