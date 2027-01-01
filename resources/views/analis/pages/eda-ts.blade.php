@extends('layouts.analis')
@section('title', 'Eksplorasi Data (EDA V1/V2/V3)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Eksplorasi Data Historis 2023–2025 (Opsional)</span>
            <h1 class="text-2xl font-bold text-slate-900">EDA Time Series &amp; Distribusi Dimensi ({{ $datasetCode }})</h1>
            <p class="text-xs text-slate-500">Analisis deskriptif historis per dataset terpisah sebelum pemodelan (tidak digabungkan lintas V1/V2/V3).</p>
        </div>
        <a href="{{ route('analis.eda-ts.export', ['dataset' => $datasetCode]) }}" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">
            Ekspor CSV Historis {{ $datasetCode }}
        </a>
    </div>

    {{-- Filter Dataset & Split --}}
    <form method="GET" action="{{ route('analis.eda-ts') }}" class="bg-white p-4 rounded-2xl border border-slate-200 flex flex-wrap items-center gap-3 text-xs">
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Pilih Dataset (Terpisah)</label>
            <select name="dataset" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                @foreach ($datasetSpecs as $code => $spec)
                    <option value="{{ $code }}" @selected($datasetCode === $code)>{{ $spec['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Cakupan Split</label>
            <select name="split" onchange="this.form.submit()" class="px-3 py-2 border border-slate-300 rounded-lg font-semibold">
                <option value="all" @selected($splitType === 'all')>Gabungan Train + Test (100%)</option>
                <option value="train" @selected($splitType === 'train')>Train (70%)</option>
                <option value="test" @selected($splitType === 'test')>Test (30%)</option>
            </select>
        </div>
    </form>

    {{-- KPI Historis --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Jumlah Baris Terkelompok</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($stats['total_rows'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Total Kasus (2023–2025)</div>
            <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ number_format($stats['total_kasus'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm col-span-2">
            <div class="text-slate-500 font-semibold">Total Kerugian Finansial ({{ $datasetCode }})</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($stats['total_kerugian'], 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Grafik Bulanan Kasus & Kerugian --}}
    <div class="grid lg:grid-cols-2 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Tren Historis Bulanan: Total Kasus ({{ $datasetCode }})</h2>
            <div class="h-64"><canvas id="chartEdaKasus"></canvas></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <h2 class="text-sm font-bold text-slate-900 mb-3">Tren Historis Bulanan: Kerugian Miliar Rp ({{ $datasetCode }})</h2>
            <div class="h-64"><canvas id="chartEdaLoss"></canvas></div>
        </div>
    </div>

    {{-- Distribusi Per Dimensi Dataset Ini --}}
    <div class="grid lg:grid-cols-3 gap-4 text-xs">
        @foreach ($stats['by_dim'] as $dimCol => $rows)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-3.5 border-b border-slate-200 bg-slate-50 font-bold text-slate-800 uppercase text-[11px]">
                    Distribusi: {{ str_replace('_', ' ', $dimCol) }}
                </div>
                <div class="max-h-72 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($rows as $r)
                                <tr>
                                    <td class="p-2.5 font-semibold text-slate-700">{{ $r->label }}</td>
                                    <td class="p-2.5 text-right font-mono font-bold">{{ number_format($r->kasus, 0, ',', '.') }}</td>
                                    <td class="p-2.5 text-right font-mono text-slate-500">{{ number_format($r->kerugian / 1e9, 2, ',', '.') }}M</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const Chart = window.ensureChartJs ? await window.ensureChartJs() : window.Chart;
    if (!Chart) return;
    const monthly = @json($stats['monthly']);
    const labels = monthly.map(m => `${m.tahun}-${String(m.bulan).padStart(2, '0')}`);
    const kasusEl = document.getElementById('chartEdaKasus');
    const lossEl = document.getElementById('chartEdaLoss');
    if (kasusEl) {
        new Chart(kasusEl, {
            type: 'line',
            data: { labels, datasets: [{ label: 'Total Kasus', data: monthly.map(m => m.kasus), borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,0.12)', fill: true, tension: 0.25 }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
    if (lossEl) {
        new Chart(lossEl, {
            type: 'bar',
            data: { labels, datasets: [{ label: 'Kerugian (Miliar Rp)', data: monthly.map(m => (m.kerugian / 1e9).toFixed(2)), backgroundColor: '#10b981' }] },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
});
</script>
@endpush
