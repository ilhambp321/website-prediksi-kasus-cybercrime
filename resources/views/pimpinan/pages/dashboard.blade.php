@extends('layouts.pimpinan')
@section('title', 'Dashboard Eksekutif & Keandalan Model')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Portal Pimpinan &bull; Gabungan Ringkasan, Pengujian TEST &amp; Keandalan Model</span>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard Eksekutif Proyeksi Cybercrime ({{ $datasetCode }})</h1>
            <p class="text-xs text-slate-500">Menampilkan ringkasan proyeksi <code>Total_Kasus</code> &amp; <code>Jumlah_Kerugian_Rp</code> serta metrik keandalan model untuk sudut pandang dataset terpilih.</p>
        </div>
        @if ($publishedBatch)
            <a href="{{ route('pimpinan.laporan.excel', $publishedBatch) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow">
                Unduh Excel Resmi (.xlsx)
            </a>
        @endif
    </div>

    {{-- Aturan Domain --}}
    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
        <strong>Panduan Pembacaan:</strong> Pilih satu dataset (<strong>V1</strong>: Wilayah &times; Kejahatan, <strong>V2</strong>: Platform &times; Kejahatan, atau <strong>V3</strong>: Wilayah &times; Platform). Ketiga dataset tidak dijumlahkan antar-dataset karena berasal dari sumber laporan yang sama. Output tahun 2026–2035 berlabel <strong>Proyeksi / Skenario</strong>.
    </div>

    {{-- Filter Dataset & Dimensi (Wilayah / Platform / Jenis Kejahatan / Jenis Kelamin) --}}
    <form method="GET" action="{{ route('pimpinan.dashboard') }}" class="bg-white p-4 rounded-2xl border border-slate-200 grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 text-xs">
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sudut Pandang Dataset</label>
            <select name="dataset" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-bold text-blue-800">
                @foreach ($datasetSpecs as $c => $sp)
                    <option value="{{ $c }}" @selected($datasetCode === $c)>{{ $c }} ({{ implode('×', $sp['dims']) }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Proyeksi</label>
            <select name="tahun" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-semibold">
                @for ($y = 2026; $y <= 2035; $y++)
                    <option value="{{ $y }}" @selected($tahun === $y)>{{ $y }}</option>
                @endfor
            </select>
        </div>
        @if (!empty($filterOptions['wilayah']))
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Wilayah</label>
                <select name="wilayah" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg">
                    <option value="Semua">Semua Wilayah</option>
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
                    <option value="Semua">Semua Platform</option>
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
                    <option value="Semua">Semua Jenis</option>
                    @foreach ($filterOptions['jenis_kejahatan'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['jenis_kejahatan'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis Kelamin</label>
            <select name="jenis_kelamin_korban" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg">
                <option value="Semua">Semua</option>
                @foreach ($filterOptions['jenis_kelamin_korban'] as $opt)
                    <option value="{{ $opt }}" @selected($filters['jenis_kelamin_korban'] === $opt)>{{ $opt }}</option>
                @endforeach
            </select>
        </div>
    </form>

    {{-- 4 KPI Ringkasan Proyeksi Tahun Terpilih --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Proyeksi Kasus {{ $tahun }} (LR)</div>
            <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ number_format($selectedYearRow['lr_kasus'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Ekstrapolasi linier (min. 0)</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Proyeksi Kasus {{ $tahun }} (RF)</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($selectedYearRow['rf_kasus'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Pola pohon stabil (cenderung datar)</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Proyeksi Kerugian {{ $tahun }} (LR)</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1">Rp {{ number_format($selectedYearRow['lr_kerugian_rp'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Target <code>Jumlah_Kerugian_Rp</code> (log1p)</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Proyeksi Kerugian {{ $tahun }} (RF)</div>
            <div class="text-xl font-extrabold text-slate-900 mt-1">Rp {{ number_format($selectedYearRow['rf_kerugian_rp'] ?? 0, 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Target <code>Jumlah_Kerugian_Rp</code> (log1p)</div>
        </div>
    </div>

    {{-- Grafik Proyeksi Bulanan Tahun Terpilih + Kartu Keandalan Model (Gabungan Pengujian & Keandalan) --}}
    <div class="grid lg:grid-cols-5 gap-4">
        <div class="lg:col-span-3 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900">Proyeksi Bulanan {{ $tahun }}: Total Kasus (∑ Minggu 1–4)</h2>
                <a href="{{ route('pimpinan.prediksi-mingguan', ['dataset' => $datasetCode, 'tahun' => $tahun]) }}" class="text-xs text-blue-700 font-semibold hover:underline">Rincian Mingguan &rarr;</a>
            </div>
            <div class="h-64"><canvas id="chartDashMonthly"></canvas></div>
        </div>

        {{-- Kartu Keandalan Model (Menggantikan halaman Pengujian & Keandalan terpisah) --}}
        <div class="lg:col-span-2 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm text-xs space-y-3">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Kartu Keandalan &amp; Hasil Uji TEST ({{ $datasetCode }})</h2>
                <p class="text-[11px] text-slate-500">Ringkasan skor pengujian data Test (30%) terhadap Baseline Naive.</p>
            </div>
            <div class="space-y-2">
                @foreach ($datasetModels as $m)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-slate-900">{{ $m->jenis }} &bull; <code>{{ $m->target_metric }}</code></div>
                            <div class="text-[11px] text-slate-500">
                                sMAPE: <strong>{{ number_format($m->smape, 2, ',', '.') }}%</strong> (Naive: {{ number_format($m->naive_smape ?? 0, 2, ',', '.') }}%) &bull;
                                R&sup2;: <strong>{{ number_format($m->r2, 2, ',', '.') }}</strong> &bull;
                                Overlap: {{ $m->overlap_count ?? 0 }}
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $m->lampu === 'hijau' ? 'bg-emerald-100 text-emerald-800' : ($m->lampu === 'kuning' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                            {{ strtoupper($m->lampu) }}
                        </span>
                    </div>
                @endforeach
            </div>
            <p class="text-[11px] text-slate-500 leading-snug">
                Catatan: Pembagian Train/Test bawaan CSV diacak per minggu pada 2023–2025; proyeksi tahun 2026–2035 berlabel <strong>Proyeksi / Skenario</strong>.
            </p>
        </div>
    </div>

    {{-- Sebaran Dimensi Dataset Terpilih (Historis 2023–2025) --}}
    <div class="grid lg:grid-cols-3 gap-4 text-xs">
        @foreach ($histStats['by_dim'] as $dimCol => $dimRows)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-3.5 border-b border-slate-200 bg-slate-50 font-bold text-slate-800 uppercase text-[11px]">
                    Konteks Historis 2023–2025: {{ str_replace('_', ' ', $dimCol) }}
                </div>
                <div class="max-h-60 overflow-y-auto">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($dimRows->take(8) as $r)
                                <tr>
                                    <td class="p-2.5 font-semibold text-slate-700">{{ $r->label }}</td>
                                    <td class="p-2.5 text-right font-mono font-bold">{{ number_format($r->kasus, 0, ',', '.') }}</td>
                                    <td class="p-2.5 text-right font-mono text-slate-500">{{ number_format($r->kerugian / 1e9, 1, ',', '.') }}M</td>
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
    const canvas = document.getElementById('chartDashMonthly');
    if (!Chart || !canvas) return;
    const monthly = @json($monthlySelectedYear);
    new Chart(canvas, {
        type: 'line',
        data: {
            labels: monthly.map(m => m.bulan_nama),
            datasets: [
                { label: 'Linear Regression (Kasus)', data: monthly.map(m => m.lr_kasus), borderColor: '#4f46e5', tension: 0.25 },
                { label: 'Random Forest (Kasus)', data: monthly.map(m => m.rf_kasus), borderColor: '#10b981', tension: 0.25 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
});
</script>
@endpush
