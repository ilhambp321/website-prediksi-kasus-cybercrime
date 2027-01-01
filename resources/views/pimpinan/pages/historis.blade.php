@extends('layouts.pimpinan')
@section('title', 'Analisis Tren Historis (Opsional)')

@section('content')
@php
    $dimLabels = [
        'wilayah' => 'Wilayah',
        'platform' => 'Platform',
        'jenis_kejahatan' => 'Jenis Kejahatan',
        'jenis_kelamin_korban' => 'Jenis Kelamin Korban',
    ];
    $dimData = [];
    foreach ($stats['by_dim'] ?? [] as $col => $colRows) {
        $dimData[$col] = collect($colRows)->map(fn ($r) => [
            'label' => (string) $r->label,
            'kasus' => (int) $r->kasus,
            'kerugian' => (int) $r->kerugian,
            'kerugian_miliar' => round(((float) $r->kerugian) / 1e9, 2),
        ])->values()->all();
    }
    $firstDimKey = array_key_first($dimData) ?? 'wilayah';
    $donutDefaultKey = array_key_exists('jenis_kejahatan', $dimData)
        ? 'jenis_kejahatan'
        : (array_key_exists('jenis_kelamin_korban', $dimData) ? 'jenis_kelamin_korban' : $firstDimKey);
@endphp

<div class="space-y-6 min-w-0"
     x-data="pimpinanHistorisVisualSuite({
         monthly: {{ json_encode($stats['monthly']->values()) }},
         dimData: {{ json_encode($dimData) }},
         dimLabels: {{ json_encode($dimLabels) }},
         firstDimKey: {{ json_encode($firstDimKey) }},
         donutDefaultKey: {{ json_encode($donutDefaultKey) }},
         mapPoints: {{ json_encode($mapPoints) }},
         selectedProvince: {{ json_encode($selectedProvince) }}
     })"
     x-init="init()">

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="min-w-0">
            <span class="text-xs font-bold uppercase tracking-wider text-blue-700">Konteks Historis 2023–2025 (Opsional)</span>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Analisis Tren Historis 2023–2025 ({{ $selectedOption['label'] ?? $datasetCode }})</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Sumber berkas (<code>seeders/data_dummy</code>): <strong class="text-slate-700">{{ $selectedOption['filename'] ?? $datasetCode }}</strong> &bull;
                {{ $selectedOption['desc'] ?? $datasetCode }} (tidak dijumlahkan antar-dataset V1/V2/V3).
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="px-3 py-1.5 rounded-xl border border-blue-200 bg-blue-50 text-blue-800 text-xs font-bold">
                {{ $splitType === 'train' ? 'Training 70%' : ($splitType === 'test' ? 'Testing 30%' : 'Gabungan 100%') }}
            </span>
        </div>
    </div>

    {{-- Filter Dataset (seeders/data_dummy), Tahun & Dimensi — Responsif Desktop & Mobile --}}
    <form method="GET" action="{{ route('pimpinan.historis') }}" class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 text-xs">
        <div class="sm:col-span-2">
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Dataset (seeders/data_dummy)</label>
            <select name="dataset" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg font-semibold bg-white">
                <optgroup label="Berkas CSV (seeders/data_dummy)">
                    @foreach ($dummyDatasetOptions as $optKey => $optInfo)
                        @if ($optInfo['split'] !== 'all')
                            <option value="{{ $optKey }}" @selected($datasetSelection === $optKey)>
                                {{ $optInfo['filename'] }} ({{ $optInfo['desc'] }})
                            </option>
                        @endif
                    @endforeach
                </optgroup>
                <optgroup label="Gabungan 100% (Train + Test)">
                    @foreach ($dummyDatasetOptions as $optKey => $optInfo)
                        @if ($optInfo['split'] === 'all')
                            <option value="{{ $optKey }}" @selected($datasetSelection === $optKey)>
                                {{ $optInfo['label'] }} ({{ $optInfo['desc'] }})
                            </option>
                        @endif
                    @endforeach
                </optgroup>
            </select>
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahun Historis</label>
            <select name="tahun" onchange="this.form.submit()" class="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white">
                <option value="Semua">2023–2025 (Semua)</option>
                <option value="2023" @selected($tahunHist === '2023')>2023</option>
                <option value="2024" @selected($tahunHist === '2024')>2024</option>
                <option value="2025" @selected($tahunHist === '2025')>2025</option>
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

    {{-- KPI Historis --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Baris Data ({{ $datasetSelection }})</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ number_format($stats['total_rows'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1 truncate">{{ $selectedOption['filename'] ?? $datasetCode }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Total Kasus Historis</div>
            <div class="text-2xl font-extrabold text-blue-700 mt-1">{{ number_format($stats['total_kasus'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Tahun: {{ $tahunHist === 'Semua' ? '2023–2025' : $tahunHist }}</div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-slate-500 font-semibold">Total Kerugian Historis</div>
            <div class="text-xl font-extrabold text-emerald-700 mt-1">Rp {{ number_format($stats['total_kerugian'], 0, ',', '.') }}</div>
            <div class="text-[11px] text-slate-400 mt-1">Rp {{ number_format($stats['total_kerugian'] / 1e9, 2, ',', '.') }} Miliar</div>
        </div>
    </div>

    {{-- 1. Grafik Tren Bulanan Historis (Line & Bar) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Diagram Charts (Garis)</div>
            <h2 class="text-sm font-bold text-slate-900 mb-3">Tren Bulanan Historis: Total Kasus ({{ $datasetCode }})</h2>
            <div class="relative w-full h-64 sm:h-72"><canvas x-ref="lineKasusCanvas"></canvas></div>
        </div>
        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm min-w-0">
            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Diagram Charts (Batang)</div>
            <h2 class="text-sm font-bold text-slate-900 mb-3">Tren Bulanan Historis: Kerugian Miliar Rp ({{ $datasetCode }})</h2>
            <div class="relative w-full h-64 sm:h-72"><canvas x-ref="barLossCanvas"></canvas></div>
        </div>
    </div>

    {{-- 2. Diagram Charts (Batang Dimensi) & Diagram Donuts untuk Distribusi Wilayah, Jenis Kejahatan, Jenis Kelamin Korban --}}
    <div id="distribusi-charts-section" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {{-- Diagram Batang Dimensi --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0 flex flex-col">
            <div class="flex flex-col gap-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Diagram Charts &bull; Peringkat Distribusi</div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Perbandingan Distribusi: <span x-text="dimLabels[barTab] || barTab"></span></h2>
                    </div>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200 text-xs">
                        <button type="button" @click="setDimMetric('kasus')"
                                :class="dimMetric === 'kasus' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg font-semibold transition">Total Kasus</button>
                        <button type="button" @click="setDimMetric('kerugian')"
                                :class="dimMetric === 'kerugian' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                                class="px-2.5 py-1 rounded-lg font-semibold transition">Kerugian (M Rp)</button>
                    </div>
                </div>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach ($dimData as $dKey => $dRows)
                        <button type="button" @click="setBarTab('{{ $dKey }}')"
                                :class="barTab === '{{ $dKey }}' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-3 py-1.5 rounded-lg font-semibold transition">
                            {{ $dimLabels[$dKey] ?? str_replace('_', ' ', $dKey) }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="relative w-full h-72 sm:h-80 flex-1">
                <canvas x-ref="dimBarCanvas"></canvas>
            </div>
        </div>

        {{-- Diagram Donuts --}}
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0 flex flex-col">
            <div class="flex flex-col gap-2">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Diagram Donuts &bull; Proporsi Distribusi</div>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900">Proporsi: <span x-text="dimLabels[donutTab] || donutTab"></span></h2>
                </div>
                <div class="flex flex-wrap gap-1.5 text-[11px]">
                    @foreach ($dimData as $dKey => $dRows)
                        <button type="button" @click="setDonutTab('{{ $dKey }}')"
                                :class="donutTab === '{{ $dKey }}' ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-2.5 py-1.5 rounded-lg font-semibold transition">
                            {{ $dimLabels[$dKey] ?? str_replace('_', ' ', $dKey) }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="relative w-full h-56 sm:h-60 flex items-center justify-center">
                <canvas x-ref="dimDonutCanvas"></canvas>
                <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center px-6">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400" x-text="donutCenterLabel"></span>
                    <span class="text-base sm:text-lg font-extrabold text-slate-900" x-text="donutCenterValue"></span>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-2 border-t border-slate-100 text-[11px] max-h-36 overflow-y-auto">
                <template x-for="item in donutLegend" :key="item.label">
                    <div class="flex items-center justify-between gap-1.5 px-2 py-1 rounded bg-slate-50 min-w-0">
                        <span class="flex items-center gap-1.5 truncate">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background:' + item.color"></span>
                            <span class="truncate text-slate-700 font-medium" x-text="item.label"></span>
                        </span>
                        <span class="font-mono font-bold text-slate-900 shrink-0" x-text="item.pct + '%'"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- 3. Peta Sebaran Wilayah Interaktif (Google Maps Live & Leaflet) --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 shadow-sm space-y-4 min-w-0" x-ref="mapStage">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-blue-700">Pemetaan Geospasial &bull; Distribusi Wilayah</div>
                <h2 class="text-sm sm:text-base font-bold text-slate-900">
                    Peta Sebaran Kasus Historis &amp; Google Maps
                    @if ($mapDatasetCode !== $datasetCode)
                        <span class="text-xs font-normal text-slate-500">(Referensi Wilayah {{ $mapDatasetCode }})</span>
                    @endif
                </h2>
                <p class="text-xs text-slate-500">Pilih provinsi dari dropdown, klik penanda peta, atau daftar wilayah untuk melihat sebaran kasus dan membukanya di Google Maps.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200">
                    <button type="button" @click="setMapMode('gmaps')"
                            :class="mapMode === 'gmaps' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg font-semibold transition">Google Maps Live</button>
                    <button type="button" @click="setMapMode('leaflet')"
                            :class="mapMode === 'leaflet' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg font-semibold transition">Peta Interaktif (Leaflet)</button>
                </div>
                <button type="button" x-show="mapMode === 'leaflet'" x-cloak @click="resetMap()"
                        class="px-3 py-1.5 rounded-xl border border-slate-300 hover:bg-slate-50 font-semibold text-slate-700">
                    Reset Indonesia
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
            {{-- Panel Peta (Google Maps / Leaflet) --}}
            <div class="lg:col-span-8 min-w-0">
                {{-- Google Maps Live --}}
                <div x-show="mapMode === 'gmaps'" class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100 flex flex-col">
                    <div class="px-3 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-2 min-w-0 flex-1">
                            <span class="font-bold text-slate-700 shrink-0">Fokus Wilayah:</span>
                            <select x-model="selectedProvinceName" @change="selectProvinceByName(selectedProvinceName)"
                                    class="px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-semibold bg-white max-w-full">
                                <template x-for="r in mapPoints" :key="r.wilayah">
                                    <option :value="r.wilayah" x-text="r.wilayah + ' (' + r.total.toLocaleString('id-ID') + ' kasus)'"></option>
                                </template>
                            </select>
                        </div>
                        <a :href="googleMapsExternalUrl" target="_blank" rel="noopener noreferrer"
                           class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold shrink-0">
                            Buka di Google Maps &nearr;
                        </a>
                    </div>
                    <template x-if="!mapLoaded">
                        <div class="w-full h-72 sm:h-80 lg:h-[23rem] flex flex-col items-center justify-center gap-3 p-6 text-center bg-slate-50">
                            <div class="text-xs font-semibold text-slate-700">Peta Google Maps siap dimuat untuk <span class="text-blue-700 font-bold" x-text="selectedProvinceName"></span></div>
                            <button type="button" @click="mapLoaded = true"
                                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm">
                                Muat Peta Google Maps Sekarang
                            </button>
                        </div>
                    </template>
                    <template x-if="mapLoaded">
                        <iframe :src="googleMapsEmbedUrl"
                                title="Peta Google Maps Distribusi Wilayah Cybercrime"
                                class="w-full h-72 sm:h-80 lg:h-[23rem] border-0"
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade"
                                allowfullscreen></iframe>
                    </template>
                    <div class="px-3 py-2 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                        <span>Fokus Aktif: <strong class="text-blue-700" x-text="selectedProvinceName + ', Indonesia'"></strong></span>
                        <span x-text="mapPoints.length + ' Provinsi Terpetakan'"></span>
                    </div>
                </div>

                {{-- Leaflet Interactive Map --}}
                <div x-show="mapMode === 'leaflet'" x-cloak class="rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                    <div x-ref="leafletContainer" class="w-full h-72 sm:h-80 lg:h-[24rem]"></div>
                    <div class="px-3 py-2 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span> Tinggi (&ge; 10%)</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Sedang (5%&ndash;9,9%)</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span> Rendah (&lt; 5%)</span>
                        </div>
                        <span x-text="mapPoints.length + ' Provinsi Terpetakan'"></span>
                    </div>
                </div>
            </div>

            {{-- Daftar Sebaran Wilayah Interaktif --}}
            <div class="lg:col-span-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col min-w-0 max-h-80 lg:max-h-[28.5rem]">
                <div class="p-3 border-b border-slate-200 bg-white rounded-t-xl flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-900">Sebaran Wilayah</span>
                    <input type="text" x-model="regionSearch" placeholder="Cari provinsi..."
                           class="w-full sm:w-40 px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs">
                </div>
                <div class="divide-y divide-slate-200 overflow-y-auto flex-1">
                    <template x-for="reg in filteredRegions" :key="reg.wilayah">
                        <button type="button" @click="focusProvince(reg)"
                                :class="selectedProvinceName === reg.wilayah ? 'bg-blue-50 border-l-4 border-l-blue-600' : 'hover:bg-white'"
                                class="w-full text-left p-3 transition flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-900 truncate" x-text="reg.wilayah"></span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold shrink-0"
                                          :class="reg.level === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (reg.level === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700')"
                                          x-text="reg.level"></span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5" x-text="'Kontribusi: ' + reg.pct + '%'"></div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="font-mono text-xs font-bold text-blue-700" x-text="reg.total.toLocaleString('id-ID') + ' kasus'"></div>
                                <div class="text-[10px] text-slate-500" x-text="'Rp ' + reg.kerugian_miliar.toLocaleString('id-ID') + ' M'"></div>
                            </div>
                        </button>
                    </template>
                    <template x-if="filteredRegions.length === 0">
                        <div class="p-4 text-center text-xs text-slate-400">Provinsi tidak ditemukan.</div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- 4. Ringkasan Tabel Distribusi per Dimensi (Wilayah, Platform, Jenis Kejahatan, Jenis Kelamin Korban) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
        @foreach ($stats['by_dim'] as $dimCol => $rows)
            @php $dimTotalKasus = max(1, (int) collect($rows)->sum('kasus')); @endphp
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden min-w-0 flex flex-col">
                <div class="p-3.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-slate-800 uppercase text-[11px]">
                        Distribusi: {{ str_replace('_', ' ', $dimCol) }}
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" @click="focusDimensionChart('{{ $dimCol }}', 'bar')"
                                class="px-2 py-0.5 rounded bg-white border border-slate-300 hover:border-blue-400 text-[10px] font-semibold text-blue-700">
                            Chart
                        </button>
                        <button type="button" @click="focusDimensionChart('{{ $dimCol }}', 'donut')"
                                class="px-2 py-0.5 rounded bg-white border border-slate-300 hover:border-blue-400 text-[10px] font-semibold text-indigo-700">
                            Donut
                        </button>
                    </div>
                </div>
                <div class="max-h-72 overflow-y-auto overflow-x-auto flex-1">
                    <table class="w-full text-left border-collapse">
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rows as $r)
                                @php $pct = round(((int) $r->kasus / $dimTotalKasus) * 100, 1); @endphp
                                <tr class="hover:bg-slate-50/70">
                                    <td class="p-2.5">
                                        <div class="font-semibold text-slate-700">{{ $r->label }}</div>
                                        <div class="w-full bg-slate-100 rounded-full h-1.5 mt-1 overflow-hidden">
                                            <div class="bg-blue-600 h-1.5 rounded-full" style="width: {{ min(100, $pct) }}%"></div>
                                        </div>
                                    </td>
                                    <td class="p-2.5 text-right font-mono font-bold whitespace-nowrap">
                                        <div>{{ number_format($r->kasus, 0, ',', '.') }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $pct }}%</div>
                                    </td>
                                    <td class="p-2.5 text-right font-mono text-slate-500 whitespace-nowrap">{{ number_format($r->kerugian / 1e9, 2, ',', '.') }}M</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="p-4 text-center text-slate-400">Tidak ada data untuk filter ini.</td></tr>
                            @endforelse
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
function pimpinanHistorisVisualSuite(payload) {
    const palette = [
        '#2563eb', '#4f46e5', '#10b981', '#f59e0b', '#e11d48',
        '#0ea5e9', '#8b5cf6', '#14b8a6', '#f97316', '#ec4899',
        '#06b6d4', '#84cc16', '#6366f1', '#a855f7'
    ];

    const rawMonthly = JSON.parse(JSON.stringify(payload.monthly || []));
    const rawDimData = JSON.parse(JSON.stringify(payload.dimData || {}));
    const rawDimLabels = JSON.parse(JSON.stringify(payload.dimLabels || {}));
    const rawMapPoints = JSON.parse(JSON.stringify(payload.mapPoints || []));

    let lineChart = null;
    let lossChart = null;
    let dimBarChart = null;
    let dimDonutChart = null;
    let leafletMap = null;
    const markersByProvince = {};

    return {
        dimLabels: rawDimLabels,
        barTab: payload.firstDimKey || 'wilayah',
        donutTab: payload.donutDefaultKey || payload.firstDimKey || 'wilayah',
        dimMetric: 'kasus',
        donutLegend: [],
        donutCenterLabel: 'Total Kasus',
        donutCenterValue: '0',

        mapMode: 'gmaps',
        mapLoaded: false,
        mapPoints: rawMapPoints,
        regionSearch: '',
        selectedProvinceName: payload.selectedProvince || (rawMapPoints[0] ? rawMapPoints[0].wilayah : 'DKI Jakarta'),

        get filteredRegions() {
            const q = this.regionSearch.trim().toLowerCase();
            if (!q) return this.mapPoints;
            return this.mapPoints.filter(r => r.wilayah.toLowerCase().includes(q));
        },

        get googleMapsEmbedUrl() {
            const q = encodeURIComponent(this.selectedProvinceName + ', Indonesia');
            return `https://maps.google.com/maps?q=${q}&t=&z=7&ie=UTF8&iwloc=&output=embed`;
        },

        get googleMapsExternalUrl() {
            const reg = rawMapPoints.find(r => r.wilayah === this.selectedProvinceName);
            if (reg) {
                return `https://www.google.com/maps/search/?api=1&query=${reg.lat},${reg.lng}`;
            }
            return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(this.selectedProvinceName + ', Indonesia')}`;
        },

        init() {
            const bootCharts = async () => {
                if (window.ensureChartJs) {
                    await window.ensureChartJs();
                } else if (!window.Chart) {
                    setTimeout(bootCharts, 60);
                    return;
                }
                this.renderMonthlyCharts();
                this.renderDimBarChart();
                this.renderDimDonutChart();
            };

            this.$nextTick(() => {
                bootCharts();
                this.initMapObserver();
                let resizeTimer = null;
                window.addEventListener('resize', () => {
                    clearTimeout(resizeTimer);
                    resizeTimer = setTimeout(() => {
                        if (lineChart) lineChart.resize();
                        if (lossChart) lossChart.resize();
                        if (dimBarChart) dimBarChart.resize();
                        if (dimDonutChart) dimDonutChart.resize();
                        if (leafletMap && this.mapMode === 'leaflet') {
                            leafletMap.invalidateSize();
                        }
                    }, 100);
                }, { passive: true });
            });
        },

        initMapObserver() {
            const el = this.$refs.mapStage;
            if (!el || !('IntersectionObserver' in window)) {
                this.mapLoaded = true;
                return;
            }
            const obs = new IntersectionObserver((entries) => {
                if (entries.some((entry) => entry.isIntersecting)) {
                    this.mapLoaded = true;
                    obs.disconnect();
                }
            }, { rootMargin: '120px' });
            obs.observe(el);
        },

        setDimMetric(metric) {
            this.dimMetric = metric;
            this.renderDimBarChart();
            this.renderDimDonutChart();
        },

        setBarTab(tab) {
            this.barTab = tab;
            this.renderDimBarChart();
        },

        setDonutTab(tab) {
            this.donutTab = tab;
            this.renderDimDonutChart();
        },

        focusDimensionChart(dimCol, targetType) {
            if (targetType === 'donut') {
                this.setDonutTab(dimCol);
            } else {
                this.setBarTab(dimCol);
            }
            const sec = document.getElementById('distribusi-charts-section');
            if (sec) {
                sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        },

        async setMapMode(mode) {
            this.mapMode = mode;
            if (mode === 'gmaps') {
                this.mapLoaded = true;
                return;
            }
            if (window.ensureLeaflet) {
                await window.ensureLeaflet();
            }
            this.$nextTick(() => {
                this.initLeafletMap();
                setTimeout(() => {
                    if (leafletMap) leafletMap.invalidateSize();
                }, 120);
            });
        },

        focusProvince(reg) {
            this.selectedProvinceName = reg.wilayah;
            this.mapLoaded = true;
            if (this.mapMode === 'leaflet' && leafletMap) {
                leafletMap.flyTo([reg.lat, reg.lng], 7, { duration: 0.6 });
                const m = markersByProvince[reg.wilayah];
                if (m) setTimeout(() => m.openPopup(), 350);
            }
        },

        selectProvinceByName(name) {
            const reg = rawMapPoints.find(r => r.wilayah === name);
            if (reg) this.focusProvince(reg);
        },

        resetMap() {
            if (leafletMap) {
                const isMobile = window.innerWidth < 640;
                leafletMap.flyTo([-2.2, 113.5], isMobile ? 4 : 5, { duration: 0.5 });
                leafletMap.closePopup();
            }
        },

        renderMonthlyCharts() {
            if (!window.Chart) return;
            const labels = rawMonthly.map(m => `${m.tahun}-${String(m.bulan).padStart(2, '0')}`);

            if (this.$refs.lineKasusCanvas) {
                if (lineChart) lineChart.destroy();
                lineChart = new window.Chart(this.$refs.lineKasusCanvas.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Total Kasus Aktual',
                            data: rawMonthly.map(m => m.kasus),
                            borderColor: '#2563eb',
                            backgroundColor: 'rgba(37,99,235,0.12)',
                            fill: true,
                            tension: 0.25
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { ticks: { maxRotation: 40, font: { size: 10 } }, grid: { display: false } },
                            y: { ticks: { font: { size: 10 }, callback: v => Number(v).toLocaleString('id-ID') } }
                        }
                    }
                });
            }

            if (this.$refs.barLossCanvas) {
                if (lossChart) lossChart.destroy();
                lossChart = new window.Chart(this.$refs.barLossCanvas.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Kerugian (Miliar Rp)',
                            data: rawMonthly.map(m => Number((m.kerugian / 1e9).toFixed(2))),
                            backgroundColor: '#10b981',
                            borderRadius: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: { ticks: { maxRotation: 40, font: { size: 10 } }, grid: { display: false } },
                            y: { ticks: { font: { size: 10 }, callback: v => 'Rp ' + Number(v).toLocaleString('id-ID') + 'M' } }
                        }
                    }
                });
            }
        },

        renderDimBarChart() {
            if (!window.Chart || !this.$refs.dimBarCanvas) return;
            if (dimBarChart) {
                dimBarChart.destroy();
                dimBarChart = null;
            }

            const isLoss = this.dimMetric === 'kerugian';
            const items = (rawDimData[this.barTab] || []).slice(0, 12);

            dimBarChart = new window.Chart(this.$refs.dimBarCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: items.map(i => i.label),
                    datasets: [{
                        label: isLoss ? 'Kerugian (Miliar Rp)' : 'Total Kasus',
                        data: items.map(i => isLoss ? i.kerugian_miliar : i.kasus),
                        backgroundColor: items.map((_, idx) => palette[idx % palette.length]),
                        borderRadius: 6,
                        barThickness: 18
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const item = items[ctx.dataIndex];
                                    if (!item) return '';
                                    return isLoss
                                        ? ` Kerugian: Rp ${Number(item.kerugian_miliar).toLocaleString('id-ID')} Miliar (${item.kasus.toLocaleString('id-ID')} kasus)`
                                        : ` Kasus: ${item.kasus.toLocaleString('id-ID')} (Rp ${Number(item.kerugian_miliar).toLocaleString('id-ID')} M)`;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                font: { size: 10 },
                                callback: v => isLoss ? 'Rp ' + Number(v).toLocaleString('id-ID') + 'M' : Number(v).toLocaleString('id-ID')
                            }
                        },
                        y: { ticks: { font: { size: 11, weight: '600' } }, grid: { display: false } }
                    }
                }
            });
        },

        renderDimDonutChart() {
            if (!window.Chart || !this.$refs.dimDonutCanvas) return;
            if (dimDonutChart) {
                dimDonutChart.destroy();
                dimDonutChart = null;
            }

            const isLoss = this.dimMetric === 'kerugian';
            const rows = (rawDimData[this.donutTab] || []).slice(0, 10);
            const source = rows.map(i => ({
                label: i.label,
                total: isLoss ? Number(i.kerugian_miliar) : Number(i.kasus)
            }));

            const totalSum = source.reduce((a, b) => a + b.total, 0);
            const safeDiv = totalSum > 0 ? totalSum : 1;
            this.donutCenterLabel = isLoss ? 'Kerugian (M)' : 'Total Kasus';
            this.donutCenterValue = isLoss
                ? 'Rp ' + Number(totalSum.toFixed(1)).toLocaleString('id-ID') + 'M'
                : Number(Math.round(totalSum)).toLocaleString('id-ID');

            const legendItems = source.map((item, idx) => ({
                label: item.label,
                total: item.total,
                pct: ((item.total / safeDiv) * 100).toFixed(1),
                color: palette[idx % palette.length]
            }));
            this.donutLegend = legendItems;

            dimDonutChart = new window.Chart(this.$refs.dimDonutCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: legendItems.map(i => i.label),
                    datasets: [{
                        data: legendItems.map(i => i.total),
                        backgroundColor: legendItems.map(i => i.color),
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (ctx) => {
                                    const item = legendItems[ctx.dataIndex];
                                    if (!item) return '';
                                    const valStr = isLoss ? 'Rp ' + item.total.toLocaleString('id-ID') + 'M' : item.total.toLocaleString('id-ID');
                                    return ` ${item.label}: ${valStr} (${item.pct}%)`;
                                }
                            }
                        }
                    }
                }
            });
        },

        initLeafletMap() {
            if (!window.L || !this.$refs.leafletContainer || leafletMap) return;

            const isMobile = window.innerWidth < 640;
            leafletMap = window.L.map(this.$refs.leafletContainer, {
                center: [-2.2, 113.5],
                zoom: isMobile ? 4 : 5,
                scrollWheelZoom: true
            });

            window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 18
            }).addTo(leafletMap);

            rawMapPoints.forEach(reg => {
                const color = reg.level === 'Tinggi' ? '#e11d48' : (reg.level === 'Sedang' ? '#f59e0b' : '#2563eb');
                const radius = Math.max(9, Math.min(24, Math.sqrt(reg.total) / 4.1));
                const gmapLink = `https://www.google.com/maps/search/?api=1&query=${reg.lat},${reg.lng}`;

                const marker = window.L.circleMarker([reg.lat, reg.lng], {
                    radius,
                    color: '#ffffff',
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.85
                }).addTo(leafletMap);

                marker.bindPopup(`
                    <div style="min-width:185px;font-size:12px;line-height:1.45;">
                        <div style="font-weight:800;color:#0f172a;font-size:13px;margin-bottom:4px;">${reg.wilayah}</div>
                        <div>Kasus: <strong>${reg.total.toLocaleString('id-ID')}</strong> (${reg.pct}%)</div>
                        <div>Kerugian: <strong>Rp ${reg.kerugian_miliar.toLocaleString('id-ID')} Miliar</strong></div>
                        <div style="margin-top:6px;">
                            <a href="${gmapLink}" target="_blank" rel="noopener noreferrer"
                               style="color:#2563eb;font-weight:700;text-decoration:underline;">
                               Buka di Google Maps &nearr;
                            </a>
                        </div>
                    </div>
                `);

                marker.on('click', () => {
                    this.selectedProvinceName = reg.wilayah;
                });

                markersByProvince[reg.wilayah] = marker;
            });
        }
    };
}
</script>
@endpush
