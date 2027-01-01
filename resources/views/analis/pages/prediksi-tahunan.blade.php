@extends('layouts.analis')
@section('title', 'Skenario Proyeksi 2026–2035')

@section('content')
@php
    $scopeMode = 'tahunan';
    $sumLrKasus = (int) $rows->sum('lr_kasus');
    $sumRfKasus = (int) $rows->sum('rf_kasus');
    $sumLrLoss = (float) $rows->sum('lr_kerugian_rp');
    $sumRfLoss = (float) $rows->sum('rf_kerugian_rp');

    $dimLabels = [
        'wilayah' => 'Wilayah',
        'platform' => 'Platform',
        'jenis_kejahatan' => 'Jenis Kejahatan',
        'jenis_kelamin_korban' => 'Jenis Kelamin',
    ];
    $dimData = [];
    foreach ($histStats['by_dim'] ?? [] as $col => $colRows) {
        $dimData[$col] = collect($colRows)->map(fn ($r) => [
            'label' => (string) $r->label,
            'kasus' => (int) $r->kasus,
            'kerugian_miliar' => round(((float) $r->kerugian) / 1e9, 2),
        ])->values()->all();
    }
    $firstDimKey = array_key_first($dimData) ?? 'wilayah';
@endphp

@include('analis.partials.forecast-3d-styles')

<div class="space-y-6 min-w-0"
     x-data="forecastVisualSuite({
         scopeMode: 'tahunan',
         primaryRows: {{ json_encode($rows->values()) }},
         monthlyRows: {{ json_encode($monthlyRows->values()) }},
         dimData: {{ json_encode($dimData) }},
         dimLabels: {{ json_encode($dimLabels) }},
         firstDimKey: {{ json_encode($firstDimKey) }},
         mapPoints: {{ json_encode($mapPoints) }},
         selectedProvince: {{ json_encode($selectedProvince) }},
         isLoss: {{ json_encode($target === 'Jumlah_Kerugian_Rp') }}
     })"
     x-init="init()"
     :class="anim3dEnabled ? 'pw-anim-active' : ''">

    {{-- Header Halaman & Kontrol Animasi 3D + Ekspor --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="min-w-0">
            <span class="text-xs font-bold uppercase tracking-wider text-amber-600">PROYEKSI / SKENARIO JANGKA PANJANG (5–10 TAHUN)</span>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Skenario Proyeksi 2026–{{ $endYear }} ({{ $datasetSplitLabel }})</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Data historis hanya tersedia 3 tahun (2023–2025). Output 2026–{{ $endYear }} berlabel <strong>Proyeksi / Skenario</strong> untuk perencanaan strategis, bukan prediksi teruji out-of-sample &bull; Cakupan: <strong>{{ number_format($splitRows, 0, ',', '.') }}</strong> baris ({{ number_format($splitRatio * 100, 1, ',', '.') }}%).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" @click="anim3dEnabled = !anim3dEnabled"
                    :class="anim3dEnabled ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300'"
                    class="px-3.5 py-2 rounded-xl border text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full" :class="anim3dEnabled ? 'bg-emerald-300 animate-ping' : 'bg-slate-400'"></span>
                <span x-text="anim3dEnabled ? 'Animasi 3D: Aktif' : 'Animasi 3D: Jeda'"></span>
            </button>
            <a href="{{ route('analis.prediksi.export', array_merge(request()->query(), ['scope' => 'tahunan'])) }}"
               class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow">
                Ekspor CSV Skenario 2026–{{ $endYear }}
            </a>
        </div>
    </div>

    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 grid grid-cols-1 md:grid-cols-2 gap-3">
        <div><strong>Perilaku Random Forest (Datar):</strong> Random Forest tidak mengekstrapolasi tren naik/turun di luar rentang tahun latih 2023–2025 sehingga nilai tahunannya cenderung datar.</div>
        <div><strong>Perilaku Linear Regression (Linier):</strong> Linear Regression mengekstrapolasi kecenderungan tren waktu secara linier untuk jangka panjang dan dibatasi minimum 0.</div>
    </div>

    {{-- Filter Dataset, Horizon Akhir, Target, & Dimensi (Responsif Desktop & Mobile) --}}
    <form method="GET" action="{{ route('analis.prediksi-tahunan') }}" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 text-xs">
        @if (request()->filled('batch'))
            <input type="hidden" name="batch" value="{{ request()->query('batch') }}">
        @endif
        <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dataset &amp; Split (Train 70% / Test 30%)</label>
            <select name="dataset" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-semibold bg-white">
                @include('analis.partials.dataset-split-options')
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Horizon Akhir</label>
            <select name="end_year" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-semibold bg-white">
                <option value="2035" @selected($endYear === 2035)>10 Tahun (2026–2035)</option>
                <option value="2030" @selected($endYear === 2030)>5 Tahun (2026–2030)</option>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Target Grafik</label>
            <select name="target" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-semibold bg-white">
                <option value="Total_Kasus" @selected($target === 'Total_Kasus')>Total_Kasus</option>
                <option value="Jumlah_Kerugian_Rp" @selected($target === 'Jumlah_Kerugian_Rp')>Jumlah_Kerugian_Rp</option>
            </select>
        </div>
        @if (!empty($filterOptions['wilayah']))
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Wilayah</label>
                <select name="wilayah" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white">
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
                <select name="platform" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white">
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
                <select name="jenis_kejahatan" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white">
                    <option value="Semua">Semua Jenis</option>
                    @foreach ($filterOptions['jenis_kejahatan'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['jenis_kejahatan'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        @if (!empty($filterOptions['jenis_kelamin_korban']))
            <div>
                <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Jenis Kelamin</label>
                <select name="jenis_kelamin_korban" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white">
                    <option value="Semua">Semua</option>
                    @foreach ($filterOptions['jenis_kelamin_korban'] as $opt)
                        <option value="{{ $opt }}" @selected($filters['jenis_kelamin_korban'] === $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </form>

    @include('analis.partials.forecast-3d-visuals')

    {{-- 4. Tabel Skenario Proyeksi 2026–2035 --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto text-xs">
        <div class="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-bold text-sm text-slate-900">Tabel Rincian Skenario Proyeksi 2026–{{ $endYear }}</h2>
            <span class="text-slate-500">{{ $rows->count() }} tahun</span>
        </div>
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-900 text-white text-[11px] uppercase">
                    <th class="p-3">Tahun</th>
                    <th class="p-3 text-right">LR: Proyeksi Total Kasus</th>
                    <th class="p-3 text-right">RF: Proyeksi Total Kasus</th>
                    <th class="p-3 text-right">LR: Proyeksi Kerugian (Rp)</th>
                    <th class="p-3 text-right">RF: Proyeksi Kerugian (Rp)</th>
                    <th class="p-3">Klasifikasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($rows as $r)
                    <tr class="hover:bg-slate-50/70">
                        <td class="p-3 font-mono font-bold text-slate-900">{{ $r['tahun'] }}</td>
                        <td class="p-3 text-right font-mono font-bold text-indigo-700">{{ number_format($r['lr_kasus'], 0, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono font-bold text-emerald-700">{{ number_format($r['rf_kasus'], 0, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono whitespace-nowrap">Rp {{ number_format($r['lr_kerugian_rp'], 0, ',', '.') }}</td>
                        <td class="p-3 text-right font-mono whitespace-nowrap">Rp {{ number_format($r['rf_kerugian_rp'], 0, ',', '.') }}</td>
                        <td class="p-3"><span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold whitespace-nowrap">Proyeksi / Skenario</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
@include('analis.partials.forecast-3d-script')
@endpush
