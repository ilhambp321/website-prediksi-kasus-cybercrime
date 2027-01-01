@extends('layouts.pimpinan')
@section('title', 'Analisis Tren Historis (Opsional)')

@section('content')
<div class="space-y-6">
    <div>
        <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Konteks Historis 2023–2025 (Opsional)</span>
        <h1 class="text-2xl font-bold text-slate-900">Analisis Tren Historis 2023–2025 ({{ $datasetCode }})</h1>
        <p class="text-xs text-slate-500">Data historis terkelompok per dataset (V1, V2, atau V3 terpisah — tidak dijumlahkan antar-dataset).</p>
    </div>

    <form method="GET" action="{{ route('pimpinan.historis') }}" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-2 md:grid-cols-5 gap-3 text-xs">
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dataset</label>
            <select name="dataset" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-semibold">
                @foreach ($datasetSpecs as $c => $sp)
                    <option value="{{ $c }}" @selected($datasetCode === $c)>{{ $c }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Historis</label>
            <select name="tahun" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg">
                <option value="Semua">2023–2025 (Semua)</option>
                <option value="2023" @selected($tahunHist === '2023')>2023</option>
                <option value="2024" @selected($tahunHist === '2024')>2024</option>
                <option value="2025" @selected($tahunHist === '2025')>2025</option>
            </select>
        </div>
        @if (!empty($filterOptions['wilayah']))
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Wilayah</label>
                <select name="wilayah" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg">
                    <option value="Semua">Semua</option>
                    @foreach ($filterOptions['wilayah'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['wilayah'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if (!empty($filterOptions['platform']))
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Platform</label>
                <select name="platform" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg">
                    <option value="Semua">Semua</option>
                    @foreach ($filterOptions['platform'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['platform'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if (!empty($filterOptions['jenis_kejahatan']))
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis Kejahatan</label>
                <select name="jenis_kejahatan" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg">
                    <option value="Semua">Semua</option>
                    @foreach ($filterOptions['jenis_kejahatan'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['jenis_kejahatan'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Baris Data ({{ $datasetCode }})</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($stats['total_rows'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Total Kasus Historis</div>
            <div class="text-2xl font-extrabold text-blue-700 mt-1">{{ number_format($stats['total_kasus'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Total Kerugian Historis</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($stats['total_kerugian'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Tren Bulanan Historis (2023–2025): Total Kasus</h2>
        <div class="h-64"><canvas id="chartHist"></canvas></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', async () => {
    const Chart = window.ensureChartJs ? await window.ensureChartJs() : window.Chart;
    const canvas = document.getElementById('chartHist');
    if (!Chart || !canvas) return;
    const monthly = @json($stats['monthly']);
    new Chart(canvas, {
        type: 'line',
        data: {
            labels: monthly.map(m => `${m.tahun}-${String(m.bulan).padStart(2, '0')}`),
            datasets: [{ label: 'Total Kasus Aktual', data: monthly.map(m => m.kasus), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.12)', fill: true, tension: 0.25 }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
@endpush
