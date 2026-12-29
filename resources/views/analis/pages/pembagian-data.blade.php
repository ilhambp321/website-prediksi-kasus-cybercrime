@extends('layouts.analis')
@section('title', 'Konfigurasi Pembagian Data TRAIN/TEST (FT-N-23)')

@section('content')
<div class="space-y-6"
     x-data="splitCalculator({{ json_encode(array_map(fn($m) => ['ym' => $m['ym'], 'kasus' => (int) $m['kasus']], $monthly)) }}, {{ (int) ($selectedFeature?->n_context_lag ?? 3) }})"
     x-init="init()">
    @include('analis.partials.modeling-tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Pembagian Data &bull; FT-N-23</span>
            <h1 class="text-2xl font-bold text-slate-900">Konfigurasi Pembagian Data TRAIN &amp; TEST Kronologis</h1>
            <p class="text-xs text-slate-500">
                Rasio bawaan <strong>70% TRAIN / 30% TEST</strong> dihitung di atas baris supervised setelah lag dibentuk. <em>Random split / shuffle</em> dinonaktifkan secara permanen untuk peramalan time series.
            </p>
        </div>
        <a href="{{ route('analis.validasi-split') }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold">
            Ke Validasi Split &amp; Leakage (FT-N-24) &rarr;
        </a>
    </div>

    {{-- Form Pembagian Data --}}
    <form method="POST" action="{{ route('analis.pembagian-data.save') }}" class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm space-y-5 text-xs">
        @csrf
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="md:col-span-2">
                <label class="block font-bold text-slate-700 mb-1">1. Dataset Fitur Tervalidasi (FT-N-22)</label>
                <select name="feature_id" class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-semibold bg-white">
                    @foreach ($features as $f)
                        <option value="{{ $f->feature_id }}" @selected($selectedFeature && $selectedFeature->feature_id === $f->feature_id)>
                            {{ $f->feature_id }} ({{ $f->versi }}) &mdash; {{ $f->granularitas }} [{{ $f->n_supervised }} baris supervised]
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">2. Persentase TRAIN (%) &mdash; Default 70%</label>
                <input type="number" name="train_pct" x-model.number="trainPct" min="50" max="90" required
                       @input="redrawChart()"
                       class="w-full px-3 py-2.5 border border-slate-300 rounded-xl font-mono font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">3. Metode Split (Terkunci)</label>
                <input type="text" readonly value="Kronologis (Tanpa Shuffle)" class="w-full px-3 py-2.5 border border-slate-200 bg-slate-100 rounded-xl font-semibold text-slate-600">
            </div>
        </div>

        {{-- Pratinjau Hitungan Otomatis --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Konteks Lag Awal</div>
                <div class="text-lg font-extrabold text-slate-700 font-mono" x-text="contextLag + ' bln'"></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                <div class="text-slate-500">Total Supervised</div>
                <div class="text-lg font-extrabold text-slate-900 font-mono" x-text="nTotal + ' baris'"></div>
            </div>
            <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200">
                <div class="text-indigo-700 font-semibold">Subset TRAIN (floor)</div>
                <div class="text-lg font-extrabold text-indigo-800 font-mono" x-text="nTrain + ' (' + trainPct + '%)'"></div>
                <div class="text-[10px] text-indigo-700 font-mono" x-text="trainRange"></div>
            </div>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                <div class="text-emerald-700 font-semibold">Subset TEST (held-out)</div>
                <div class="text-lg font-extrabold text-emerald-800 font-mono" x-text="nTest + ' (' + (100 - trainPct) + '%)'"></div>
                <div class="text-[10px] text-emerald-700 font-mono" x-text="testRange"></div>
            </div>
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200">
                <div class="text-amber-800 font-semibold">Garis Batas Cut-Off</div>
                <div class="text-base font-extrabold text-amber-900 font-mono mt-0.5" x-text="cutOffYm"></div>
            </div>
        </div>

        <div>
            <label class="block font-bold text-slate-700 mb-1">Alasan Pemilihan / Perubahan Rasio (Wajib Diisi Bila &ne; 70%)</label>
            <input type="text" name="alasan" placeholder="Default 70:30 sesuai standar metodologis; isi alasan bila memakai rasio eksperimen..."
                   class="w-full px-3 py-2 border border-slate-300 rounded-xl">
        </div>

        <div class="relative w-full" style="height: 240px;">
            <canvas x-ref="splitCanvas"></canvas>
        </div>

        <div class="flex flex-wrap justify-between items-center gap-3 pt-2 border-t border-slate-100">
            <span class="text-slate-500">Setiap penyimpanan menghasilkan <code>split_id</code> versi baru berstatus <strong>DRAFT</strong> tanpa menimpa manifest lama.</span>
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold shadow">
                Simpan Manifest Split (DRAFT) &rarr; Validasi
            </button>
        </div>
    </form>

    {{-- Riwayat Manifest Split --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 bg-slate-50 font-bold text-sm text-slate-900">Riwayat Manifest Pembagian Data ({{ $splits->count() }} Versi)</div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 uppercase text-[11px]">
                    <th class="p-3">Split ID &amp; Fitur</th>
                    <th class="p-3">Rasio &amp; Cut-Off</th>
                    <th class="p-3">Rentang TRAIN</th>
                    <th class="p-3">Rentang TEST</th>
                    <th class="p-3">Status</th>
                    <th class="p-3 text-right">Ekspor / Validasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($splits as $sp)
                    <tr>
                        <td class="p-3">
                            <span class="font-mono font-bold text-indigo-700">{{ $sp->split_id }} ({{ $sp->versi }})</span>
                            <div class="text-[11px] text-slate-500">{{ $sp->feature_dataset_id }} &bull; {{ $sp->granularitas }}</div>
                        </td>
                        <td class="p-3 font-mono"><strong>{{ $sp->split_ratio }}</strong><br><span class="text-slate-400">Cut: {{ $sp->cut_off_date?->format('Y-m-d') }}</span></td>
                        <td class="p-3 font-mono text-indigo-700">{{ $sp->train_start?->format('Y-m-d') }} s.d. {{ $sp->train_end?->format('Y-m-d') }} ({{ $sp->n_train }})</td>
                        <td class="p-3 font-mono text-emerald-700">{{ $sp->test_start?->format('Y-m-d') }} s.d. {{ $sp->test_end?->format('Y-m-d') }} ({{ $sp->n_test }})</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded-full font-bold text-[11px] {{ $sp->status === 'VALID' ? 'bg-emerald-100 text-emerald-800' : ($sp->status === 'SUMBER KEDALUWARSA' ? 'bg-slate-200 text-slate-700' : 'bg-amber-100 text-amber-800') }}">{{ $sp->status }}</span></td>
                        <td class="p-3 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('analis.pembagian-data.export', $sp) }}" class="px-2.5 py-1 rounded border border-slate-300 hover:bg-slate-50 font-semibold">CSV Split</a>
                            <a href="{{ route('analis.validasi-split', ['split' => $sp->split_id]) }}" class="px-2.5 py-1 rounded bg-slate-900 text-white font-semibold">Validasi</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
    function splitCalculator(rawInput, ctxLag) {
        const series = JSON.parse(JSON.stringify(rawInput || []));
        let chart = null;

        return {
            trainPct: 70,
            contextLag: ctxLag || 12,
            get nTotal() {
                return Math.max(2, series.length - this.contextLag);
            },
            get nTrain() {
                return Math.max(1, Math.floor((this.trainPct / 100) * this.nTotal));
            },
            get nTest() {
                return Math.max(1, this.nTotal - this.nTrain);
            },
            get cutOffYm() {
                const idx = Math.min(series.length - 1, this.contextLag + this.nTrain - 1);
                return series[idx]?.ym || '-';
            },
            get trainRange() {
                const s = series[this.contextLag]?.ym || '-';
                const e = this.cutOffYm;
                return s + ' s.d. ' + e;
            },
            get testRange() {
                const s = series[Math.min(series.length - 1, this.contextLag + this.nTrain)]?.ym || '-';
                const e = series[series.length - 1]?.ym || '-';
                return s + ' s.d. ' + e;
            },
            init() {
                this.$nextTick(() => this.redrawChart());
            },
            redrawChart() {
                if (!window.Chart) {
                    setTimeout(() => this.redrawChart(), 120);
                    return;
                }
                const canvas = this.$refs.splitCanvas;
                if (!canvas) return;
                if (chart) {
                    chart.destroy();
                    chart = null;
                }
                const cutoffIdx = this.contextLag + this.nTrain;
                const colors = series.map((_, i) => {
                    if (i < this.contextLag) return '#94a3b8';
                    if (i < cutoffIdx) return '#4f46e5';
                    return '#059669';
                });
                chart = new window.Chart(canvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: series.map(r => r.ym),
                        datasets: [{ label: 'Observasi Kasus', data: series.map(r => r.kasus), backgroundColor: colors, borderRadius: 4 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true } }
                    }
                });
            }
        };
    }
</script>
@endpush
@endsection
